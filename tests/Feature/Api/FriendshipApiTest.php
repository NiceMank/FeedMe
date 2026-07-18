<?php

namespace Tests\Feature\Api;

use App\Models\Friendship;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class FriendshipApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_full_friend_request_accept_flow(): void
    {
        [$me, $other] = User::factory()->count(2)->create();

        Sanctum::actingAs($me);

        $response = $this->postJson("/api/users/{$other->id}/friend-request");
        $response->assertCreated()->assertJsonPath('status', 'pending');

        $this->assertDatabaseHas('notifications', [
            'user_id' => $other->id,
            'type' => 'friend_request',
        ]);

        Sanctum::actingAs($other);

        $friendshipId = $response->json('friendship_id');

        $this->postJson("/api/friendships/{$friendshipId}/accept")
            ->assertOk()
            ->assertJsonPath('status', 'accepted');

        $this->assertDatabaseHas('friendships', [
            'id' => $friendshipId,
            'status' => 'accepted',
        ]);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $me->id,
            'type' => 'friend_accept',
        ]);

        // Les deux sont désormais listés comme amis.
        $list = $this->getJson('/api/friendships');
        $list->assertOk();
        $this->assertCount(1, $list->json('friends'));
        $this->assertSame($me->username, $list->json('friends.0.username'));
    }

    public function test_decline_a_received_request(): void
    {
        [$me, $other] = User::factory()->count(2)->create();

        $friendship = Friendship::create([
            'requester_id' => $other->id,
            'addressee_id' => $me->id,
            'status' => 'pending',
        ]);

        Sanctum::actingAs($me);

        $this->postJson("/api/friendships/{$friendship->id}/decline")
            ->assertOk()
            ->assertJsonPath('status', 'declined');
    }

    public function test_requester_cannot_accept_their_own_request(): void
    {
        [$me, $other] = User::factory()->count(2)->create();

        $friendship = Friendship::create([
            'requester_id' => $me->id,
            'addressee_id' => $other->id,
            'status' => 'pending',
        ]);

        Sanctum::actingAs($me);

        $this->postJson("/api/friendships/{$friendship->id}/accept")->assertForbidden();
    }

    public function test_duplicate_pending_request_is_conflict(): void
    {
        [$me, $other] = User::factory()->count(2)->create();

        Friendship::create([
            'requester_id' => $me->id,
            'addressee_id' => $other->id,
            'status' => 'pending',
        ]);

        Sanctum::actingAs($me);

        $this->postJson("/api/users/{$other->id}/friend-request")->assertStatus(409);
    }

    public function test_cannot_send_friend_request_to_self(): void
    {
        $me = User::factory()->create();
        Sanctum::actingAs($me);

        $this->postJson("/api/users/{$me->id}/friend-request")->assertStatus(422);
    }

    public function test_unfriend_removes_friendship(): void
    {
        [$me, $other] = User::factory()->count(2)->create();

        $friendship = Friendship::create([
            'requester_id' => $me->id,
            'addressee_id' => $other->id,
            'status' => 'accepted',
        ]);

        Sanctum::actingAs($other);

        $this->deleteJson("/api/friendships/{$friendship->id}")->assertNoContent();

        $this->assertDatabaseMissing('friendships', ['id' => $friendship->id]);
    }
}
