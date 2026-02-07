<?php

use App\Models\ApiCredential;
use App\Models\AuditLog;
use App\Models\Conversation;
use App\Models\DataSource;
use App\Services\Tools\SqlQueryTool;

beforeEach(function () {
    $this->withoutVite();
});

test('user cannot access other teams conversations', function () {
    [$user1, $team1] = createUserWithTeam();
    [$user2, $team2] = createUserWithTeam();

    $conversation = Conversation::withoutGlobalScopes()->create([
        'team_id' => $team2->id,
        'user_id' => $user2->id,
        'agent_id' => \App\Models\Agent::factory()->create()->id,
        'title' => 'Team 2 conversation',
    ]);

    $this->actingAs($user1)
        ->get("/conversations/{$conversation->id}")
        ->assertNotFound();
});

test('user cannot access other teams data sources', function () {
    [$user1, $team1] = createUserWithTeam();
    [$user2, $team2] = createUserWithTeam();

    $dataSource = DataSource::withoutGlobalScopes()->create([
        'team_id' => $team2->id,
        'name' => 'Team 2 source',
        'type' => 'file_upload',
        'status' => 'ready',
    ]);

    $this->actingAs($user1)
        ->get("/data-sources/{$dataSource->id}")
        ->assertNotFound();
});

test('user cannot access other teams api credentials', function () {
    [$user1, $team1] = createUserWithTeam();
    [$user2, $team2] = createUserWithTeam();

    $credential = ApiCredential::withoutGlobalScopes()->create([
        'team_id' => $team2->id,
        'provider' => 'openai',
        'label' => 'Team 2 key',
        'api_key' => 'sk-secret-key-12345',
        'is_default' => true,
    ]);

    // User 1 should not see team 2's credentials in their list
    $this->actingAs($user1)
        ->get('/settings/api-credentials')
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->where('credentials', fn ($creds) => collect($creds)->where('id', $credential->id)->isEmpty())
        );
});

test('api credentials are never returned unmasked', function () {
    [$user, $team] = createUserWithTeam();

    ApiCredential::withoutGlobalScopes()->create([
        'team_id' => $team->id,
        'provider' => 'openai',
        'label' => 'My Key',
        'api_key' => 'sk-proj-verysecretkey12345678',
        'is_default' => true,
    ]);

    $response = $this->actingAs($user)
        ->get('/settings/api-credentials');

    $response->assertSuccessful();

    $content = $response->getContent();

    expect($content)->not->toContain('sk-proj-verysecretkey12345678');
});

test('sql tool rejects all write operations', function () {
    $tool = new SqlQueryTool;

    $writeQueries = [
        'INSERT INTO users (name) VALUES ("test")',
        'UPDATE users SET name = "test"',
        'DELETE FROM users WHERE id = 1',
        'DROP TABLE users',
        'ALTER TABLE users ADD COLUMN age INT',
        'CREATE TABLE evil (id INT)',
        'TRUNCATE TABLE users',
        'REPLACE INTO users (id, name) VALUES (1, "test")',
        'MERGE INTO users USING source ON users.id = source.id',
        'GRANT ALL ON users TO evil',
        'REVOKE ALL ON users FROM admin',
        'CALL dangerous_procedure()',
        'EXECUTE sp_bad_stuff',
        'SELECT 1; DROP TABLE users',
    ];

    foreach ($writeQueries as $query) {
        $result = $tool->execute(['query' => $query, 'data_source_id' => 1]);
        expect($result->success)->toBeFalse("Expected query to be blocked: {$query}");
    }
});

test('rate limiting blocks excessive requests', function () {
    [$user, $team] = createUserWithTeam();

    // test-connection has limit of 5 per minute
    for ($i = 0; $i < 5; $i++) {
        $this->actingAs($user)
            ->post('/data-sources/test-connection', [
                'driver' => 'pgsql',
                'host' => 'localhost',
                'port' => 5432,
                'database' => 'test',
                'username' => 'test',
                'password' => 'test',
            ]);
    }

    $this->actingAs($user)
        ->post('/data-sources/test-connection', [
            'driver' => 'pgsql',
            'host' => 'localhost',
            'port' => 5432,
            'database' => 'test',
            'username' => 'test',
            'password' => 'test',
        ])
        ->assertTooManyRequests();
});

test('audit log records credential creation', function () {
    [$user, $team] = createUserWithTeam();

    $this->actingAs($user)
        ->post('/settings/api-credentials', [
            'provider' => 'openai',
            'label' => 'Test Key',
            'api_key' => 'sk-test-key-123',
            'is_default' => true,
        ]);

    $log = AuditLog::withoutGlobalScopes()
        ->where('team_id', $team->id)
        ->where('action', 'credential.created')
        ->first();

    expect($log)->not->toBeNull()
        ->and($log->user_id)->toBe($user->id);
});

test('audit log records data source deletion', function () {
    [$user, $team] = createUserWithTeam();

    $dataSource = DataSource::withoutGlobalScopes()->create([
        'team_id' => $team->id,
        'name' => 'Test Source',
        'type' => 'file_upload',
        'status' => 'ready',
    ]);

    $this->actingAs($user)
        ->delete("/data-sources/{$dataSource->id}");

    $log = AuditLog::withoutGlobalScopes()
        ->where('team_id', $team->id)
        ->where('action', 'data_source.deleted')
        ->first();

    expect($log)->not->toBeNull()
        ->and($log->user_id)->toBe($user->id)
        ->and($log->auditable_id)->toBe($dataSource->id);
});
