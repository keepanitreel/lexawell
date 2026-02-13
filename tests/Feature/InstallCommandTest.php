<?php

use App\Models\Agent;
use App\Models\Team;
use App\Models\Tool;
use App\Models\User;

test('install command creates user, team, and seeds agents', function () {
    $this->artisan('app:install')
        ->expectsQuestion('Your name', 'Jeff Cobb')
        ->expectsQuestion('Email address', 'jeff@example.com')
        ->expectsQuestion('Password', 'password123')
        ->expectsQuestion('Team name', 'Jeff\'s Team')
        ->assertSuccessful();

    expect(User::count())->toBe(1);
    expect(Team::count())->toBe(1);

    $user = User::first();
    expect($user->name)->toBe('Jeff Cobb')
        ->and($user->email)->toBe('jeff@example.com')
        ->and($user->email_verified_at)->not->toBeNull();

    $team = Team::first();
    expect($team->name)->toBe('Jeff\'s Team')
        ->and($team->personal_team)->toBeTrue()
        ->and($team->plan)->toBe('pro');

    expect($team->users)->toHaveCount(1);
    expect($team->users->first()->pivot->role)->toBe('owner');

    expect(Tool::count())->toBeGreaterThan(0);

    // Agents should be scoped to the team
    $agents = Agent::withoutGlobalScopes()->where('team_id', $team->id)->get();
    expect($agents->count())->toBeGreaterThan(0);
});

test('install command fails if users already exist', function () {
    User::factory()->create();

    $this->artisan('app:install')
        ->assertFailed();
});
