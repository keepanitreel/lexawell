<?php

namespace App\Services\LlmProviders;

use App\Contracts\LlmProvider;
use App\Models\ApiCredential;
use Generator;
use Illuminate\Support\Facades\Http;

class OpenAiProvider implements LlmProvider
{
    public function __construct(
        private ApiCredential $credential,
        private string $model = 'gpt-4o',
    ) {}

    public function name(): string
    {
        return 'openai';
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
        $payload = [
            'model' => $this->model,
            'messages' => $this->formatMessages($messages),
        ];

        if (! empty($tools)) {
            $payload['tools'] = $this->formatTools($tools);
        }

        $response = Http::withToken($this->credential->api_key)
            ->timeout(120)
            ->post('https://api.openai.com/v1/chat/completions', $payload)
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
        $payload = [
            'model' => $this->model,
            'messages' => $this->formatMessages($messages),
            'stream' => true,
            'stream_options' => ['include_usage' => true],
        ];

        if (! empty($tools)) {
            $payload['tools'] = $this->formatTools($tools);
        }

        $response = Http::withToken($this->credential->api_key)
            ->withOptions(['stream' => true])
            ->timeout(120)
            ->post('https://api.openai.com/v1/chat/completions', $payload);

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

                if ($data === '[DONE]') {
                    yield new LlmStreamChunk(isDone: true);

                    return;
                }

                $json = json_decode($data, true);

                if (! $json) {
                    continue;
                }

                yield $this->parseStreamChunk($json);
            }
        }
    }

    /**
     * @param  list<array{role: string, content: string}>  $messages
     * @return list<array<string, mixed>>
     */
    public function formatMessages(array $messages): array
    {
        return array_map(function (array $message) {
            $formatted = [
                'role' => $message['role'],
                'content' => $message['content'] ?? '',
            ];

            if (isset($message['tool_call_id'])) {
                $formatted['tool_call_id'] = $message['tool_call_id'];
            }

            if (isset($message['tool_calls'])) {
                $formatted['content'] = $message['content'] ?? null;
                $formatted['tool_calls'] = array_map(function (array $tc) {
                    // Already in OpenAI format (loaded from DB)
                    if (isset($tc['function'])) {
                        return $tc;
                    }

                    // Flat format (from streaming accumulator) — convert to OpenAI format
                    return [
                        'id' => $tc['id'],
                        'type' => 'function',
                        'function' => [
                            'name' => $tc['name'],
                            'arguments' => is_string($tc['arguments']) ? $tc['arguments'] : json_encode($tc['arguments']),
                        ],
                    ];
                }, $message['tool_calls']);
            }

            return $formatted;
        }, $messages);
    }

    /**
     * @param  list<array<string, mixed>>  $tools
     * @return list<array<string, mixed>>
     */
    public function formatTools(array $tools): array
    {
        return array_map(fn (array $tool) => [
            'type' => 'function',
            'function' => [
                'name' => $tool['slug'],
                'description' => $tool['description'],
                'parameters' => $tool['input_schema'],
            ],
        ], $tools);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function parseResponse(array $data): LlmResponse
    {
        $choice = $data['choices'][0] ?? [];
        $message = $choice['message'] ?? [];
        $usage = $data['usage'] ?? [];

        $toolCalls = null;

        if (! empty($message['tool_calls'])) {
            $toolCalls = array_map(fn (array $tc) => [
                'id' => $tc['id'],
                'name' => $tc['function']['name'],
                'arguments' => json_decode($tc['function']['arguments'], true) ?? [],
            ], $message['tool_calls']);
        }

        return new LlmResponse(
            content: $message['content'] ?? '',
            toolCalls: $toolCalls,
            inputTokens: $usage['prompt_tokens'] ?? 0,
            outputTokens: $usage['completion_tokens'] ?? 0,
            finishReason: $choice['finish_reason'] ?? 'stop',
        );
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function parseStreamChunk(array $data): LlmStreamChunk
    {
        $choice = $data['choices'][0] ?? null;
        $usage = $data['usage'] ?? null;

        $contentDelta = $choice['delta']['content'] ?? null;
        $toolCall = null;

        if (! empty($choice['delta']['tool_calls'])) {
            $tc = $choice['delta']['tool_calls'][0];
            $toolCall = [
                'id' => $tc['id'] ?? null,
                'name' => $tc['function']['name'] ?? null,
                'arguments' => $tc['function']['arguments'] ?? null,
            ];
        }

        return new LlmStreamChunk(
            contentDelta: $contentDelta,
            toolCall: $toolCall,
            isDone: ($choice['finish_reason'] ?? null) === 'stop',
            inputTokens: $usage['prompt_tokens'] ?? null,
            outputTokens: $usage['completion_tokens'] ?? null,
        );
    }
}
