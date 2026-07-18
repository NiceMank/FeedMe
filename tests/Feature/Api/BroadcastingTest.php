<?php

namespace Tests\Feature\Api;

use App\Events\MessageSent;
use App\Events\NotificationCreated;
use App\Models\Conversation;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Event;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Vérifie que les événements temps réel (Reverb) sont bien émis.
 *
 * NB : DatabaseMigrations (et non RefreshDatabase) est OBLIGATOIRE ici :
 * les callbacks DB::afterCommit ne se déclenchent jamais quand toute
 * l'exécution reste enfermée dans la transaction de test.
 */
class BroadcastingTest extends TestCase
{
    use DatabaseMigrations;

    public function test_sending_a_message_emits_message_sent_event(): void
    {
        Event::fake([MessageSent::class]);

        [$me, $other] = User::factory()->count(2)->create();

        $conversation = Conversation::create(['type' => 'direct', 'created_by' => $me->id]);
        $conversation->participants()->create(['user_id' => $me->id, 'role' => 'owner']);
        $conversation->participants()->create(['user_id' => $other->id, 'role' => 'member']);

        Sanctum::actingAs($me);

        $this->postJson("/api/conversations/{$conversation->id}/messages", [
            'message' => 'On partage la recette ?',
        ])->assertCreated();

        Event::assertDispatched(
            MessageSent::class,
            fn (MessageSent $event) => $event->message->conversation_id === $conversation->id
                && $event->broadcastOn()[0]->name === 'private-conversation.'.$conversation->id
                && $event->broadcastAs() === 'MessageSent',
        );
    }

    public function test_liking_a_post_emits_notification_created_event(): void
    {
        Event::fake([NotificationCreated::class]);

        $author = User::factory()->create();
        $me = User::factory()->create();
        $post = Post::factory()->create(['user_id' => $author->id, 'privacy' => 'public']);

        Sanctum::actingAs($me);

        $this->postJson("/api/posts/{$post->id}/like")->assertOk();

        Event::assertDispatched(
            NotificationCreated::class,
            fn (NotificationCreated $event) => $event->notification->user_id === $author->id
                && $event->broadcastOn()[0]->name === 'private-user.'.$author->id,
        );
    }
}
