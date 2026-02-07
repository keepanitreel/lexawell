<?php

namespace App\Contracts;

use App\Models\DataSource;
use App\Services\Tools\ToolResult;

interface ToolInterface
{
    public function name(): string;

    public function slug(): string;

    public function description(): string;

    /**
     * @return array<string, mixed>
     */
    public function inputSchema(): array;

    /**
     * @return array<string, mixed>
     */
    public function outputSchema(): array;

    /**
     * @param  array<string, mixed>  $input
     */
    public function execute(array $input, ?DataSource $dataSource = null): ToolResult;
}
