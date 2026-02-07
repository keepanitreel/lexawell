<?php

use App\Models\DataSource;
use App\Models\Document;
use App\Models\DocumentChunk;
use App\Models\Team;
use App\Services\Tools\DocumentSearchTool;

beforeEach(function () {
    $this->tool = new DocumentSearchTool;
    $this->team = Team::factory()->create();
    $this->dataSource = DataSource::factory()->create(['team_id' => $this->team->id]);
    $this->document = Document::factory()->create([
        'data_source_id' => $this->dataSource->id,
        'title' => 'Test Document',
    ]);
});

test('searches document chunks by keyword', function () {
    DocumentChunk::factory()->create([
        'document_id' => $this->document->id,
        'content' => 'Laravel is a PHP framework for building web applications.',
        'position' => 0,
    ]);

    DocumentChunk::factory()->create([
        'document_id' => $this->document->id,
        'content' => 'Vue.js is a JavaScript framework.',
        'position' => 1,
    ]);

    $result = $this->tool->execute(['query' => 'Laravel'], $this->dataSource);

    expect($result->success)->toBeTrue()
        ->and($result->data['results'])->toHaveCount(1)
        ->and($result->data['results'][0]['document_title'])->toBe('Test Document')
        ->and($result->data['results'][0]['content'])->toContain('Laravel');
});

test('returns ranked results with snippets', function () {
    for ($i = 0; $i < 5; $i++) {
        DocumentChunk::factory()->create([
            'document_id' => $this->document->id,
            'content' => "Chunk {$i} contains the search term framework in it.",
            'position' => $i,
        ]);
    }

    $result = $this->tool->execute(['query' => 'framework'], $this->dataSource);

    expect($result->success)->toBeTrue()
        ->and($result->data['results'])->toHaveCount(5)
        ->and($result->content)->toContain('5 result(s)');

    foreach ($result->data['results'] as $item) {
        expect($item)->toHaveKeys(['document_title', 'content', 'position']);
    }
});

test('respects limit parameter', function () {
    for ($i = 0; $i < 10; $i++) {
        DocumentChunk::factory()->create([
            'document_id' => $this->document->id,
            'content' => "Chunk {$i} with keyword test inside.",
            'position' => $i,
        ]);
    }

    $result = $this->tool->execute(['query' => 'test', 'limit' => 3], $this->dataSource);

    expect($result->success)->toBeTrue()
        ->and($result->data['results'])->toHaveCount(3);
});
