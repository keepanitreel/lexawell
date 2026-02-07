<?php

use App\Models\ApiCredential;
use App\Models\Team;
use App\Models\User;

function createTeamUser(string $role = 'owner'): array
{
    $user = User::factory()->create();
    $team = Team::factory()->create();
    $team->users()->attach($user->id, ['role' => $role]);

    return [$user, $team];
}

test('user can view api credentials page', function () {
    [$user, $team] = createTeamUser();

    $response = $this->actingAs($user)
        ->withSession(['current_team_id' => $team->id])
        ->get(route('settings.api-credentials.index'));

    $response->assertSuccessful();
});

test('user can store an api credential', function () {
    [$user, $team] = createTeamUser();

    $response = $this->actingAs($user)
        ->withSession(['current_team_id' => $team->id])
        ->post(route('settings.api-credentials.store'), [
            'provider' => 'openai',
            'label' => 'My Key',
            'api_key' => 'sk-test-key-12345',
            'is_default' => false,
        ]);

    $response->assertRedirect();

    expect(ApiCredential::count())->toBe(1);

    $credential = ApiCredential::first();
    expect($credential->provider)->toBe('openai');
    expect($credential->label)->toBe('My Key');
    expect($credential->team_id)->toBe($team->id);
});

test('api key is stored encrypted', function () {
    [$user, $team] = createTeamUser();

    $this->actingAs($user)
        ->withSession(['current_team_id' => $team->id])
        ->post(route('settings.api-credentials.store'), [
            'provider' => 'openai',
            'label' => 'Encrypted Key',
            'api_key' => 'sk-secret-value',
            'is_default' => false,
        ]);

    $credential = ApiCredential::first();

    // The raw database value should not contain the original key
    $raw = \DB::table('api_credentials')->where('id', $credential->id)->value('api_key');
    expect($raw)->not->toBe('sk-secret-value');

    // But the model attribute should decrypt it
    expect($credential->api_key)->toBe('sk-secret-value');
});

test('api key is masked in response', function () {
    [$user, $team] = createTeamUser();

    ApiCredential::factory()->create([
        'team_id' => $team->id,
        'provider' => 'openai',
        'label' => 'Test Key',
        'api_key' => 'sk-1234567890abcdef',
    ]);

    $response = $this->actingAs($user)
        ->withSession(['current_team_id' => $team->id])
        ->get(route('settings.api-credentials.index'));

    $response->assertSuccessful();

    $page = $response->original->getData()['page'];
    $credentials = $page['props']['credentials'];

    expect($credentials)->toHaveCount(1);
    expect($credentials[0]['masked_key'])->not->toContain('sk-1234567890');
    expect($credentials[0]['masked_key'])->toEndWith('cdef');
});

test('user can set default credential per provider', function () {
    [$user, $team] = createTeamUser();

    $credential = ApiCredential::factory()->create([
        'team_id' => $team->id,
        'provider' => 'openai',
        'is_default' => false,
    ]);

    $response = $this->actingAs($user)
        ->withSession(['current_team_id' => $team->id])
        ->put(route('settings.api-credentials.update', $credential), [
            'is_default' => true,
        ]);

    $response->assertRedirect();

    expect($credential->fresh()->is_default)->toBeTrue();
});

test('setting default unsets previous default for same provider', function () {
    [$user, $team] = createTeamUser();

    $existing = ApiCredential::factory()->create([
        'team_id' => $team->id,
        'provider' => 'openai',
        'label' => 'Old Key',
        'is_default' => true,
    ]);

    $this->actingAs($user)
        ->withSession(['current_team_id' => $team->id])
        ->post(route('settings.api-credentials.store'), [
            'provider' => 'openai',
            'label' => 'New Key',
            'api_key' => 'sk-new-key',
            'is_default' => true,
        ]);

    expect($existing->fresh()->is_default)->toBeFalse();

    $newKey = ApiCredential::where('label', 'New Key')->first();
    expect($newKey->is_default)->toBeTrue();
});

test('user can delete a credential', function () {
    [$user, $team] = createTeamUser();

    $credential = ApiCredential::factory()->create([
        'team_id' => $team->id,
    ]);

    $response = $this->actingAs($user)
        ->withSession(['current_team_id' => $team->id])
        ->delete(route('settings.api-credentials.destroy', $credential));

    $response->assertRedirect();

    expect(ApiCredential::count())->toBe(0);
});

test('member cannot create credentials', function () {
    [$user, $team] = createTeamUser('member');

    $response = $this->actingAs($user)
        ->withSession(['current_team_id' => $team->id])
        ->post(route('settings.api-credentials.store'), [
            'provider' => 'openai',
            'label' => 'Denied Key',
            'api_key' => 'sk-should-fail',
        ]);

    $response->assertForbidden();
    expect(ApiCredential::count())->toBe(0);
});

test('user cannot access other teams credentials', function () {
    [$user, $team] = createTeamUser();

    $otherTeam = Team::factory()->create();
    $otherCredential = ApiCredential::factory()->create([
        'team_id' => $otherTeam->id,
    ]);

    // BelongsToTeam global scope makes other team's credentials invisible (404)
    $response = $this->actingAs($user)
        ->withSession(['current_team_id' => $team->id])
        ->delete(route('settings.api-credentials.destroy', $otherCredential));

    $response->assertNotFound();

    expect(ApiCredential::withoutGlobalScopes()->count())->toBe(1);
});

test('validation rejects invalid provider', function () {
    [$user, $team] = createTeamUser();

    $response = $this->actingAs($user)
        ->withSession(['current_team_id' => $team->id])
        ->post(route('settings.api-credentials.store'), [
            'provider' => 'invalid-provider',
            'label' => 'Test',
            'api_key' => 'sk-test',
        ]);

    $response->assertSessionHasErrors('provider');
    expect(ApiCredential::count())->toBe(0);
});
