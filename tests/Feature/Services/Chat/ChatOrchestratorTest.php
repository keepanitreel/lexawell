<?php

use App\Contracts\LlmProvider;
use App\Models\Agent;
use App\Models\ApiCredential;
use App\Models\Conversation;
use App\Models\Team;
use App\Models\User;
use App\Services\Chat\ChatOrchestrator;
use App\Services\LlmProviders\LlmProviderFactory;
use App\Services\LlmProviders\LlmResponse;
use Database\Seeders\AgentToolSeeder;

function setupConversation(): array
{
    $user = User::factory()->create();
    $team = Team::factory()->create();
    $team->users()->attach($user->id, ['role' => 'owner']);
    session(['current_team_id' => $team->id]);

    (new AgentToolSeeder)->run();

    $agent = Agent::where('name', 'Document Analyst')->first();

    ApiCredential::withoutGlobalScopes()->create([
        'team_id' => $team->id,
        'provider' => 'openai',
        'label' => 'Test OpenAI',
        'api_key' => 'test-key',
        'is_default' => true,
    ]);

    $conversation = Conversation::create([
        'team_id' => $team->id,
        'user_id' => $user->id,
        'agent_id' => $agent->id,
        'title' => 'Test Conversation',
    ]);

    return [$conversation, $team, $user, $agent];
}

function mockLlmProvider(LlmResponse $response): void
{
    $mock = Mockery::mock(LlmProvider::class);
    $mock->shouldReceive('chat')->andReturn($response);
    $mock->shouldReceive('name')->andReturn('openai');
    $mock->shouldReceive('supportsTools')->andReturn(true);

    // Mock the factory to return our mock provider
    app()->bind(LlmProviderFactory::class, function () use ($mock) {
        return new class($mock)
        {
            public function __construct(private $mock) {}

            public static function make(): LlmProvider
            {
                return app(self::class)->mock;
            }
        };
    });
}

test('stores user message', function () {
    [$conversation] = setupConversation();

    $mockProvider = Mockery::mock(LlmProvider::class);
    $mockProvider->shouldReceive('chat')->andReturn(new LlmResponse(
        content: 'Hello!',
        toolCalls: null,
        inputTokens: 10,
        outputTokens: 5,
        finishReason: 'stop',
    ));

    // We need to mock the provider resolution. Since ChatOrchestrator resolves
    // it internally, we'll use Http::fake to intercept the API call
    \Illuminate\Support\Facades\Http::fake([
        'api.openai.com/*' => \Illuminate\Support\Facades\Http::response([
            'choices' => [[
                'message' => ['role' => 'assistant', 'content' => 'Hello!'],
                'finish_reason' => 'stop',
            ]],
            'usage' => ['prompt_tokens' => 10, 'completion_tokens' => 5],
        ]),
    ]);

    $orchestrator = app(ChatOrchestrator::class);
    $orchestrator->handleMessage($conversation, 'Hi there');

    $messages = $conversation->messages()->get();

    expect($messages->first()->role)->toBe('user')
        ->and($messages->first()->content)->toBe('Hi there');
});

test('calls llm and stores assistant response', function () {
    [$conversation] = setupConversation();

    \Illuminate\Support\Facades\Http::fake([
        'api.openai.com/*' => \Illuminate\Support\Facades\Http::response([
            'choices' => [[
                'message' => ['role' => 'assistant', 'content' => 'I can help with that!'],
                'finish_reason' => 'stop',
            ]],
            'usage' => ['prompt_tokens' => 20, 'completion_tokens' => 8],
        ]),
    ]);

    $orchestrator = app(ChatOrchestrator::class);
    $result = $orchestrator->handleMessage($conversation, 'Help me');

    expect($result->role)->toBe('assistant')
        ->and($result->content)->toBe('I can help with that!');

    $messages = $conversation->messages()->orderBy('id')->get();

    expect($messages)->toHaveCount(2)
        ->and($messages[0]->role)->toBe('user')
        ->and($messages[1]->role)->toBe('assistant');
});

test('executes tool calls and loops back', function () {
    [$conversation] = setupConversation();

    $chatSequence = \Illuminate\Support\Facades\Http::sequence()
        ->push([
            'choices' => [[
                'message' => [
                    'role' => 'assistant',
                    'content' => null,
                    'tool_calls' => [[
                        'id' => 'call_1',
                        'type' => 'function',
                        'function' => [
                            'name' => 'document_search',
                            'arguments' => '{"query":"test"}',
                        ],
                    ]],
                ],
                'finish_reason' => 'tool_calls',
            ]],
            'usage' => ['prompt_tokens' => 30, 'completion_tokens' => 15],
        ])
        ->push([
            'choices' => [[
                'message' => ['role' => 'assistant', 'content' => 'Based on the search results...'],
                'finish_reason' => 'stop',
            ]],
            'usage' => ['prompt_tokens' => 50, 'completion_tokens' => 20],
        ]);

    $embeddingResponse = \Illuminate\Support\Facades\Http::response([
        'data' => [['embedding' => array_fill(0, 1536, 0.1), 'index' => 0]],
    ]);

    \Illuminate\Support\Facades\Http::fake(function ($request) use ($chatSequence, $embeddingResponse) {
        if (str_contains($request->url(), '/v1/embeddings')) {
            return $embeddingResponse;
        }

        return $chatSequence($request);
    });

    $orchestrator = app(ChatOrchestrator::class);
    $result = $orchestrator->handleMessage($conversation, 'Search for test');

    expect($result->role)->toBe('assistant')
        ->and($result->content)->toBe('Based on the search results...');

    $messages = $conversation->messages()->orderBy('id')->get();

    // user -> assistant (tool call) -> tool (result) -> assistant (final)
    expect($messages)->toHaveCount(4)
        ->and($messages[0]->role)->toBe('user')
        ->and($messages[1]->role)->toBe('assistant')
        ->and($messages[2]->role)->toBe('tool')
        ->and($messages[3]->role)->toBe('assistant');
});

test('limits tool call iterations to 10', function () {
    [$conversation] = setupConversation();

    // Always return tool calls — should stop after 10 iterations
    \Illuminate\Support\Facades\Http::fake([
        'api.openai.com/*' => \Illuminate\Support\Facades\Http::response([
            'choices' => [[
                'message' => [
                    'role' => 'assistant',
                    'content' => null,
                    'tool_calls' => [[
                        'id' => 'call_1',
                        'type' => 'function',
                        'function' => [
                            'name' => 'document_search',
                            'arguments' => '{"query":"test"}',
                        ],
                    ]],
                ],
                'finish_reason' => 'tool_calls',
            ]],
            'usage' => ['prompt_tokens' => 30, 'completion_tokens' => 10],
        ]),
    ]);

    $orchestrator = app(ChatOrchestrator::class);
    $result = $orchestrator->handleMessage($conversation, 'Keep searching');

    expect($result->role)->toBe('assistant')
        ->and($result->content)->toContain('maximum number of tool calls');

    // Count tool messages — should be exactly 10
    $toolMessages = $conversation->messages()->where('role', 'tool')->count();

    expect($toolMessages)->toBe(10);
});

test('updates conversation token counts', function () {
    [$conversation] = setupConversation();

    \Illuminate\Support\Facades\Http::fake([
        'api.openai.com/*' => \Illuminate\Support\Facades\Http::response([
            'choices' => [[
                'message' => ['role' => 'assistant', 'content' => 'Done!'],
                'finish_reason' => 'stop',
            ]],
            'usage' => ['prompt_tokens' => 100, 'completion_tokens' => 50],
        ]),
    ]);

    $orchestrator = app(ChatOrchestrator::class);
    $orchestrator->handleMessage($conversation, 'Hello');

    $conversation->refresh();

    expect($conversation->total_input_tokens)->toBe(100)
        ->and($conversation->total_output_tokens)->toBe(50);
});

test('first user message sets conversation title', function () {
    [$conversation] = setupConversation();

    // Clear the factory-generated title to simulate a new conversation
    $conversation->update(['title' => null]);

    \Illuminate\Support\Facades\Http::fake([
        'api.openai.com/*' => \Illuminate\Support\Facades\Http::response([
            'choices' => [[
                'message' => ['role' => 'assistant', 'content' => 'Hello!'],
                'finish_reason' => 'stop',
            ]],
            'usage' => ['prompt_tokens' => 10, 'completion_tokens' => 5],
        ]),
    ]);

    $orchestrator = app(ChatOrchestrator::class);
    $orchestrator->handleMessage($conversation, 'Show me all users in the database');

    $conversation->refresh();
    expect($conversation->title)->toBe('Show me all users in the database');
});

test('first user message title is truncated at 80 chars', function () {
    [$conversation] = setupConversation();

    $conversation->update(['title' => null]);

    \Illuminate\Support\Facades\Http::fake([
        'api.openai.com/*' => \Illuminate\Support\Facades\Http::response([
            'choices' => [[
                'message' => ['role' => 'assistant', 'content' => 'Sure!'],
                'finish_reason' => 'stop',
            ]],
            'usage' => ['prompt_tokens' => 10, 'completion_tokens' => 5],
        ]),
    ]);

    $longMessage = str_repeat('a', 120);
    $orchestrator = app(ChatOrchestrator::class);
    $orchestrator->handleMessage($conversation, $longMessage);

    $conversation->refresh();
    expect(strlen($conversation->title))->toBeLessThanOrEqual(83); // 80 + '...'
});

test('title is not changed if already set', function () {
    [$conversation] = setupConversation();

    // Title is already set by factory as 'Test Conversation'
    \Illuminate\Support\Facades\Http::fake([
        'api.openai.com/*' => \Illuminate\Support\Facades\Http::response([
            'choices' => [[
                'message' => ['role' => 'assistant', 'content' => 'Hello!'],
                'finish_reason' => 'stop',
            ]],
            'usage' => ['prompt_tokens' => 10, 'completion_tokens' => 5],
        ]),
    ]);

    $orchestrator = app(ChatOrchestrator::class);
    $orchestrator->handleMessage($conversation, 'A new message');

    $conversation->refresh();
    expect($conversation->title)->toBe('Test Conversation');
});
