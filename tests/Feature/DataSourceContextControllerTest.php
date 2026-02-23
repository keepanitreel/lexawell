<?php

use App\Models\ApiCredential;

beforeEach(function () {
    $this->withoutVite();
});

test('unauthenticated user cannot access generate context endpoint', function () {
    $response = $this->postJson(route('data-sources.generate-context'), [
        'type' => 'database',
        'configuration' => ['driver' => 'pgsql'],
        'messages' => [['role' => 'user', 'content' => 'Help me']],
    ]);

    $response->assertUnauthorized();
});

test('validation rejects missing required fields', function () {
    [$user, $team] = createUserWithTeam();

    $response = $this->actingAs($user)
        ->withSession(['current_team_id' => $team->id])
        ->postJson(route('data-sources.generate-context'), []);

    $response->assertUnprocessable();
    $response->assertJsonValidationErrors(['type', 'messages']);
});

test('validation rejects invalid type', function () {
    [$user, $team] = createUserWithTeam();

    $response = $this->actingAs($user)
        ->withSession(['current_team_id' => $team->id])
        ->postJson(route('data-sources.generate-context'), [
            'type' => 'invalid',
            'configuration' => [],
            'messages' => [['role' => 'user', 'content' => 'Help']],
        ]);

    $response->assertUnprocessable();
    $response->assertJsonValidationErrors(['type']);
});

test('validation rejects empty messages array', function () {
    [$user, $team] = createUserWithTeam();

    $response = $this->actingAs($user)
        ->withSession(['current_team_id' => $team->id])
        ->postJson(route('data-sources.generate-context'), [
            'type' => 'database',
            'configuration' => ['driver' => 'pgsql'],
            'messages' => [],
        ]);

    $response->assertUnprocessable();
    $response->assertJsonValidationErrors(['messages']);
});

test('returns 422 when no default api credential exists', function () {
    [$user, $team] = createUserWithTeam();

    $response = $this->actingAs($user)
        ->withSession(['current_team_id' => $team->id])
        ->postJson(route('data-sources.generate-context'), [
            'type' => 'database',
            'configuration' => ['driver' => 'pgsql', 'host' => 'localhost', 'port' => 5432, 'database' => 'test', 'username' => 'user', 'password' => 'pass'],
            'messages' => [['role' => 'user', 'content' => 'Help me describe my data']],
        ]);

    $response->assertStatus(422);
});

test('returns streaming response with valid request', function () {
    [$user, $team] = createUserWithTeam();

    ApiCredential::factory()->default()->create([
        'team_id' => $team->id,
        'provider' => 'openai',
    ]);

    $response = $this->actingAs($user)
        ->withSession(['current_team_id' => $team->id])
        ->post(route('data-sources.generate-context'), [
            'type' => 'database',
            'configuration' => ['driver' => 'pgsql', 'host' => 'localhost', 'port' => 5432, 'database' => 'test', 'username' => 'user', 'password' => 'pass'],
            'messages' => [['role' => 'user', 'content' => 'Help me describe my data']],
        ]);

    // The response streams SSE events; the LLM call will fail with a fake key
    // but the controller catches errors and sends an SSE error event gracefully
    $response->assertOk();
    expect($response->headers->get('Content-Type'))->toContain('text/event-stream');
});
