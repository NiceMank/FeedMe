<?php

namespace Tests\Feature\Api;

use App\Models\Conversation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ConversationApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_direct_conversation_is_deduplicated(): void
    {
        [$me, $other] = User::factory()->count(2)->create();
        Sanctum::actingAs($me);

        $first = $this->postJson('/api/conversations', [
            'type' => 'direct',
            'user_id' => $other->id,
        ])->assertCreated();

        $second = $this->postJson('/api/conversations', [
            'type' => 'direct',
            'user_id' => $other->id,
        ])->assertOk();

        $this->assertSame($first->json('data.id'), $second->json('data.id'));
        $this->assertDatabaseCount('conversations', 1);
    }

    public function test_cannot_create_direct_conversation_with_self(): void
    {
        $me = User::factory()->create();
        Sanctum::actingAs($me);

        $this->postJson('/api/conversations', [
            'type' => 'direct',
            'user_id' => $me->id,
        ])->assertUnprocessable();
    }

    public function test_send_message_updates_conversation_and_notifies_participants(): void
    {
        [$me, $other] = User::factory()->count(2)->create();

        $conversation = Conversation::create(['type' => 'direct', 'created_by' => $me->id]);
        $conversation->participants()->create(['user_id' => $me->id, 'role' => 'owner']);
        $conversation->participants()->create(['user_id' => $other->id, 'role' => 'member']);

        Sanctum::actingAs($me);

        $response = $this->postJson("/api/conversations/{$conversation->id}/messages", [
            'message' => 'Tu as essayé la nouvelle pizzeria ?',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.message', 'Tu as essayé la nouvelle pizzeria ?')
            ->assertJsonPath('data.sender.id', $me->id);

        $conversation->refresh();
        $this->assertSame((int) $response->json('data.id'), $conversation->last_message_id);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $other->id,
            'type' => 'message',
            'related_id' => $conversation->id,
        ]);

        // Pas d'auto-notification.
        $this->assertDatabaseMissing('notifications', ['user_id' => $me->id, 'type' => 'message']);
    }

    public function test_unread_count_and_mark_as_read(): void
    {
        [$me, $other] = User::factory()->count(2)->create();

        $conversation = Conversation::create(['type' => 'direct', 'created_by' => $me->id]);
        $conversation->participants()->create(['user_id' => $me->id, 'role' => 'owner']);
        $conversation->participants()->create(['user_id' => $other->id, 'role' => 'member']);

        $message = new \App\Models\Message(['message' => 'On se retrouve à midi ?']);
        $message->conversation_id = $conversation->id;
        $message->sender_id = $other->id; // hors fillable (M3) : assignation explicite
        $message->save();

        Sanctum::actingAs($me);

        $list = $this->getJson('/api/conversations');
        $list->assertOk();
        $this->assertSame(1, collect($list->json('data'))->firstWhere('id', $conversation->id)['unread_count']);

        $this->postJson("/api/conversations/{$conversation->id}/read")->assertNoContent();

        $this->assertDatabaseHas('message_reads', ['message_id' => $message->id, 'user_id' => $me->id]);

        $list = $this->getJson('/api/conversations');
        $this->assertSame(0, collect($list->json('data'))->firstWhere('id', $conversation->id)['unread_count']);
    }

    public function test_outsider_cannot_view_or_message_a_conversation(): void
    {
        [$me, $other, $outsider] = User::factory()->count(3)->create();

        $conversation = Conversation::create(['type' => 'direct', 'created_by' => $me->id]);
        $conversation->participants()->create(['user_id' => $me->id, 'role' => 'owner']);
        $conversation->participants()->create(['user_id' => $other->id, 'role' => 'member']);

        Sanctum::actingAs($outsider);

        $this->getJson("/api/conversations/{$conversation->id}")->assertForbidden();
        $this->postJson("/api/conversations/{$conversation->id}/messages", ['message' => 'coucou'])
            ->assertForbidden();
    }

    public function test_group_conversation_requires_name_and_participants(): void
    {
        [$me, $a, $b] = User::factory()->count(3)->create();
        Sanctum::actingAs($me);

        $this->postJson('/api/conversations', ['type' => 'group'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'participant_ids']);

        $response = $this->postJson('/api/conversations', [
            'type' => 'group',
            'name' => 'Team brunch du dimanche',
            'participant_ids' => [$a->id, $b->id],
        ]);

        $response->assertCreated()->assertJsonPath('data.type', 'group');
        $this->assertCount(3, $response->json('data.participants'));
    }

    public function test_leaving_a_conversation_hides_it_from_index(): void
    {
        [$me, $other] = User::factory()->count(2)->create();

        $conversation = Conversation::create(['type' => 'direct', 'created_by' => $me->id]);
        $conversation->participants()->create(['user_id' => $me->id, 'role' => 'owner']);
        $conversation->participants()->create(['user_id' => $other->id, 'role' => 'member']);

        Sanctum::actingAs($me);

        $this->deleteJson("/api/conversations/{$conversation->id}")->assertNoContent();

        $this->getJson('/api/conversations')->assertOk()->assertJsonCount(0, 'data');
    }
}
