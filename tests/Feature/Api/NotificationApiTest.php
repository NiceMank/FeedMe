<?php

namespace Tests\Feature\Api;

use App\Models\Notification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class NotificationApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_unread_count_and_mark_as_read_flows(): void
    {
        $me = User::factory()->create();
        $other = User::factory()->create();

        Notification::create([
            'user_id' => $me->id,
            'type' => 'post_like',
            'title' => 'Nouveau like',
            'message' => "@{$other->username} a aimé votre publication.",
            'related_user_id' => $other->id,
        ]);
        Notification::create([
            'user_id' => $me->id,
            'type' => 'friend_request',
            'title' => "Demande d'ami",
            'message' => "@{$other->username} souhaite devenir votre ami.",
            'related_user_id' => $other->id,
        ]);

        Sanctum::actingAs($me);

        $this->getJson('/api/notifications/unread-count')
            ->assertOk()
            ->assertJsonPath('unread_count', 2);

        $this->getJson('/api/notifications')->assertOk()->assertJsonCount(2, 'data');

        $first = Notification::where('user_id', $me->id)->first();

        $this->postJson("/api/notifications/{$first->id}/read")
            ->assertOk()
            ->assertJsonPath('data.is_read', true);

        $this->getJson('/api/notifications/unread-count')->assertJsonPath('unread_count', 1);

        $this->postJson('/api/notifications/read-all')->assertNoContent();

        $this->getJson('/api/notifications/unread-count')->assertJsonPath('unread_count', 0);
    }

    public function test_cannot_read_or_delete_someone_elses_notification(): void
    {
        [$me, $other] = User::factory()->count(2)->create();

        $notification = Notification::create([
            'user_id' => $other->id,
            'type' => 'post_like',
            'title' => 'Nouveau like',
            'message' => 'test',
        ]);

        Sanctum::actingAs($me);

        $this->postJson("/api/notifications/{$notification->id}/read")->assertForbidden();
        $this->deleteJson("/api/notifications/{$notification->id}")->assertForbidden();
    }

    public function test_notifications_of_other_users_are_not_listed(): void
    {
        [$me, $other] = User::factory()->count(2)->create();

        Notification::create([
            'user_id' => $other->id,
            'type' => 'post_like',
            'title' => 'Titre',
            'message' => 'Message',
        ]);

        Sanctum::actingAs($me);

        $this->getJson('/api/notifications')->assertOk()->assertJsonCount(0, 'data');
    }
}
