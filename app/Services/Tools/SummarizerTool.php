<?php

namespace App\Services\Tools;

use App\Contracts\ToolInterface;
use App\Models\ApiCredential;
use App\Models\DataSource;
use Illuminate\Support\Facades\Http;

class SummarizerTool implements ToolInterface
{
    public function name(): string
    {
        return 'Summarizer';
    }

    public function slug(): string
    {
        return 'summarizer';
    }

    public function description(): string
    {
        return 'Summarizes text content using the team\'s configured LLM.';
    }

    /**
     * @return array<string, mixed>
     */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'text' => ['type' => 'string', 'description' => 'The text to summarize'],
                'max_length' => ['type' => 'integer', 'description' => 'Approximate max length of summary in words', 'default' => 200],
            ],
            'required' => ['text'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function outputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'summary' => ['type' => 'string'],
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     */
    public function execute(array $input, ?DataSource $dataSource = null): ToolResult
    {
        $text = $input['text'] ?? '';
        $maxLength = $input['max_length'] ?? 200;

        if (empty($text)) {
            return ToolResult::error('Text to summarize is required.');
        }

        $teamId = $dataSource?->team_id;

        if (! $teamId) {
            return ToolResult::error('A data source with a team context is required for LLM access.');
        }

        $credential = ApiCredential::withoutGlobalScopes()
            ->where('team_id', $teamId)
            ->where('provider', 'openai')
            ->where('is_default', true)
            ->first();

        if (! $credential) {
            return ToolResult::error('No default OpenAI API credential found for the team.');
        }

        try {
            $response = Http::withToken($credential->api_key)
                ->timeout(30)
                ->post('https://api.openai.com/v1/chat/completions', [
                    'model' => 'gpt-4o-mini',
                    'messages' => [
                        [
                            'role' => 'system',
                            'content' => "You are a summarization assistant. Summarize the given text concisely in approximately {$maxLength} words. Focus on key points and maintain accuracy.",
                        ],
                        [
                            'role' => 'user',
                            'content' => $text,
                        ],
                    ],
                    'max_tokens' => $maxLength * 2,
                ])
                ->throw();

            $summary = $response->json('choices.0.message.content', '');

            return ToolResult::success(
                $summary,
                ['summary' => $summary],
            );
        } catch (\Throwable $e) {
            return ToolResult::error("Summarization failed: {$e->getMessage()}");
        }
    }
}
