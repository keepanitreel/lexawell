<?php

namespace App\Services\Tools;

use App\Contracts\ToolInterface;
use App\Models\DataSource;
use App\Models\DocumentChunk;

class DocumentSearchTool implements ToolInterface
{
    public function name(): string
    {
        return 'Document Search';
    }

    public function slug(): string
    {
        return 'document_search';
    }

    public function description(): string
    {
        return 'Searches indexed document chunks by keyword to find relevant content.';
    }

    /**
     * @return array<string, mixed>
     */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'query' => ['type' => 'string', 'description' => 'The search query'],
                'limit' => ['type' => 'integer', 'description' => 'Maximum results to return', 'default' => 10],
            ],
            'required' => ['query'],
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
                'results' => [
                    'type' => 'array',
                    'items' => [
                        'type' => 'object',
                        'properties' => [
                            'document_title' => ['type' => 'string'],
                            'content' => ['type' => 'string'],
                            'position' => ['type' => 'integer'],
                        ],
                    ],
                ],
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     */
    public function execute(array $input, ?DataSource $dataSource = null): ToolResult
    {
        $query = $input['query'] ?? '';
        $limit = min($input['limit'] ?? 10, 50);

        if (empty($query)) {
            return ToolResult::error('Search query is required.');
        }

        $chunks = DocumentChunk::query()
            ->whereHas('document', function ($q) use ($dataSource) {
                if ($dataSource) {
                    $q->where('data_source_id', $dataSource->id);
                }
            })
            ->where('content', 'like', '%'.str_replace(['%', '_'], ['\%', '\_'], $query).'%')
            ->with('document:id,title,data_source_id')
            ->limit($limit)
            ->get();

        if ($chunks->isEmpty()) {
            return ToolResult::success('No results found for the given query.', ['results' => []]);
        }

        $results = $chunks->map(fn (DocumentChunk $chunk) => [
            'document_title' => $chunk->document->title,
            'content' => mb_strlen($chunk->content) > 500
                ? mb_substr($chunk->content, 0, 500).'...'
                : $chunk->content,
            'position' => $chunk->position,
        ])->all();

        return ToolResult::success(
            "Found {$chunks->count()} result(s) matching \"{$query}\".",
            ['results' => $results],
        );
    }
}
