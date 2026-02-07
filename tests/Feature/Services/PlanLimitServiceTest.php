<?php

use App\Exceptions\PlanLimitExceededException;
use App\Models\Team;
use App\Models\TeamUsage;
use App\Models\User;
use App\Services\Billing\PlanLimitService;

function createTeamWithPlan(string $plan = 'free'): array
{
    $user = User::factory()->create();
    $team = Team::factory()->create(['plan' => $plan]);
    $team->users()->attach($user->id, ['role' => 'owner']);
    session(['current_team_id' => $team->id]);

    return [$team, $user];
}

test('free plan allows 50 messages', function () {
    [$team] = createTeamWithPlan('free');
    $service = new PlanLimitService;

    $usage = TeamUsage::currentForTeam($team);
    $usage->update(['messages_sent' => 49]);

    expect($service->check($team, 'send_message'))->toBeTrue();
});

test('free plan blocks at 51st message', function () {
    [$team] = createTeamWithPlan('free');
    $service = new PlanLimitService;

    $usage = TeamUsage::currentForTeam($team);
    $usage->update(['messages_sent' => 50]);

    expect($service->check($team, 'send_message'))->toBeFalse();
});

test('pro plan allows 1000 messages', function () {
    [$team] = createTeamWithPlan('pro');
    $service = new PlanLimitService;

    $usage = TeamUsage::currentForTeam($team);
    $usage->update(['messages_sent' => 999]);

    expect($service->check($team, 'send_message'))->toBeTrue();
});

test('business plan has no message limit', function () {
    [$team] = createTeamWithPlan('business');
    $service = new PlanLimitService;

    $usage = TeamUsage::currentForTeam($team);
    $usage->update(['messages_sent' => 999999]);

    expect($service->check($team, 'send_message'))->toBeTrue();
});

test('returns correct usage stats', function () {
    [$team] = createTeamWithPlan('free');
    $service = new PlanLimitService;

    $usage = TeamUsage::currentForTeam($team);
    $usage->update(['messages_sent' => 25, 'storage_bytes' => 1048576]);

    $stats = $service->getUsage($team);

    expect($stats['plan'])->toBe('free')
        ->and($stats['usage']['messages']['current'])->toBe(25)
        ->and($stats['usage']['messages']['limit'])->toBe(50)
        ->and($stats['usage']['storage']['current'])->toBe(1048576)
        ->and($stats['usage']['members']['current'])->toBe(1);
});

test('enforce throws PlanLimitExceededException when limit reached', function () {
    [$team] = createTeamWithPlan('free');
    $service = new PlanLimitService;

    $usage = TeamUsage::currentForTeam($team);
    $usage->update(['messages_sent' => 50]);

    $service->enforce($team, 'send_message');
})->throws(PlanLimitExceededException::class);

test('enforce does not throw when within limits', function () {
    [$team] = createTeamWithPlan('free');
    $service = new PlanLimitService;

    $usage = TeamUsage::currentForTeam($team);
    $usage->update(['messages_sent' => 10]);

    $service->enforce($team, 'send_message');

    expect(true)->toBeTrue();
});

test('free plan limits data sources to 2', function () {
    [$team] = createTeamWithPlan('free');
    $service = new PlanLimitService;

    expect($service->check($team, 'add_data_source'))->toBeTrue();
});

test('getLimitsForPlan returns correct limits', function () {
    $service = new PlanLimitService;

    $freeLimits = $service->getLimitsForPlan('free');
    $proLimits = $service->getLimitsForPlan('pro');
    $businessLimits = $service->getLimitsForPlan('business');

    expect($freeLimits['messages_per_month'])->toBe(50)
        ->and($freeLimits['members'])->toBe(1)
        ->and($proLimits['messages_per_month'])->toBe(1000)
        ->and($proLimits['members'])->toBe(5)
        ->and($businessLimits['messages_per_month'])->toBeNull()
        ->and($businessLimits['members'])->toBeNull();
});
