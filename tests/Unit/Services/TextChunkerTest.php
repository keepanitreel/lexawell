<?php

use App\Services\Indexing\TextChunker;

beforeEach(function () {
    $this->chunker = new TextChunker;
});

it('chunks text by paragraphs', function () {
    $text = "First paragraph with some content.\n\nSecond paragraph with more content.\n\nThird paragraph here.";

    $chunks = $this->chunker->chunk($text, maxTokens: 500, overlap: 0);

    expect($chunks)->toHaveCount(1)
        ->and($chunks[0]['content'])->toContain('First paragraph')
        ->and($chunks[0]['content'])->toContain('Third paragraph')
        ->and($chunks[0]['position'])->toBe(0);
});

it('respects max token limit', function () {
    $paragraphs = [];
    for ($i = 0; $i < 10; $i++) {
        $paragraphs[] = 'This is paragraph number '.$i.' with enough words to count toward token limits in our chunking test.';
    }
    $text = implode("\n\n", $paragraphs);

    $chunks = $this->chunker->chunk($text, maxTokens: 30, overlap: 0);

    expect($chunks)->not->toBeEmpty();

    foreach ($chunks as $chunk) {
        expect($chunk['token_count'])->toBeLessThanOrEqual(30);
    }
});

it('adds overlap between chunks', function () {
    $paragraphs = [];
    for ($i = 0; $i < 6; $i++) {
        $paragraphs[] = 'Paragraph number '.$i.' contains unique words for testing overlap functionality in the text chunker service.';
    }
    $text = implode("\n\n", $paragraphs);

    $chunksWithoutOverlap = $this->chunker->chunk($text, maxTokens: 40, overlap: 0);
    $chunksWithOverlap = $this->chunker->chunk($text, maxTokens: 40, overlap: 10);

    // With overlap, later chunks should contain words from previous chunks
    if (count($chunksWithOverlap) > 1) {
        $firstChunkWords = explode(' ', $chunksWithOverlap[0]['content']);
        $lastWord = end($firstChunkWords);
        expect($chunksWithOverlap[1]['content'])->toContain($lastWord);
    }
});

it('handles empty text', function () {
    expect($this->chunker->chunk(''))->toBe([])
        ->and($this->chunker->chunk('   '))->toBe([])
        ->and($this->chunker->chunk("\n\n"))->toBe([]);
});

it('correctly estimates token count', function () {
    // "hello world" = 2 words * 1.3 = 2.6 → ceil → 3
    expect($this->chunker->estimateTokens('hello world'))->toBe(3);
});

it('assigns sequential positions to chunks', function () {
    $paragraphs = [];
    for ($i = 0; $i < 10; $i++) {
        $paragraphs[] = 'Paragraph '.$i.' with enough content to force multiple chunks during the splitting process.';
    }
    $text = implode("\n\n", $paragraphs);

    $chunks = $this->chunker->chunk($text, maxTokens: 30, overlap: 0);

    foreach ($chunks as $index => $chunk) {
        expect($chunk['position'])->toBe($index);
    }
});
