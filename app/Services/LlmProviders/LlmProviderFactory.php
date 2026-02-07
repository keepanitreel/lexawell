<?php

namespace App\Services\LlmProviders;

use App\Contracts\LlmProvider;
use App\Models\ApiCredential;

class LlmProviderFactory
{
    public static function make(ApiCredential $credential, ?string $model = null): LlmProvider
    {
        return match ($credential->provider) {
            'openai' => new OpenAiProvider($credential, $model ?? 'gpt-4o'),
            'anthropic' => new AnthropicProvider($credential, $model ?? 'claude-sonnet-4-5-20250929'),
            default => throw new \InvalidArgumentException("Unsupported LLM provider: {$credential->provider}"),
        };
    }
}
