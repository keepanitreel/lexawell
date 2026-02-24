<?php

use App\Models\AgentMemory;
use App\Services\Indexing\EmbeddingService;
use App\Services\Memory\AgentMemoryService;

it('produces consistent content hashes', function () {
    $hash1 = AgentMemory::hashContent('VinChex has 35,416 VINs');
    $hash2 = AgentMemory::hashContent('VinChex has 35,416 VINs');
    $hash3 = AgentMemory::hashContent('  VinChex  has  35,416  VINs  ');

    expect($hash1)->toBe($hash2)
        ->and($hash1)->toBe($hash3); // Normalized whitespace
});

it('produces different hashes for different content', function () {
    $hash1 = AgentMemory::hashContent('VinChex has 35,416 VINs');
    $hash2 = AgentMemory::hashContent('VinChex has 40,000 VINs');

    expect($hash1)->not->toBe($hash2);
});

it('formats memories for prompt', function () {
    $embeddingService = Mockery::mock(EmbeddingService::class);
    $service = new AgentMemoryService($embeddingService);

    $memories = new \Illuminate\Database\Eloquent\Collection([
        new AgentMemory(['content' => 'VinChex has 35,416 VINs', 'category' => 'fact']),
        new AgentMemory(['content' => 'User prefers CSV exports', 'category' => 'preference']),
    ]);

    $result = $service->formatForPrompt($memories);

    expect($result)->toContain('Recalled Memories')
        ->and($result)->toContain('[fact] VinChex has 35,416 VINs')
        ->and($result)->toContain('[preference] User prefers CSV exports');
});

it('returns empty string for empty memory collection', function () {
    $embeddingService = Mockery::mock(EmbeddingService::class);
    $service = new AgentMemoryService($embeddingService);

    $result = $service->formatForPrompt(new \Illuminate\Database\Eloquent\Collection);

    expect($result)->toBe('');
});

it('respects token budget when formatting', function () {
    $embeddingService = Mockery::mock(EmbeddingService::class);
    $service = new AgentMemoryService($embeddingService);

    // Create many long memories to exceed budget
    $memories = new \Illuminate\Database\Eloquent\Collection;
    for ($i = 0; $i < 50; $i++) {
        $memories->push(new AgentMemory([
            'content' => str_repeat('word ', 100), // ~500 chars each
            'category' => 'fact',
        ]));
    }

    $result = $service->formatForPrompt($memories);

    // Should be truncated well under the raw total
    expect(mb_strlen($result))->toBeLessThan(5000);
});
