<?php

namespace App\Services\Tools;

class ToolResult
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function __construct(
        public string $content,
        public array $data,
        public string $type,
        public bool $success,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function success(string $content, array $data = [], string $type = 'text'): self
    {
        return new self(
            content: $content,
            data: $data,
            type: $type,
            success: true,
        );
    }

    public static function error(string $message): self
    {
        return new self(
            content: $message,
            data: [],
            type: 'error',
            success: false,
        );
    }
}
