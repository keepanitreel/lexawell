<?php

use App\Services\Memory\AgentMemoryService;
use App\Services\Tools\SaveMemoryTool;

it('requires context to execute', function () {
    $memoryService = Mockery::mock(AgentMemoryService::class);
    $tool = new SaveMemoryTool($memoryService);

    $result = $tool->execute(['content' => 'some fact']);

    expect($result->success)->toBeFalse()
        ->and($result->content)->toContain('context');
});

it('requires content field', function () {
    $memoryService = Mockery::mock(AgentMemoryService::class);
    $tool = (new SaveMemoryTool($memoryService))->withContext(1, 1, 1);

    $result = $tool->execute(['content' => '']);

    expect($result->success)->toBeFalse()
        ->and($result->content)->toContain('required');
});

it('rejects content over 1000 characters', function () {
    $memoryService = Mockery::mock(AgentMemoryService::class);
    $tool = (new SaveMemoryTool($memoryService))->withContext(1, 1, 1);

    $result = $tool->execute(['content' => str_repeat('a', 1001)]);

    expect($result->success)->toBeFalse()
        ->and($result->content)->toContain('1000');
});

it('returns duplicate message when service returns false', function () {
    $memoryService = Mockery::mock(AgentMemoryService::class);
    $memoryService->shouldReceive('save')->andReturn(false);

    $tool = (new SaveMemoryTool($memoryService))->withContext(1, 1, 1);
    $result = $tool->execute(['content' => 'already known fact']);

    expect($result->success)->toBeTrue()
        ->and($result->content)->toContain('already exists')
        ->and($result->data['saved'])->toBeFalse();
});

it('returns success when memory is saved', function () {
    $memoryService = Mockery::mock(AgentMemoryService::class);
    $memoryService->shouldReceive('save')->andReturn(new \App\Models\AgentMemory);

    $tool = (new SaveMemoryTool($memoryService))->withContext(1, 1, 1);
    $result = $tool->execute(['content' => 'VinChex has 35,416 VINs', 'category' => 'fact']);

    expect($result->success)->toBeTrue()
        ->and($result->data['saved'])->toBeTrue();
});

it('defaults category to fact for invalid values', function () {
    $memoryService = Mockery::mock(AgentMemoryService::class);
    $memoryService->shouldReceive('save')
        ->withArgs(fn ($teamId, $agentId, $content, $category) => $category === 'fact')
        ->andReturn(new \App\Models\AgentMemory);

    $tool = (new SaveMemoryTool($memoryService))->withContext(1, 1, 1);
    $tool->execute(['content' => 'something', 'category' => 'invalid_cat']);
});

it('has correct slug and schema', function () {
    $memoryService = Mockery::mock(AgentMemoryService::class);
    $tool = new SaveMemoryTool($memoryService);

    expect($tool->slug())->toBe('save_memory')
        ->and($tool->inputSchema()['required'])->toContain('content');
});
