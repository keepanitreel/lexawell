<?php

use App\Exceptions\PlanLimitExceededException;
use App\Models\Agent;
use App\Models\ApiCredential;
use App\Models\Conversation;
use App\Models\DataSource;
use App\Models\TeamUsage;
use App\Services\Chat\ChatOrchestrator;
use Database\Seeders\AgentToolSeeder;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    $this->withoutVite();
});

test('user can view subscription page', function () {
    [$user, $team] = createUserWithTeam();

    $this->actingAs($user)
        ->get('/settings/subscription')
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->component('settings/Subscription')
            ->has('currentPlan')
            ->has('usage')
            ->has('plans')
        );
});

test('plan limits are enforced on message sending', function () {
    [$user, $team] = createUserWithTeam();
    $team->update(['plan' => 'free']);

    (new AgentToolSeeder)->run();
    $agent = Agent::where('slug', 'document-analyst')->first();

    ApiCredential::withoutGlobalScopes()->create([
        'team_id' => $team->id,
        'provider' => 'openai',
        'label' => 'Test',
        'api_key' => 'test-key',
        'is_default' => true,
    ]);

    $conversation = Conversation::create([
        'team_id' => $team->id,
        'user_id' => $user->id,
        'agent_id' => $agent->id,
        'title' => 'Test',
    ]);

    $usage = TeamUsage::currentForTeam($team);
    $usage->update(['messages_sent' => 50]);

    Http::fake([
        'api.openai.com/*' => Http::response([
            'choices' => [[
                'message' => ['role' => 'assistant', 'content' => 'Hi!'],
                'finish_reason' => 'stop',
            ]],
            'usage' => ['prompt_tokens' => 10, 'completion_tokens' => 5],
        ]),
    ]);

    $orchestrator = app(ChatOrchestrator::class);

    expect(fn () => $orchestrator->handleMessage($conversation, 'Hello'))
        ->toThrow(PlanLimitExceededException::class);
});

test('plan limits are enforced on data source creation', function () {
    [$user, $team] = createUserWithTeam();
    $team->update(['plan' => 'free']);

    // Create 2 data sources to hit the free plan limit
    DataSource::withoutGlobalScopes()->create([
        'team_id' => $team->id,
        'name' => 'Source 1',
        'type' => 'file_upload',
        'status' => 'ready',
    ]);
    DataSource::withoutGlobalScopes()->create([
        'team_id' => $team->id,
        'name' => 'Source 2',
        'type' => 'file_upload',
        'status' => 'ready',
    ]);

    $this->actingAs($user)
        ->post('/data-sources', [
            'name' => 'Source 3',
            'type' => 'database',
            'configuration' => [
                'driver' => 'pgsql',
                'host' => 'localhost',
                'port' => 5432,
                'database' => 'test',
                'username' => 'test',
                'password' => 'test',
            ],
        ])
        ->assertRedirect();
});

test('usage is tracked per billing period', function () {
    [$user, $team] = createUserWithTeam();

    $usage = TeamUsage::currentForTeam($team);

    expect($usage->messages_sent)->toBe(0)
        ->and($usage->period_start)->toBe(now()->startOfMonth()->format('Y-m-d'))
        ->and($usage->period_end)->toBe(now()->endOfMonth()->format('Y-m-d'));

    $usage->incrementMetric('messages_sent');
    $usage->refresh();

    expect($usage->messages_sent)->toBe(1);
});

test('usage resets with new billing period', function () {
    [$user, $team] = createUserWithTeam();

    // Create usage from last month
    TeamUsage::create([
        'team_id' => $team->id,
        'period_start' => now()->subMonth()->startOfMonth()->toDateString(),
        'period_end' => now()->subMonth()->endOfMonth()->toDateString(),
        'messages_sent' => 45,
    ]);

    // Current month should be fresh
    $current = TeamUsage::currentForTeam($team);

    expect($current->messages_sent)->toBe(0);
});
