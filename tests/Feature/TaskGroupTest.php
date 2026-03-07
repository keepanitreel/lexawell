<?php

use App\Models\Agent;
use App\Models\TaskGroup;

beforeEach(function () {
    $this->withoutVite();
});

test('user can view task groups index', function () {
    [$user, $team] = createUserWithTeam();

    TaskGroup::factory()->count(2)->create([
        'user_id' => $user->id,
        'team_id' => $team->id,
        'is_shared' => false,
    ]);

    $response = $this->actingAs($user)
        ->withSession(['current_team_id' => $team->id])
        ->get(route('task-groups.index'));

    $response->assertSuccessful();
    $response->assertInertia(fn ($page) => $page
        ->component('TaskGroups/Index')
        ->has('taskGroups', 2)
        ->has('agents')
    );
});

test('user can view create task group page', function () {
    [$user, $team] = createUserWithTeam();

    Agent::factory()->create(['team_id' => $team->id, 'is_active' => true]);

    $response = $this->actingAs($user)
        ->withSession(['current_team_id' => $team->id])
        ->get(route('task-groups.create'));

    $response->assertSuccessful();
    $response->assertInertia(fn ($page) => $page
        ->component('TaskGroups/Create')
        ->has('agents')
    );
});

test('user can create a personal task group', function () {
    [$user, $team] = createUserWithTeam();

    $agent = Agent::factory()->create(['team_id' => $team->id, 'is_active' => true]);

    $response = $this->actingAs($user)
        ->withSession(['current_team_id' => $team->id])
        ->post(route('task-groups.store'), [
            'name' => 'My Task Group',
            'description' => 'A test task group',
            'orchestrator_prompt' => 'You are an orchestrator.',
            'icon' => 'Layers',
            'is_shared' => false,
            'agents' => [
                ['agent_id' => $agent->id, 'role_description' => 'Analyst'],
            ],
        ]);

    $response->assertRedirect();

    $taskGroup = TaskGroup::withoutGlobalScopes()->where('name', 'My Task Group')->first();
    expect($taskGroup)->not->toBeNull()
        ->and($taskGroup->user_id)->toBe($user->id)
        ->and($taskGroup->is_shared)->toBeFalse()
        ->and($taskGroup->agents)->toHaveCount(1);
});

test('user can view task group show page', function () {
    [$user, $team] = createUserWithTeam();

    $taskGroup = TaskGroup::factory()->create([
        'user_id' => $user->id,
        'team_id' => $team->id,
        'is_shared' => false,
    ]);

    $response = $this->actingAs($user)
        ->withSession(['current_team_id' => $team->id])
        ->get(route('task-groups.show', $taskGroup));

    $response->assertSuccessful();
    $response->assertInertia(fn ($page) => $page
        ->component('TaskGroups/Show')
        ->has('taskGroup')
    );
});

test('user can view task group edit page', function () {
    [$user, $team] = createUserWithTeam();

    $taskGroup = TaskGroup::factory()->create([
        'user_id' => $user->id,
        'team_id' => $team->id,
        'is_shared' => false,
    ]);

    $response = $this->actingAs($user)
        ->withSession(['current_team_id' => $team->id])
        ->get(route('task-groups.edit', $taskGroup));

    $response->assertSuccessful();
    $response->assertInertia(fn ($page) => $page
        ->component('TaskGroups/Edit')
        ->has('taskGroup')
        ->has('agents')
    );
});

test('user can update a task group', function () {
    [$user, $team] = createUserWithTeam();

    $taskGroup = TaskGroup::factory()->create([
        'user_id' => $user->id,
        'team_id' => $team->id,
        'is_shared' => false,
    ]);

    $agent = Agent::factory()->create(['team_id' => $team->id, 'is_active' => true]);

    $response = $this->actingAs($user)
        ->withSession(['current_team_id' => $team->id])
        ->put(route('task-groups.update', $taskGroup), [
            'name' => 'Updated Name',
            'description' => 'Updated description',
            'orchestrator_prompt' => 'Updated prompt.',
            'icon' => 'Brain',
            'is_shared' => false,
            'agents' => [
                ['agent_id' => $agent->id, 'role_description' => 'Updated role'],
            ],
        ]);

    $response->assertRedirect();

    $taskGroup->refresh();
    expect($taskGroup->name)->toBe('Updated Name')
        ->and($taskGroup->icon)->toBe('Brain');
});

test('user can delete a task group', function () {
    [$user, $team] = createUserWithTeam();

    $taskGroup = TaskGroup::factory()->create([
        'user_id' => $user->id,
        'team_id' => $team->id,
        'is_shared' => false,
    ]);

    $response = $this->actingAs($user)
        ->withSession(['current_team_id' => $team->id])
        ->delete(route('task-groups.destroy', $taskGroup));

    $response->assertRedirect(route('task-groups.index'));
    expect(TaskGroup::withoutGlobalScopes()->find($taskGroup->id))->toBeNull();
});

test('user cannot view another users personal task group', function () {
    [$user, $team] = createUserWithTeam();
    $otherUser = \App\Models\User::factory()->create();

    $taskGroup = TaskGroup::factory()->create([
        'user_id' => $otherUser->id,
        'team_id' => null,
        'is_shared' => false,
    ]);

    $response = $this->actingAs($user)
        ->withSession(['current_team_id' => $team->id])
        ->get(route('task-groups.show', $taskGroup));

    // Global team scope filters out task groups from other teams, returning 404
    $response->assertNotFound();
});

test('unauthenticated user cannot access task groups', function () {
    $response = $this->get(route('task-groups.index'));
    $response->assertRedirect(route('login'));
});
