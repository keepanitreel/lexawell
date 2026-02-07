<?php

use App\Jobs\IndexDocumentJob;
use App\Models\ApiCredential;
use App\Models\DataSource;
use App\Models\Document;
use App\Models\DocumentChunk;
use App\Models\Team;
use App\Models\User;
use App\Services\Indexing\EmbeddingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->team = Team::factory()->create();
    $this->team->users()->attach($this->user, ['role' => 'owner']);

    $this->actingAs($this->user);
    session(['current_team_id' => $this->team->id]);

    Storage::fake('local');
});

it('extracts text and creates chunks', function () {
    $this->mock(EmbeddingService::class, function ($mock) {
        $mock->shouldReceive('embedBatch')
            ->andReturn([array_fill(0, 1536, 0.1)]);
    });

    $credential = ApiCredential::factory()->for($this->team)->default()->create([
        'provider' => 'openai',
    ]);

    $dataSource = DataSource::factory()->for($this->team)->pending()->create();

    // Create a temp text file
    $filePath = tempnam(sys_get_temp_dir(), 'test_');
    file_put_contents($filePath, 'This is a test document with enough text to create at least one chunk.');

    $document = Document::factory()->for($dataSource)->create([
        'file_path' => $filePath,
        'mime_type' => 'text/plain',
    ]);

    IndexDocumentJob::dispatchSync($document);

    expect(DocumentChunk::where('document_id', $document->id)->count())->toBeGreaterThanOrEqual(1)
        ->and($document->fresh()->chunk_count)->toBeGreaterThanOrEqual(1);

    @unlink($filePath);
});

it('updates data source status to ready', function () {
    $this->mock(EmbeddingService::class, function ($mock) {
        $mock->shouldReceive('embedBatch')
            ->andReturn([array_fill(0, 1536, 0.1)]);
    });

    ApiCredential::factory()->for($this->team)->default()->create([
        'provider' => 'openai',
    ]);

    $dataSource = DataSource::factory()->for($this->team)->pending()->create();

    $filePath = tempnam(sys_get_temp_dir(), 'test_');
    file_put_contents($filePath, 'Some document content for the indexing test.');

    $document = Document::factory()->for($dataSource)->create([
        'file_path' => $filePath,
        'mime_type' => 'text/plain',
    ]);

    IndexDocumentJob::dispatchSync($document);

    expect($dataSource->fresh()->status)->toBe('ready');

    @unlink($filePath);
});

it('sets status to failed on error', function () {
    $dataSource = DataSource::factory()->for($this->team)->pending()->create();

    $document = Document::factory()->for($dataSource)->create([
        'file_path' => '/nonexistent/path/file.txt',
        'mime_type' => 'text/plain',
    ]);

    try {
        IndexDocumentJob::dispatchSync($document);
    } catch (Throwable) {
        // Expected
    }

    expect($dataSource->fresh()->status)->toBe('failed')
        ->and($dataSource->fresh()->error_message)->not->toBeNull();
});

it('updates document chunk count', function () {
    $this->mock(EmbeddingService::class, function ($mock) {
        $mock->shouldReceive('embedBatch')
            ->andReturn([
                array_fill(0, 1536, 0.1),
                array_fill(0, 1536, 0.2),
            ]);
    });

    ApiCredential::factory()->for($this->team)->default()->create([
        'provider' => 'openai',
    ]);

    $dataSource = DataSource::factory()->for($this->team)->pending()->create();

    // Create content with multiple paragraphs to get multiple chunks
    $paragraphs = [];
    for ($i = 0; $i < 20; $i++) {
        $paragraphs[] = "This is paragraph number {$i} with enough words to make it substantial for the chunking algorithm to process and split into multiple pieces during indexing.";
    }
    $content = implode("\n\n", $paragraphs);

    $filePath = tempnam(sys_get_temp_dir(), 'test_');
    file_put_contents($filePath, $content);

    $document = Document::factory()->for($dataSource)->create([
        'file_path' => $filePath,
        'mime_type' => 'text/plain',
    ]);

    // Need to allow any number of embeddings
    $this->mock(EmbeddingService::class, function ($mock) {
        $mock->shouldReceive('embedBatch')
            ->andReturnUsing(function ($texts) {
                return array_map(fn () => array_fill(0, 1536, 0.1), $texts);
            });
    });

    IndexDocumentJob::dispatchSync($document);

    $chunkCount = DocumentChunk::where('document_id', $document->id)->count();
    expect($document->fresh()->chunk_count)->toBe($chunkCount)
        ->and($chunkCount)->toBeGreaterThan(0);

    @unlink($filePath);
});
