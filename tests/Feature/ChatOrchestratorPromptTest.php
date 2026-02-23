<?php

use App\Models\Agent;
use App\Models\Conversation;
use App\Models\DataSource;
use App\Models\Team;
use App\Models\User;
use App\Services\Chat\ChatOrchestrator;

test('system prompt includes schema cache for database data sources', function () {
    $team = Team::factory()->create();
    $user = User::factory()->create();
    $team->users()->attach($user->id, ['role' => 'owner']);

    $agent = Agent::factory()->create([
        'system_prompt' => 'You are a database assistant.',
    ]);

    $conversation = Conversation::factory()->create([
        'team_id' => $team->id,
        'user_id' => $user->id,
        'agent_id' => $agent->id,
    ]);

    $dataSource = DataSource::factory()->create([
        'team_id' => $team->id,
        'type' => 'database',
        'name' => 'Test DB',
        'status' => 'ready',
        'schema_cache' => [
            'tables' => [
                'users' => [
                    'columns' => [
                        ['name' => 'id', 'type' => 'integer', 'nullable' => false, 'default' => null],
                        ['name' => 'email', 'type' => 'varchar', 'nullable' => false, 'default' => null],
                        ['name' => 'name', 'type' => 'varchar', 'nullable' => true, 'default' => null],
                    ],
                ],
            ],
        ],
    ]);

    $agent->dataSources()->attach($dataSource->id);

    $orchestrator = app(ChatOrchestrator::class);
    $method = new ReflectionMethod($orchestrator, 'buildSystemPrompt');

    $prompt = $method->invoke($orchestrator, $conversation);

    expect($prompt)->toContain('Schema for "Test DB"')
        ->and($prompt)->toContain('Table: users')
        ->and($prompt)->toContain('- id (integer, not null)')
        ->and($prompt)->toContain('- email (varchar, not null)')
        ->and($prompt)->toContain('- name (varchar, nullable)');
});

test('system prompt includes ai_context for database data sources', function () {
    $team = Team::factory()->create();
    $user = User::factory()->create();
    $team->users()->attach($user->id, ['role' => 'owner']);

    $agent = Agent::factory()->create([
        'system_prompt' => 'You are a database assistant.',
    ]);

    $conversation = Conversation::factory()->create([
        'team_id' => $team->id,
        'user_id' => $user->id,
        'agent_id' => $agent->id,
    ]);

    $dataSource = DataSource::factory()->create([
        'team_id' => $team->id,
        'type' => 'database',
        'name' => 'Vinchex DB',
        'status' => 'ready',
        'ai_context' => 'The vins table stores vehicle identification numbers. created_at is when the record was added.',
    ]);

    $agent->dataSources()->attach($dataSource->id);

    $orchestrator = app(ChatOrchestrator::class);
    $method = new ReflectionMethod($orchestrator, 'buildSystemPrompt');

    $prompt = $method->invoke($orchestrator, $conversation);

    expect($prompt)->toContain('Context provided by the data owner:')
        ->and($prompt)->toContain('The vins table stores vehicle identification numbers.');
});

test('system prompt does not include schema for non-database data sources', function () {
    $team = Team::factory()->create();
    $user = User::factory()->create();
    $team->users()->attach($user->id, ['role' => 'owner']);

    $agent = Agent::factory()->create([
        'system_prompt' => 'You are a document assistant.',
    ]);

    $conversation = Conversation::factory()->create([
        'team_id' => $team->id,
        'user_id' => $user->id,
        'agent_id' => $agent->id,
    ]);

    $dataSource = DataSource::factory()->create([
        'team_id' => $team->id,
        'type' => 'file_upload',
        'name' => 'My Docs',
        'status' => 'ready',
    ]);

    $agent->dataSources()->attach($dataSource->id);

    $orchestrator = app(ChatOrchestrator::class);
    $method = new ReflectionMethod($orchestrator, 'buildSystemPrompt');

    $prompt = $method->invoke($orchestrator, $conversation);

    expect($prompt)->toContain('My Docs')
        ->and($prompt)->not->toContain('Schema for');
});

test('data source model can store and retrieve schema_cache', function () {
    $team = Team::factory()->create();

    $schemaData = [
        'tables' => [
            'orders' => [
                'columns' => [
                    ['name' => 'id', 'type' => 'integer', 'nullable' => false, 'default' => null],
                    ['name' => 'total', 'type' => 'decimal', 'nullable' => false, 'default' => '0.00'],
                ],
            ],
        ],
    ];

    $dataSource = DataSource::factory()->create([
        'team_id' => $team->id,
        'type' => 'database',
        'schema_cache' => $schemaData,
        'schema_cached_at' => now(),
    ]);

    $dataSource->refresh();

    expect($dataSource->schema_cache)->toBe($schemaData)
        ->and($dataSource->schema_cached_at)->not->toBeNull();
});
