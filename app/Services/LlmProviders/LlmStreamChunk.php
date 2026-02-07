<?php

namespace App\Services\LlmProviders;

class LlmStreamChunk
{
    /**
     * @param  array{id?: string, name?: string, arguments?: string}|null  $toolCall
     */
    public function __construct(
        public ?string $contentDelta = null,
        public ?array $toolCall = null,
        public bool $isDone = false,
        public ?int $inputTokens = null,
        public ?int $outputTokens = null,
    ) {}
}
