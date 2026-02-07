<?php

use App\Models\ApiCredential;
use App\Services\LlmProviders\OpenAiProvider;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    $this->credential = ApiCredential::factory()->create([
        'provider' => 'openai',
        'api_key' => 'test-key',
    ]);

    $this->provider = new OpenAiProvider($this->credential, 'gpt-4o');
});

test('formats messages correctly for openai api', function () {
    $messages = [
        ['role' => 'system', 'content' => 'You are helpful.'],
        ['role' => 'user', 'content' => 'Hello'],
        ['role' => 'assistant', 'content' => 'Hi there!'],
    ];

    $formatted = $this->provider->formatMessages($messages);

    expect($formatted)->toHaveCount(3)
        ->and($formatted[0]['role'])->toBe('system')
        ->and($formatted[0]['content'])->toBe('You are helpful.')
        ->and($formatted[1]['role'])->toBe('user')
        ->and($formatted[2]['role'])->toBe('assistant');
});

test('formats tools as function calling schema', function () {
    $tools = [
        [
            'slug' => 'document_search',
            'description' => 'Searches documents',
            'input_schema' => [
                'type' => 'object',
                'properties' => [
                    'query' => ['type' => 'string'],
                ],
                'required' => ['query'],
            ],
        ],
    ];

    $formatted = $this->provider->formatTools($tools);

    expect($formatted)->toHaveCount(1)
        ->and($formatted[0]['type'])->toBe('function')
        ->and($formatted[0]['function']['name'])->toBe('document_search')
        ->and($formatted[0]['function']['description'])->toBe('Searches documents')
        ->and($formatted[0]['function']['parameters'])->toBeArray()
        ->and($formatted[0]['function']['parameters']['properties']['query']['type'])->toBe('string');
});

test('parses response into llm response', function () {
    Http::fake([
        'api.openai.com/*' => Http::response([
            'choices' => [
                [
                    'message' => [
                        'role' => 'assistant',
                        'content' => 'Hello! How can I help?',
                    ],
                    'finish_reason' => 'stop',
                ],
            ],
            'usage' => [
                'prompt_tokens' => 25,
                'completion_tokens' => 10,
            ],
        ]),
    ]);

    $response = $this->provider->chat([
        ['role' => 'user', 'content' => 'Hello'],
    ]);

    expect($response->content)->toBe('Hello! How can I help?')
        ->and($response->finishReason)->toBe('stop')
        ->and($response->inputTokens)->toBe(25)
        ->and($response->outputTokens)->toBe(10)
        ->and($response->toolCalls)->toBeNull();
});

test('parses tool calls from response', function () {
    Http::fake([
        'api.openai.com/*' => Http::response([
            'choices' => [
                [
                    'message' => [
                        'role' => 'assistant',
                        'content' => null,
                        'tool_calls' => [
                            [
                                'id' => 'call_123',
                                'type' => 'function',
                                'function' => [
                                    'name' => 'document_search',
                                    'arguments' => '{"query":"test"}',
                                ],
                            ],
                        ],
                    ],
                    'finish_reason' => 'tool_calls',
                ],
            ],
            'usage' => [
                'prompt_tokens' => 50,
                'completion_tokens' => 20,
            ],
        ]),
    ]);

    $response = $this->provider->chat([
        ['role' => 'user', 'content' => 'Search for test'],
    ]);

    expect($response->toolCalls)->toHaveCount(1)
        ->and($response->toolCalls[0]['id'])->toBe('call_123')
        ->and($response->toolCalls[0]['name'])->toBe('document_search')
        ->and($response->toolCalls[0]['arguments'])->toBe(['query' => 'test'])
        ->and($response->finishReason)->toBe('tool_calls');
});
