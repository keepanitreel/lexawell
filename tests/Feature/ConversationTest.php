<?php

use App\Models\Agent;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Team;
use App\Models\User;

beforeEach(function () {
    $this->withoutVite();
});

function createAuthUserWithTeam(string $role = 'owner'): array
{
    $user = User::factory()->create();
    $team = Team::factory()->create();
    $team->users()->attach($user->id, ['role' => $role]);
    session(['current_team_id' => $team->id]);

    return [$user, $team];
}

test('user can create a conversation', function () {
    [$user, $team] = createAuthUserWithTeam();

    $agent = Agent::factory()->create(['team_id' => $team->id]);

    $response = $this->actingAs($user)
        ->withSession(['current_team_id' => $team->id])
        ->post(route('conversations.store'), [
            'agent_id' => $agent->id,
        ]);

    $response->assertRedirect();

    $conversation = Conversation::first();

    expect($conversation)->not->toBeNull()
        ->and($conversation->user_id)->toBe($user->id)
        ->and($conversation->team_id)->toBe($team->id)
        ->and($conversation->agent_id)->toBe($agent->id);
});

test('user can view conversation with messages', function () {
    [$user, $team] = createAuthUserWithTeam();

    $agent = Agent::factory()->create();

    $conversation = Conversation::factory()->create([
        'team_id' => $team->id,
        'user_id' => $user->id,
        'agent_id' => $agent->id,
    ]);

    Message::factory()->count(3)->create([
        'conversation_id' => $conversation->id,
    ]);

    $response = $this->actingAs($user)
        ->withSession(['current_team_id' => $team->id])
        ->get(route('conversations.show', $conversation));

    $response->assertSuccessful();
    $response->assertInertia(fn ($page) => $page
        ->component('Conversations/Show')
        ->where('sidebarOpen', true)
        ->has('conversation')
        ->has('conversation.messages', 3)
    );
});

test('user can list conversations', function () {
    [$user, $team] = createAuthUserWithTeam();

    $agent = Agent::factory()->create();

    Conversation::factory()->count(3)->create([
        'team_id' => $team->id,
        'user_id' => $user->id,
        'agent_id' => $agent->id,
    ]);

    $response = $this->actingAs($user)
        ->withSession(['current_team_id' => $team->id])
        ->get(route('conversations.index'));

    $response->assertSuccessful();
    $response->assertInertia(fn ($page) => $page
        ->component('Conversations/Index')
        ->where('sidebarOpen', true)
        ->has('conversations', 3)
    );
});

test('user cannot access other teams conversations', function () {
    [$user, $team] = createAuthUserWithTeam();

    $otherTeam = Team::factory()->create();
    $otherUser = User::factory()->create();
    $otherTeam->users()->attach($otherUser->id, ['role' => 'owner']);

    $agent = Agent::factory()->create();

    $otherConversation = Conversation::factory()->create([
        'team_id' => $otherTeam->id,
        'user_id' => $otherUser->id,
        'agent_id' => $agent->id,
    ]);

    $response = $this->actingAs($user)
        ->withSession(['current_team_id' => $team->id])
        ->get(route('conversations.show', $otherConversation));

    $response->assertNotFound();
});

test('conversation requires valid agent', function () {
    [$user, $team] = createAuthUserWithTeam();

    $response = $this->actingAs($user)
        ->withSession(['current_team_id' => $team->id])
        ->post(route('conversations.store'), [
            'agent_id' => 99999,
        ]);

    $response->assertSessionHasErrors('agent_id');
});

test('user can delete own conversation', function () {
    [$user, $team] = createAuthUserWithTeam();

    $agent = Agent::factory()->create();

    $conversation = Conversation::factory()->create([
        'team_id' => $team->id,
        'user_id' => $user->id,
        'agent_id' => $agent->id,
    ]);

    $response = $this->actingAs($user)
        ->withSession(['current_team_id' => $team->id])
        ->delete(route('conversations.destroy', $conversation));

    $response->assertRedirect(route('conversations.index'));
    expect(Conversation::find($conversation->id))->toBeNull();
});

test('user cannot delete other teams conversation', function () {
    [$user, $team] = createAuthUserWithTeam();

    $otherTeam = Team::factory()->create();
    $otherUser = User::factory()->create();
    $otherTeam->users()->attach($otherUser->id, ['role' => 'owner']);

    $agent = Agent::factory()->create();

    $otherConversation = Conversation::factory()->create([
        'team_id' => $otherTeam->id,
        'user_id' => $otherUser->id,
        'agent_id' => $agent->id,
    ]);

    $response = $this->actingAs($user)
        ->withSession(['current_team_id' => $team->id])
        ->delete(route('conversations.destroy', $otherConversation));

    $response->assertNotFound();
    expect(Conversation::withoutGlobalScopes()->find($otherConversation->id))->not->toBeNull();
});
