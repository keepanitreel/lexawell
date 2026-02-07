<?php

use App\Services\Tools\DocumentSearchTool;
use App\Services\Tools\FileReaderTool;
use App\Services\Tools\SummarizerTool;
use App\Services\Tools\ToolRegistry;

beforeEach(function () {
    $this->registry = new ToolRegistry;
});

it('registers and retrieves tools', function () {
    $tool = new DocumentSearchTool;
    $this->registry->register($tool);

    $retrieved = $this->registry->get('document_search');

    expect($retrieved)->toBe($tool)
        ->and($retrieved->slug())->toBe('document_search')
        ->and($retrieved->name())->toBe('Document Search');
});

it('returns all registered tools', function () {
    $this->registry->register(new DocumentSearchTool);
    $this->registry->register(new FileReaderTool);
    $this->registry->register(new SummarizerTool);

    $all = $this->registry->all();

    expect($all)->toHaveCount(3);

    $slugs = $all->map(fn ($t) => $t->slug())->all();

    expect($slugs)->toContain('document_search', 'file_reader', 'summarizer');
});

it('throws exception for unknown tool', function () {
    $this->registry->get('nonexistent');
})->throws(InvalidArgumentException::class, 'Tool not found: nonexistent');
