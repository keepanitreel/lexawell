<?php

use App\Models\DataSource;
use App\Models\Team;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->withoutVite();
    Storage::fake('local');
    Bus::fake();
});

test('user can view data sources index', function () {
    [$user, $team] = createUserWithTeam();

    DataSource::factory()->count(3)->create(['team_id' => $team->id]);

    $response = $this->actingAs($user)
        ->withSession(['current_team_id' => $team->id])
        ->get(route('data-sources.index'));

    $response->assertSuccessful();
    $response->assertInertia(fn ($page) => $page
        ->component('DataSources/Index')
        ->has('dataSources', 3)
    );
});

test('user can create a file upload data source', function () {
    [$user, $team] = createUserWithTeam();

    $files = [
        UploadedFile::fake()->create('document.pdf', 1024, 'application/pdf'),
        UploadedFile::fake()->create('data.csv', 512, 'text/csv'),
    ];

    $response = $this->actingAs($user)
        ->withSession(['current_team_id' => $team->id])
        ->post(route('data-sources.store'), [
            'name' => 'Test Documents',
            'description' => 'Some test files',
            'type' => 'file_upload',
            'files' => $files,
        ]);

    $response->assertRedirect();

    $dataSource = DataSource::first();

    expect($dataSource)->not->toBeNull();
    expect($dataSource->name)->toBe('Test Documents');
    expect($dataSource->type)->toBe('file_upload');
    expect($dataSource->status)->toBe('pending');
    expect($dataSource->team_id)->toBe($team->id);
});

test('files are stored in team-scoped directory', function () {
    [$user, $team] = createUserWithTeam();

    $file = UploadedFile::fake()->create('document.pdf', 1024, 'application/pdf');

    $this->actingAs($user)
        ->withSession(['current_team_id' => $team->id])
        ->post(route('data-sources.store'), [
            'name' => 'Test Source',
            'type' => 'file_upload',
            'files' => [$file],
        ]);

    $dataSource = DataSource::first();
    $expectedPath = "data-sources/{$team->id}/{$dataSource->id}";

    Storage::disk('local')->assertExists($expectedPath);
});

test('document records are created per uploaded file', function () {
    [$user, $team] = createUserWithTeam();

    $files = [
        UploadedFile::fake()->create('doc1.pdf', 1024, 'application/pdf'),
        UploadedFile::fake()->create('doc2.txt', 256, 'text/plain'),
        UploadedFile::fake()->create('doc3.csv', 512, 'text/csv'),
    ];

    $this->actingAs($user)
        ->withSession(['current_team_id' => $team->id])
        ->post(route('data-sources.store'), [
            'name' => 'Multi File Source',
            'type' => 'file_upload',
            'files' => $files,
        ]);

    $dataSource = DataSource::first();

    expect($dataSource->documents)->toHaveCount(3);
    expect($dataSource->documents->pluck('title')->toArray())->toBe([
        'doc1.pdf',
        'doc2.txt',
        'doc3.csv',
    ]);
});

test('user can view a data source', function () {
    [$user, $team] = createUserWithTeam();

    $dataSource = DataSource::factory()->create(['team_id' => $team->id]);

    $response = $this->actingAs($user)
        ->withSession(['current_team_id' => $team->id])
        ->get(route('data-sources.show', $dataSource));

    $response->assertRedirect(route('data-sources.edit', $dataSource));
});

test('user can delete a data source', function () {
    [$user, $team] = createUserWithTeam();

    $dataSource = DataSource::factory()->create(['team_id' => $team->id]);

    $response = $this->actingAs($user)
        ->withSession(['current_team_id' => $team->id])
        ->delete(route('data-sources.destroy', $dataSource));

    $response->assertRedirect(route('data-sources.index'));

    expect(DataSource::count())->toBe(0);
});

test('user cannot access other teams data sources', function () {
    [$user, $team] = createUserWithTeam();

    $otherTeam = Team::factory()->create();
    $otherDataSource = DataSource::factory()->create(['team_id' => $otherTeam->id]);

    $response = $this->actingAs($user)
        ->withSession(['current_team_id' => $team->id])
        ->get(route('data-sources.index'));

    $response->assertSuccessful();
    $response->assertInertia(fn ($page) => $page
        ->component('DataSources/Index')
        ->has('dataSources', 0)
    );
});

test('validation rejects oversized files', function () {
    [$user, $team] = createUserWithTeam();

    $file = UploadedFile::fake()->create('huge.pdf', 60000, 'application/pdf');

    $response = $this->actingAs($user)
        ->withSession(['current_team_id' => $team->id])
        ->post(route('data-sources.store'), [
            'name' => 'Too Big',
            'type' => 'file_upload',
            'files' => [$file],
        ]);

    $response->assertSessionHasErrors('files.0');

    expect(DataSource::count())->toBe(0);
});

test('validation rejects invalid file types', function () {
    [$user, $team] = createUserWithTeam();

    $file = UploadedFile::fake()->create('script.exe', 100, 'application/x-msdownload');

    $response = $this->actingAs($user)
        ->withSession(['current_team_id' => $team->id])
        ->post(route('data-sources.store'), [
            'name' => 'Bad File',
            'type' => 'file_upload',
            'files' => [$file],
        ]);

    $response->assertSessionHasErrors('files.0');

    expect(DataSource::count())->toBe(0);
});

test('user can view edit page for a data source', function () {
    [$user, $team] = createUserWithTeam();

    $dataSource = DataSource::factory()->create(['team_id' => $team->id]);

    $response = $this->actingAs($user)
        ->withSession(['current_team_id' => $team->id])
        ->get(route('data-sources.edit', $dataSource));

    $response->assertSuccessful();
    $response->assertInertia(fn ($page) => $page
        ->component('DataSources/Edit')
        ->has('dataSource')
    );
});

test('user can update a data source', function () {
    [$user, $team] = createUserWithTeam();

    $dataSource = DataSource::factory()->create([
        'team_id' => $team->id,
        'name' => 'Old Name',
    ]);

    $response = $this->actingAs($user)
        ->withSession(['current_team_id' => $team->id])
        ->put(route('data-sources.update', $dataSource), [
            'name' => 'New Name',
            'description' => 'Updated description',
            'ai_context' => 'The users table has email and name columns.',
        ]);

    $response->assertRedirect(route('data-sources.edit', $dataSource));

    $dataSource->refresh();
    expect($dataSource->name)->toBe('New Name')
        ->and($dataSource->description)->toBe('Updated description')
        ->and($dataSource->ai_context)->toBe('The users table has email and name columns.');
});

test('ai_context can be stored when creating a data source', function () {
    [$user, $team] = createUserWithTeam();

    $files = [
        UploadedFile::fake()->create('document.pdf', 1024, 'application/pdf'),
    ];

    $this->actingAs($user)
        ->withSession(['current_team_id' => $team->id])
        ->post(route('data-sources.store'), [
            'name' => 'Test Source',
            'type' => 'file_upload',
            'files' => $files,
            'ai_context' => 'This contains product documentation.',
        ]);

    $dataSource = DataSource::first();
    expect($dataSource->ai_context)->toBe('This contains product documentation.');
});

test('ai_context validation rejects content over 5000 characters', function () {
    [$user, $team] = createUserWithTeam();

    $response = $this->actingAs($user)
        ->withSession(['current_team_id' => $team->id])
        ->put(route('data-sources.update', DataSource::factory()->create(['team_id' => $team->id])), [
            'name' => 'Test',
            'ai_context' => str_repeat('a', 5001),
        ]);

    $response->assertSessionHasErrors('ai_context');
});

test('user can update a data source configuration', function () {
    [$user, $team] = createUserWithTeam();

    $dataSource = DataSource::factory()->create([
        'team_id' => $team->id,
        'type' => 'database',
        'configuration' => [
            'driver' => 'pgsql',
            'host' => 'old-host',
            'port' => 5432,
            'database' => 'old_db',
            'username' => 'old_user',
            'password' => 'old_pass',
        ],
    ]);

    $response = $this->actingAs($user)
        ->withSession(['current_team_id' => $team->id])
        ->put(route('data-sources.update', $dataSource), [
            'name' => $dataSource->name,
            'configuration' => [
                'driver' => 'pgsql',
                'host' => 'new-host',
                'port' => 5432,
                'database' => 'new_db',
                'username' => 'new_user',
            ],
        ]);

    $response->assertRedirect(route('data-sources.edit', $dataSource));

    $dataSource->refresh();
    expect($dataSource->configuration['host'])->toBe('new-host')
        ->and($dataSource->configuration['database'])->toBe('new_db')
        ->and($dataSource->configuration['username'])->toBe('new_user')
        ->and($dataSource->configuration['password'])->toBe('old_pass');
});

test('updating without configuration preserves existing configuration', function () {
    [$user, $team] = createUserWithTeam();

    $dataSource = DataSource::factory()->create([
        'team_id' => $team->id,
        'type' => 'database',
        'configuration' => [
            'driver' => 'pgsql',
            'host' => 'my-host',
            'port' => 5432,
            'database' => 'my_db',
            'username' => 'my_user',
            'password' => 'my_pass',
        ],
    ]);

    $this->actingAs($user)
        ->withSession(['current_team_id' => $team->id])
        ->put(route('data-sources.update', $dataSource), [
            'name' => 'Updated Name',
        ]);

    $dataSource->refresh();
    expect($dataSource->name)->toBe('Updated Name')
        ->and($dataSource->configuration['host'])->toBe('my-host');
});

test('user can save allowed tables for a data source', function () {
    [$user, $team] = createUserWithTeam();

    $dataSource = DataSource::factory()->create([
        'team_id' => $team->id,
        'type' => 'database',
    ]);

    $response = $this->actingAs($user)
        ->withSession(['current_team_id' => $team->id])
        ->put(route('data-sources.update', $dataSource), [
            'name' => $dataSource->name,
            'allowed_tables' => ['users', 'posts'],
        ]);

    $response->assertRedirect();

    $dataSource->refresh();
    expect($dataSource->allowed_tables)->toBe(['users', 'posts']);
});
