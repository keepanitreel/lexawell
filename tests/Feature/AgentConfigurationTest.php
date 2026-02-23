<?php

use App\Models\Agent;
use App\Models\Team;
use App\Models\Tool;

beforeEach(function () {
    $this->withoutVite();
});

test('user can view agents index', function () {
    [$user, $team] = createUserWithTeam();

    Agent::factory()->count(3)->create(['team_id' => $team->id]);

    $response = $this->actingAs($user)
        ->withSession(['current_team_id' => $team->id])
        ->get(route('agents.index'));

    $response->assertSuccessful();
    $response->assertInertia(fn ($page) => $page
        ->component('Agents/Index')
        ->has('agents', 3)
    );
});

test('user can view create page', function () {
    [$user, $team] = createUserWithTeam();

    $response = $this->actingAs($user)
        ->withSession(['current_team_id' => $team->id])
        ->get(route('agents.create'));

    $response->assertSuccessful();
    $response->assertInertia(fn ($page) => $page
        ->component('Agents/Create')
        ->has('availableTools')
        ->has('availableDataSources')
    );
});

test('user can create an agent with structured prompt fields', function () {
    [$user, $team] = createUserWithTeam();

    $response = $this->actingAs($user)
        ->withSession(['current_team_id' => $team->id])
        ->post(route('agents.store'), [
            'name' => 'Document Analyst',
            'description' => 'Analyzes uploaded documents.',
            'icon' => 'FileSearch',
            'is_active' => true,
            'prompt_persona' => 'a helpful document analyst',
            'prompt_instructions' => 'Search through documents to find answers.',
            'prompt_constraints' => 'Never fabricate information.',
            'prompt_output_format' => 'Respond in markdown.',
        ]);

    $response->assertRedirect();

    $agent = Agent::first();

    expect($agent)->not->toBeNull()
        ->and($agent->name)->toBe('Document Analyst')
        ->and($agent->team_id)->toBe($team->id)
        ->and($agent->prompt_persona)->toBe('a helpful document analyst')
        ->and($agent->prompt_instructions)->toBe('Search through documents to find answers.');
});

test('user can create an agent with raw system prompt', function () {
    [$user, $team] = createUserWithTeam();

    $response = $this->actingAs($user)
        ->withSession(['current_team_id' => $team->id])
        ->post(route('agents.store'), [
            'name' => 'Custom Agent',
            'description' => 'A custom agent.',
            'icon' => 'Bot',
            'system_prompt' => 'You are a database expert. Only answer SQL-related questions.',
        ]);

    $response->assertRedirect();

    $agent = Agent::first();

    expect($agent)->not->toBeNull()
        ->and($agent->system_prompt)->toBe('You are a database expert. Only answer SQL-related questions.')
        ->and($agent->prompt_persona)->toBeNull();
});

test('user can view edit page', function () {
    [$user, $team] = createUserWithTeam();

    $agent = Agent::factory()->create(['team_id' => $team->id]);

    $response = $this->actingAs($user)
        ->withSession(['current_team_id' => $team->id])
        ->get(route('agents.edit', $agent));

    $response->assertSuccessful();
    $response->assertInertia(fn ($page) => $page
        ->component('Agents/Edit')
        ->has('agent')
        ->has('availableTools')
        ->has('availableDataSources')
    );
});

test('user can update an agent', function () {
    [$user, $team] = createUserWithTeam();

    $agent = Agent::factory()->create([
        'team_id' => $team->id,
        'name' => 'Old Name',
    ]);

    $response = $this->actingAs($user)
        ->withSession(['current_team_id' => $team->id])
        ->put(route('agents.update', $agent), [
            'name' => 'New Name',
            'description' => 'Updated description.',
            'icon' => 'Brain',
            'is_active' => false,
            'prompt_persona' => 'a database expert',
        ]);

    $response->assertRedirect(route('agents.edit', $agent));

    $agent->refresh();

    expect($agent->name)->toBe('New Name')
        ->and($agent->icon)->toBe('Brain')
        ->and($agent->is_active)->toBeFalse();
});

test('user can delete an agent', function () {
    [$user, $team] = createUserWithTeam();

    $agent = Agent::factory()->create(['team_id' => $team->id]);

    $response = $this->actingAs($user)
        ->withSession(['current_team_id' => $team->id])
        ->delete(route('agents.destroy', $agent));

    $response->assertRedirect(route('agents.index'));

    expect(Agent::count())->toBe(0);
});

test('user cannot access another teams agents', function () {
    [$user, $team] = createUserWithTeam();

    $otherTeam = Team::factory()->create();
    Agent::factory()->create(['team_id' => $otherTeam->id]);

    $response = $this->actingAs($user)
        ->withSession(['current_team_id' => $team->id])
        ->get(route('agents.index'));

    $response->assertSuccessful();
    $response->assertInertia(fn ($page) => $page
        ->component('Agents/Index')
        ->has('agents', 0)
    );
});

test('member role cannot update agents', function () {
    [$user, $team] = createUserWithTeam('member');

    $agent = Agent::factory()->create(['team_id' => $team->id]);

    $response = $this->actingAs($user)
        ->withSession(['current_team_id' => $team->id])
        ->put(route('agents.update', $agent), [
            'name' => 'Hacked',
            'description' => 'Hacked.',
            'icon' => 'Bot',
        ]);

    $response->assertForbidden();
});

test('member role cannot delete agents', function () {
    [$user, $team] = createUserWithTeam('member');

    $agent = Agent::factory()->create(['team_id' => $team->id]);

    $response = $this->actingAs($user)
        ->withSession(['current_team_id' => $team->id])
        ->delete(route('agents.destroy', $agent));

    $response->assertForbidden();
});

test('validation rejects missing required fields', function () {
    [$user, $team] = createUserWithTeam();

    $response = $this->actingAs($user)
        ->withSession(['current_team_id' => $team->id])
        ->post(route('agents.store'), []);

    $response->assertSessionHasErrors(['name', 'description', 'icon']);
});

test('tools are synced with configuration on create', function () {
    [$user, $team] = createUserWithTeam();

    $tool = Tool::factory()->create();

    $response = $this->actingAs($user)
        ->withSession(['current_team_id' => $team->id])
        ->post(route('agents.store'), [
            'name' => 'Tool Agent',
            'description' => 'An agent with tools.',
            'icon' => 'Bot',
            'tools' => [
                ['tool_id' => $tool->id, 'configuration' => ['max_results' => '10']],
            ],
        ]);

    $response->assertRedirect();

    $agent = Agent::first();

    expect($agent->tools)->toHaveCount(1);
    expect($agent->tools->first()->pivot->configuration)->toBe(['max_results' => '10']);
});

test('tools are synced on update', function () {
    [$user, $team] = createUserWithTeam();

    $agent = Agent::factory()->create(['team_id' => $team->id]);
    $tool1 = Tool::factory()->create();
    $tool2 = Tool::factory()->create();

    $agent->tools()->attach($tool1->id);

    $response = $this->actingAs($user)
        ->withSession(['current_team_id' => $team->id])
        ->put(route('agents.update', $agent), [
            'name' => $agent->name,
            'description' => $agent->description,
            'icon' => $agent->icon,
            'tools' => [
                ['tool_id' => $tool2->id, 'configuration' => null],
            ],
        ]);

    $response->assertRedirect();

    $agent->refresh();

    expect($agent->tools)->toHaveCount(1);
    expect($agent->tools->first()->id)->toBe($tool2->id);
});

test('data sources are synced with priority on create', function () {
    [$user, $team] = createUserWithTeam();

    $dataSource = \App\Models\DataSource::factory()->create([
        'team_id' => $team->id,
        'status' => 'ready',
    ]);

    $response = $this->actingAs($user)
        ->withSession(['current_team_id' => $team->id])
        ->post(route('agents.store'), [
            'name' => 'DS Agent',
            'description' => 'An agent with data sources.',
            'icon' => 'Bot',
            'data_sources' => [
                ['data_source_id' => $dataSource->id, 'priority' => 5],
            ],
        ]);

    $response->assertRedirect();

    $agent = Agent::first();

    expect($agent->dataSources)->toHaveCount(1)
        ->and($agent->dataSources->first()->id)->toBe($dataSource->id)
        ->and($agent->dataSources->first()->pivot->priority)->toBe(5);
});

test('data sources are synced on update', function () {
    [$user, $team] = createUserWithTeam();

    $agent = Agent::factory()->create(['team_id' => $team->id]);
    $ds1 = \App\Models\DataSource::factory()->create(['team_id' => $team->id, 'status' => 'ready']);
    $ds2 = \App\Models\DataSource::factory()->create(['team_id' => $team->id, 'status' => 'ready']);

    $agent->dataSources()->attach($ds1->id, ['priority' => 0]);

    $response = $this->actingAs($user)
        ->withSession(['current_team_id' => $team->id])
        ->put(route('agents.update', $agent), [
            'name' => $agent->name,
            'description' => $agent->description,
            'icon' => $agent->icon,
            'data_sources' => [
                ['data_source_id' => $ds2->id, 'priority' => 10],
            ],
        ]);

    $response->assertRedirect();

    $agent->refresh();

    expect($agent->dataSources)->toHaveCount(1)
        ->and($agent->dataSources->first()->id)->toBe($ds2->id)
        ->and($agent->dataSources->first()->pivot->priority)->toBe(10);
});

test('assembleSystemPrompt returns raw prompt when set', function () {
    $agent = Agent::factory()->create([
        'system_prompt' => 'You are a raw prompt agent.',
        'prompt_persona' => 'should be ignored',
    ]);

    expect($agent->assembleSystemPrompt())->toBe('You are a raw prompt agent.');
});

test('assembleSystemPrompt builds from structured fields', function () {
    $agent = Agent::factory()->create([
        'system_prompt' => null,
        'prompt_persona' => 'a helpful analyst',
        'prompt_instructions' => 'Answer questions clearly.',
        'prompt_constraints' => 'Do not fabricate.',
        'prompt_output_format' => 'Use markdown.',
    ]);

    $result = $agent->assembleSystemPrompt();

    expect($result)->toContain('You are a helpful analyst.')
        ->and($result)->toContain('## Instructions')
        ->and($result)->toContain('Answer questions clearly.')
        ->and($result)->toContain('## Constraints')
        ->and($result)->toContain('Do not fabricate.')
        ->and($result)->toContain('## Output Format')
        ->and($result)->toContain('Use markdown.');
});

test('assembleSystemPrompt omits empty sections', function () {
    $agent = Agent::factory()->create([
        'system_prompt' => null,
        'prompt_persona' => 'a helpful analyst',
        'prompt_instructions' => null,
        'prompt_constraints' => null,
        'prompt_output_format' => null,
    ]);

    $result = $agent->assembleSystemPrompt();

    expect($result)->toBe('You are a helpful analyst.')
        ->and($result)->not->toContain('## Instructions')
        ->and($result)->not->toContain('## Constraints');
});
