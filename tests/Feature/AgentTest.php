<?php

use App\Models\Agent;
use App\Models\Tool;
use Database\Seeders\AgentToolSeeder;

beforeEach(function () {
    $this->seed(AgentToolSeeder::class);
});

test('agents are seeded with correct tools', function () {
    $documentAnalyst = Agent::where('slug', 'document-analyst')->first();
    $databaseExplorer = Agent::where('slug', 'database-explorer')->first();
    $researchAssistant = Agent::where('slug', 'research-assistant')->first();

    expect($documentAnalyst)->not->toBeNull()
        ->and($databaseExplorer)->not->toBeNull()
        ->and($researchAssistant)->not->toBeNull();

    $documentAnalystTools = $documentAnalyst->tools->pluck('slug')->sort()->values()->all();
    expect($documentAnalystTools)->toBe(['document_search', 'file_reader', 'summarizer']);

    $databaseExplorerTools = $databaseExplorer->tools->pluck('slug')->sort()->values()->all();
    expect($databaseExplorerTools)->toBe(['sql_query', 'summarizer']);

    $researchAssistantTools = $researchAssistant->tools->pluck('slug')->sort()->values()->all();
    expect($researchAssistantTools)->toBe(['document_search', 'file_reader', 'sql_query', 'summarizer']);
});

test('agent has correct supported data source types', function () {
    $documentAnalyst = Agent::where('slug', 'document-analyst')->first();
    $databaseExplorer = Agent::where('slug', 'database-explorer')->first();

    expect($documentAnalyst->supported_data_source_types)->toBe(['file_upload', 'google_drive', 's3'])
        ->and($databaseExplorer->supported_data_source_types)->toBe(['database']);
});

test('agents have required attributes', function () {
    $agents = Agent::all();

    expect($agents)->toHaveCount(3);

    foreach ($agents as $agent) {
        expect($agent->slug)->not->toBeEmpty()
            ->and($agent->name)->not->toBeEmpty()
            ->and($agent->description)->not->toBeEmpty()
            ->and($agent->system_prompt)->not->toBeEmpty()
            ->and($agent->icon)->not->toBeEmpty()
            ->and($agent->is_active)->toBeTrue();
    }
});

test('tools have correct schemas and handler classes', function () {
    $tools = Tool::all();

    expect($tools)->toHaveCount(4);

    foreach ($tools as $tool) {
        expect($tool->slug)->not->toBeEmpty()
            ->and($tool->name)->not->toBeEmpty()
            ->and($tool->handler_class)->not->toBeEmpty()
            ->and($tool->input_schema)->toBeArray()
            ->and($tool->output_schema)->toBeArray()
            ->and(class_exists($tool->handler_class))->toBeTrue();
    }
});
