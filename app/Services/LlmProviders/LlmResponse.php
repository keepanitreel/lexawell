<?php

namespace App\Services\LlmProviders;

class LlmResponse
{
    /**
     * @param  list<array{id: string, name: string, arguments: array<string, mixed>}>|null  $toolCalls
     */
    public function __construct(
        public string $content,
        public ?array $toolCalls,
        public int $inputTokens,
        public int $outputTokens,
        public string $finishReason,
    ) {}
}
