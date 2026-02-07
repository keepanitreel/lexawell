<?php

namespace App\Services\Tools;

use App\Contracts\ToolInterface;
use App\Models\DataSource;
use App\Models\Document;
use App\Services\Extractors\ExtractorFactory;

class FileReaderTool implements ToolInterface
{
    public function name(): string
    {
        return 'File Reader';
    }

    public function slug(): string
    {
        return 'file_reader';
    }

    public function description(): string
    {
        return 'Reads and extracts text content from a document file.';
    }

    /**
     * @return array<string, mixed>
     */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'document_id' => ['type' => 'integer', 'description' => 'The document ID to read'],
            ],
            'required' => ['document_id'],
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
                'title' => ['type' => 'string'],
                'content' => ['type' => 'string'],
                'mime_type' => ['type' => 'string'],
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     */
    public function execute(array $input, ?DataSource $dataSource = null): ToolResult
    {
        $documentId = $input['document_id'] ?? null;

        if (! $documentId) {
            return ToolResult::error('Document ID is required.');
        }

        $query = Document::query()->where('id', $documentId);

        if ($dataSource) {
            $query->where('data_source_id', $dataSource->id);
        }

        $document = $query->first();

        if (! $document) {
            return ToolResult::error('Document not found.');
        }

        if (! $document->file_path || ! file_exists($document->file_path)) {
            return ToolResult::error('Document file not found on disk.');
        }

        if (! $document->mime_type) {
            return ToolResult::error('Document has no MIME type for extraction.');
        }

        try {
            $extractor = ExtractorFactory::make($document->mime_type);
            $content = $extractor->extract($document->file_path);

            return ToolResult::success(
                "Read content from \"{$document->title}\".",
                [
                    'title' => $document->title,
                    'content' => $content,
                    'mime_type' => $document->mime_type,
                ],
                'file',
            );
        } catch (\Throwable $e) {
            return ToolResult::error("Failed to read document: {$e->getMessage()}");
        }
    }
}
