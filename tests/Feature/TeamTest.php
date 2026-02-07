<?php

use App\Models\Team;
use App\Models\User;

test('user gets personal team on registration', function () {
    $response = $this->post(route('register.store'), [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $user = User::where('email', 'test@example.com')->first();

    expect($user)->not->toBeNull();
    expect($user->teams)->toHaveCount(1);

    $team = $user->teams->first();

    expect($team->name)->toBe("Test User's Team");
    expect($team->personal_team)->toBeTrue();
    expect($team->pivot->role)->toBe('owner');
});

test('user can create a team', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create();
    $team->users()->attach($user->id, ['role' => 'owner']);

    expect($team)->toBeInstanceOf(Team::class);
    expect($team->users)->toHaveCount(1);
    expect($team->owner()->id)->toBe($user->id);
});

test('team owner can update team', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create();
    $team->users()->attach($user->id, ['role' => 'owner']);

    expect($user->can('update', $team))->toBeTrue();
});

test('team admin can update team', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create();
    $team->users()->attach($user->id, ['role' => 'admin']);

    expect($user->can('update', $team))->toBeTrue();
});

test('team member cannot update team', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create();
    $team->users()->attach($user->id, ['role' => 'member']);

    expect($user->can('update', $team))->toBeFalse();
});

test('team owner can delete team', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create();
    $team->users()->attach($user->id, ['role' => 'owner']);

    expect($user->can('delete', $team))->toBeTrue();
});

test('team member cannot delete team', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create();
    $team->users()->attach($user->id, ['role' => 'member']);

    expect($user->can('delete', $team))->toBeFalse();
});

test('team admin cannot delete team', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create();
    $team->users()->attach($user->id, ['role' => 'admin']);

    expect($user->can('delete', $team))->toBeFalse();
});

test('user cannot access other teams data', function () {
    $user = User::factory()->create();
    $otherTeam = Team::factory()->create();

    expect($user->can('view', $otherTeam))->toBeFalse();
});

test('current team is resolved from session', function () {
    $user = User::factory()->create();
    $team1 = Team::factory()->create();
    $team2 = Team::factory()->create();
    $team1->users()->attach($user->id, ['role' => 'owner']);
    $team2->users()->attach($user->id, ['role' => 'member']);

    session(['current_team_id' => $team2->id]);

    $currentTeam = $user->currentTeam();

    expect($currentTeam)->not->toBeNull();
    expect($currentTeam->id)->toBe($team2->id);
});

test('current team falls back to first team', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create();
    $team->users()->attach($user->id, ['role' => 'owner']);

    $currentTeam = $user->currentTeam();

    expect($currentTeam)->not->toBeNull();
    expect($currentTeam->id)->toBe($team->id);
});

test('team data is shared via inertia', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create();
    $team->users()->attach($user->id, ['role' => 'owner']);

    $response = $this->actingAs($user)
        ->withSession(['current_team_id' => $team->id])
        ->get(route('dashboard'));

    $response->assertSuccessful();

    $page = $response->original->getData()['page'];

    expect($page['props']['auth']['currentTeam'])->not->toBeNull();
    expect($page['props']['auth']['currentTeam']['id'])->toBe($team->id);
    expect($page['props']['auth']['teams'])->toHaveCount(1);
    expect($page['props']['auth']['teams'][0]['role'])->toBe('owner');
});

test('team slug is auto-generated from name', function () {
    $team = Team::factory()->create(['name' => 'My Great Team']);

    expect($team->slug)->toBe('my-great-team');
});

test('team owner is correctly identified', function () {
    $owner = User::factory()->create();
    $member = User::factory()->create();
    $team = Team::factory()->create();
    $team->users()->attach($owner->id, ['role' => 'owner']);
    $team->users()->attach($member->id, ['role' => 'member']);

    expect($team->owner()->id)->toBe($owner->id);
});
