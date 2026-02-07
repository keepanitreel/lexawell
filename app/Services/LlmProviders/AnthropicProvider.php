<?php

namespace App\Services\LlmProviders;

use App\Contracts\LlmProvider;
use App\Models\ApiCredential;
use Generator;
use Illuminate\Support\Facades\Http;

class AnthropicProvider implements LlmProvider
{
    public function __construct(
        private ApiCredential $credential,
        private string $model = 'claude-sonnet-4-5-20250929',
    ) {}

    public function name(): string
    {
        return 'anthropic';
    }

    public function supportsTools(): bool
    {
        return true;
    }

    /**
     * @param  list<array{role: string, content: string}>  $messages
     * @param  list<array<string, mixed>>  $tools
     * @param  array<string, mixed>  $options
     */
    public function chat(array $messages, array $tools = [], array $options = []): LlmResponse
    {
        $systemPrompt = $this->extractSystemPrompt($messages);
        $formattedMessages = $this->formatMessages($messages);

        $payload = [
            'model' => $this->model,
            'max_tokens' => $options['max_tokens'] ?? 4096,
            'messages' => $formattedMessages,
        ];

        if ($systemPrompt) {
            $payload['system'] = $systemPrompt;
        }

        if (! empty($tools)) {
            $payload['tools'] = $this->formatTools($tools);
        }

        $response = Http::withHeaders([
            'x-api-key' => $this->credential->api_key,
            'anthropic-version' => '2023-06-01',
        ])
            ->timeout(120)
            ->post('https://api.anthropic.com/v1/messages', $payload)
            ->throw();

        return $this->parseResponse($response->json());
    }

    /**
     * @param  list<array{role: string, content: string}>  $messages
     * @param  list<array<string, mixed>>  $tools
     * @param  array<string, mixed>  $options
     * @return Generator<int, LlmStreamChunk>
     */
    public function stream(array $messages, array $tools = [], array $options = []): Generator
    {
        $systemPrompt = $this->extractSystemPrompt($messages);
        $formattedMessages = $this->formatMessages($messages);

        $payload = [
            'model' => $this->model,
            'max_tokens' => $options['max_tokens'] ?? 4096,
            'messages' => $formattedMessages,
            'stream' => true,
        ];

        if ($systemPrompt) {
            $payload['system'] = $systemPrompt;
        }

        if (! empty($tools)) {
            $payload['tools'] = $this->formatTools($tools);
        }

        $response = Http::withHeaders([
            'x-api-key' => $this->credential->api_key,
            'anthropic-version' => '2023-06-01',
        ])
            ->withOptions(['stream' => true])
            ->timeout(120)
            ->post('https://api.anthropic.com/v1/messages', $payload);

        $body = $response->getBody();
        $buffer = '';

        while (! $body->eof()) {
            $buffer .= $body->read(1024);

            while (($pos = strpos($buffer, "\n")) !== false) {
                $line = substr($buffer, 0, $pos);
                $buffer = substr($buffer, $pos + 1);

                $line = trim($line);

                if (! str_starts_with($line, 'data: ')) {
                    continue;
                }

                $data = substr($line, 6);
                $json = json_decode($data, true);

                if (! $json) {
                    continue;
                }

                $chunk = $this->parseStreamEvent($json);

                if ($chunk) {
                    yield $chunk;

                    if ($chunk->isDone) {
                        return;
                    }
                }
            }
        }
    }

    /**
     * @param  list<array{role: string, content: string}>  $messages
     * @return list<array<string, mixed>>
     */
    public function formatMessages(array $messages): array
    {
        return collect($messages)
            ->filter(fn (array $m) => $m['role'] !== 'system')
            ->map(function (array $message) {
                if ($message['role'] === 'tool') {
                    return [
                        'role' => 'user',
                        'content' => [[
                            'type' => 'tool_result',
                            'tool_use_id' => $message['tool_call_id'] ?? '',
                            'content' => $message['content'] ?? '',
                        ]],
                    ];
                }

                if (isset($message['tool_calls'])) {
                    $content = [];

                    if (! empty($message['content'])) {
                        $content[] = ['type' => 'text', 'text' => $message['content']];
                    }

                    foreach ($message['tool_calls'] as $tc) {
                        $content[] = [
                            'type' => 'tool_use',
                            'id' => $tc['id'],
                            'name' => $tc['function']['name'] ?? $tc['name'],
                            'input' => is_string($tc['function']['arguments'] ?? null)
                                ? json_decode($tc['function']['arguments'], true) ?? []
                                : ($tc['arguments'] ?? []),
                        ];
                    }

                    return [
                        'role' => 'assistant',
                        'content' => $content,
                    ];
                }

                return [
                    'role' => $message['role'],
                    'content' => $message['content'] ?? '',
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @param  list<array<string, mixed>>  $tools
     * @return list<array<string, mixed>>
     */
    public function formatTools(array $tools): array
    {
        return array_map(fn (array $tool) => [
            'name' => $tool['slug'],
            'description' => $tool['description'],
            'input_schema' => $tool['input_schema'],
        ], $tools);
    }

    /**
     * @param  list<array{role: string, content: string}>  $messages
     */
    private function extractSystemPrompt(array $messages): ?string
    {
        foreach ($messages as $message) {
            if ($message['role'] === 'system') {
                return $message['content'];
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function parseResponse(array $data): LlmResponse
    {
        $content = '';
        $toolCalls = null;
        $finishReason = $data['stop_reason'] ?? 'stop';

        foreach ($data['content'] ?? [] as $block) {
            if ($block['type'] === 'text') {
                $content .= $block['text'];
            } elseif ($block['type'] === 'tool_use') {
                $toolCalls ??= [];
                $toolCalls[] = [
                    'id' => $block['id'],
                    'name' => $block['name'],
                    'arguments' => $block['input'] ?? [],
                ];
            }
        }

        if ($finishReason === 'end_turn') {
            $finishReason = 'stop';
        } elseif ($finishReason === 'tool_use') {
            $finishReason = 'tool_calls';
        }

        $usage = $data['usage'] ?? [];

        return new LlmResponse(
            content: $content,
            toolCalls: $toolCalls,
            inputTokens: $usage['input_tokens'] ?? 0,
            outputTokens: $usage['output_tokens'] ?? 0,
            finishReason: $finishReason,
        );
    }

    /**
     * @param  array<string, mixed>  $event
     */
    private function parseStreamEvent(array $event): ?LlmStreamChunk
    {
        $type = $event['type'] ?? '';

        return match ($type) {
            'content_block_delta' => $this->parseContentDelta($event),
            'message_delta' => new LlmStreamChunk(
                isDone: true,
                outputTokens: $event['usage']['output_tokens'] ?? null,
            ),
            'message_start' => new LlmStreamChunk(
                inputTokens: $event['message']['usage']['input_tokens'] ?? null,
            ),
            'content_block_start' => $this->parseContentBlockStart($event),
            default => null,
        };
    }

    /**
     * @param  array<string, mixed>  $event
     */
    private function parseContentDelta(array $event): LlmStreamChunk
    {
        $delta = $event['delta'] ?? [];

        if (($delta['type'] ?? '') === 'text_delta') {
            return new LlmStreamChunk(contentDelta: $delta['text'] ?? null);
        }

        if (($delta['type'] ?? '') === 'input_json_delta') {
            return new LlmStreamChunk(toolCall: ['arguments' => $delta['partial_json'] ?? '']);
        }

        return new LlmStreamChunk;
    }

    /**
     * @param  array<string, mixed>  $event
     */
    private function parseContentBlockStart(array $event): ?LlmStreamChunk
    {
        $block = $event['content_block'] ?? [];

        if (($block['type'] ?? '') === 'tool_use') {
            return new LlmStreamChunk(toolCall: [
                'id' => $block['id'] ?? null,
                'name' => $block['name'] ?? null,
            ]);
        }

        return null;
    }
}
