<?php

namespace App\Jobs;

use App\Models\ApiCredential;
use App\Models\Document;
use App\Models\DocumentChunk;
use App\Services\Extractors\ExtractorFactory;
use App\Services\Indexing\EmbeddingService;
use App\Services\Indexing\TextChunker;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Throwable;

class IndexDocumentJob implements ShouldQueue
{
    use Queueable;

    public function __construct(public Document $document) {}

    public function handle(TextChunker $chunker, EmbeddingService $embeddingService): void
    {
        $dataSource = $this->document->dataSource;
        $dataSource->update(['status' => 'indexing']);

        try {
            $extractor = ExtractorFactory::make($this->document->mime_type);
            $text = $extractor->extract($this->document->file_path);

            $chunks = $chunker->chunk($text);

            if (empty($chunks)) {
                $this->document->update(['chunk_count' => 0]);
                $dataSource->update(['status' => 'ready']);

                return;
            }

            $credential = ApiCredential::withoutGlobalScopes()
                ->where('team_id', $dataSource->team_id)
                ->where('provider', 'openai')
                ->where('is_default', true)
                ->first();

            $texts = array_map(fn ($chunk) => $chunk['content'], $chunks);
            $embeddings = $credential
                ? $embeddingService->embedBatch($texts, $credential)
                : array_fill(0, count($chunks), null);

            foreach ($chunks as $index => $chunk) {
                DocumentChunk::create([
                    'document_id' => $this->document->id,
                    'content' => $chunk['content'],
                    'embedding' => $embeddings[$index] ? json_encode($embeddings[$index]) : null,
                    'token_count' => $chunk['token_count'],
                    'position' => $chunk['position'],
                ]);
            }

            $this->document->update(['chunk_count' => count($chunks)]);
            $dataSource->update(['status' => 'ready']);
        } catch (Throwable $e) {
            Log::error('IndexDocumentJob failed', [
                'document_id' => $this->document->id,
                'error' => $e->getMessage(),
            ]);

            $dataSource->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
            ]);

            throw $e;
        }
    }
}
