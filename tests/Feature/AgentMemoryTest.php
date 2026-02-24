<?php

use App\Models\Agent;
use App\Models\AgentMemory;
use App\Models\ApiCredential;
use App\Models\Conversation;
use App\Models\Team;
use App\Models\Tool;
use App\Models\User;
use App\Services\Chat\ChatOrchestrator;
use App\Services\Indexing\EmbeddingService;
use App\Services\Memory\AgentMemoryService;

it('saves a memory with hash dedup', function () {
    $team = Team::factory()->create();
    $agent = Agent::factory()->create(['team_id' => $team->id]);

    $credential = ApiCredential::factory()->create([
        'team_id' => $team->id,
        'provider' => 'openai',
        'is_default' => true,
    ]);

    $mockEmbedding = Mockery::mock(EmbeddingService::class);
    $mockEmbedding->shouldReceive('embed')->andReturn(array_fill(0, 1536, 0.1));

    $service = new AgentMemoryService($mockEmbedding);

    $memory = $service->save($team->id, $agent->id, 'VinChex has 35,416 VINs');

    expect($memory)->toBeInstanceOf(AgentMemory::class)
        ->and($memory->content)->toBe('VinChex has 35,416 VINs')
        ->and($memory->category)->toBe('fact');

    // Saving the same content again should return false (hash dedup)
    $duplicate = $service->save($team->id, $agent->id, 'VinChex has 35,416 VINs');

    expect($duplicate)->toBeFalse();
});

it('saves memories with different categories', function () {
    $team = Team::factory()->create();
    $agent = Agent::factory()->create(['team_id' => $team->id]);

    ApiCredential::factory()->create([
        'team_id' => $team->id,
        'provider' => 'openai',
        'is_default' => true,
    ]);

    $mockEmbedding = Mockery::mock(EmbeddingService::class);
    $mockEmbedding->shouldReceive('embed')->andReturn(array_fill(0, 1536, 0.1));

    $service = new AgentMemoryService($mockEmbedding);

    $fact = $service->save($team->id, $agent->id, 'Database has 10K rows', 'fact');
    $preference = $service->save($team->id, $agent->id, 'User prefers CSV format', 'preference');

    expect($fact->category)->toBe('fact')
        ->and($preference->category)->toBe('preference');
});

it('returns false when no API credential exists', function () {
    $team = Team::factory()->create();
    $agent = Agent::factory()->create(['team_id' => $team->id]);

    $mockEmbedding = Mockery::mock(EmbeddingService::class);
    $service = new AgentMemoryService($mockEmbedding);

    $result = $service->save($team->id, $agent->id, 'some fact');

    expect($result)->toBeFalse();
});

it('creates agent memory via factory', function () {
    $team = Team::factory()->create();
    $agent = Agent::factory()->create(['team_id' => $team->id]);

    $memory = AgentMemory::factory()->create([
        'team_id' => $team->id,
        'agent_id' => $agent->id,
        'content' => 'Test memory',
    ]);

    expect($memory->content)->toBe('Test memory')
        ->and($memory->agent->id)->toBe($agent->id)
        ->and($memory->team->id)->toBe($team->id);
});

it('agent has memories relationship', function () {
    $team = Team::factory()->create();
    $agent = Agent::factory()->create(['team_id' => $team->id]);

    AgentMemory::factory()->count(3)->create([
        'team_id' => $team->id,
        'agent_id' => $agent->id,
    ]);

    expect($agent->memories()->withoutGlobalScopes()->count())->toBe(3);
});

it('system prompt includes memory instruction when agent has save_memory tool', function () {
    $team = Team::factory()->create();
    $user = User::factory()->create();
    $team->users()->attach($user->id, ['role' => 'owner']);

    $agent = Agent::factory()->create([
        'team_id' => $team->id,
        'system_prompt' => 'You are a test agent.',
    ]);

    $tool = Tool::updateOrCreate(
        ['slug' => 'save_memory'],
        ['name' => 'Save Memory', 'description' => 'Save memory', 'input_schema' => [], 'output_schema' => [], 'handler_class' => 'SaveMemoryTool', 'is_active' => true],
    );

    $agent->tools()->attach($tool->id);

    $conversation = Conversation::factory()->create([
        'team_id' => $team->id,
        'user_id' => $user->id,
        'agent_id' => $agent->id,
    ]);

    $orchestrator = app(ChatOrchestrator::class);
    $method = new ReflectionMethod($orchestrator, 'buildSystemPrompt');

    $prompt = $method->invoke($orchestrator, $conversation, 'hello');

    expect($prompt)->toContain('## Memory')
        ->and($prompt)->toContain('save_memory');
});

it('system prompt does not include memory instruction when agent lacks save_memory tool', function () {
    $team = Team::factory()->create();
    $user = User::factory()->create();
    $team->users()->attach($user->id, ['role' => 'owner']);

    $agent = Agent::factory()->create([
        'team_id' => $team->id,
        'system_prompt' => 'You are a test agent.',
    ]);

    $conversation = Conversation::factory()->create([
        'team_id' => $team->id,
        'user_id' => $user->id,
        'agent_id' => $agent->id,
    ]);

    $orchestrator = app(ChatOrchestrator::class);
    $method = new ReflectionMethod($orchestrator, 'buildSystemPrompt');

    $prompt = $method->invoke($orchestrator, $conversation, 'hello');

    expect($prompt)->not->toContain('## Memory');
});

it('factory recalled state works correctly', function () {
    $team = Team::factory()->create();
    $agent = Agent::factory()->create(['team_id' => $team->id]);

    $memory = AgentMemory::factory()->recalled(5)->create([
        'team_id' => $team->id,
        'agent_id' => $agent->id,
    ]);

    expect($memory->recall_count)->toBe(5)
        ->and($memory->last_recalled_at)->not->toBeNull();
});
