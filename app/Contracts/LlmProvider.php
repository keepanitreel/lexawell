<?php

namespace App\Contracts;

use App\Services\LlmProviders\LlmResponse;
use App\Services\LlmProviders\LlmStreamChunk;
use Generator;

interface LlmProvider
{
    /**
     * @param  list<array{role: string, content: string}>  $messages
     * @param  list<array<string, mixed>>  $tools
     * @param  array<string, mixed>  $options
     */
    public function chat(array $messages, array $tools = [], array $options = []): LlmResponse;

    /**
     * @param  list<array{role: string, content: string}>  $messages
     * @param  list<array<string, mixed>>  $tools
     * @param  array<string, mixed>  $options
     * @return Generator<int, LlmStreamChunk>
     */
    public function stream(array $messages, array $tools = [], array $options = []): Generator;

    public function supportsTools(): bool;

    public function name(): string;
}
