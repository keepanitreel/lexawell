<?php

use App\Models\Agent;
use App\Models\Tool;
use Database\Seeders\AgentToolSeeder;

beforeEach(function () {
    $this->seed(AgentToolSeeder::class);
});

test('agents are seeded with correct tools', function () {
    $documentAnalyst = Agent::where('name', 'Document Analyst')->first();
    $databaseExplorer = Agent::where('name', 'Database Explorer')->first();
    $researchAssistant = Agent::where('name', 'Research Assistant')->first();

    expect($documentAnalyst)->not->toBeNull()
        ->and($databaseExplorer)->not->toBeNull()
        ->and($researchAssistant)->not->toBeNull();

    $documentAnalystTools = $documentAnalyst->tools->pluck('slug')->sort()->values()->all();
    expect($documentAnalystTools)->toBe(['document_search', 'file_reader', 'save_memory', 'summarizer']);

    $databaseExplorerTools = $databaseExplorer->tools->pluck('slug')->sort()->values()->all();
    expect($databaseExplorerTools)->toBe(['save_memory', 'sql_query', 'summarizer']);

    $researchAssistantTools = $researchAssistant->tools->pluck('slug')->sort()->values()->all();
    expect($researchAssistantTools)->toBe(['document_search', 'file_reader', 'save_memory', 'sql_query', 'summarizer']);
});

test('agents can have data sources linked via pivot', function () {
    $agent = Agent::where('name', 'Document Analyst')->first();

    expect($agent->dataSources)->toBeEmpty();

    $team = $agent->team ?? \App\Models\Team::factory()->create();
    $dataSource = \App\Models\DataSource::factory()->create([
        'team_id' => $team->id,
        'status' => 'ready',
    ]);

    $agent->dataSources()->attach($dataSource->id, ['priority' => 1]);
    $agent->refresh();

    expect($agent->dataSources)->toHaveCount(1)
        ->and($agent->dataSources->first()->pivot->priority)->toBe(1);
});

test('agents have required attributes', function () {
    $agents = Agent::all();

    expect($agents)->toHaveCount(3);

    foreach ($agents as $agent) {
        expect($agent->name)->not->toBeEmpty()
            ->and($agent->description)->not->toBeEmpty()
            ->and($agent->system_prompt)->not->toBeEmpty()
            ->and($agent->icon)->not->toBeEmpty()
            ->and($agent->is_active)->toBeTrue();
    }
});

test('tools have correct schemas and handler classes', function () {
    $tools = Tool::all();

    expect($tools)->toHaveCount(5);

    foreach ($tools as $tool) {
        expect($tool->slug)->not->toBeEmpty()
            ->and($tool->name)->not->toBeEmpty()
            ->and($tool->handler_class)->not->toBeEmpty()
            ->and($tool->input_schema)->toBeArray()
            ->and($tool->output_schema)->toBeArray()
            ->and(class_exists($tool->handler_class))->toBeTrue();
    }
});
