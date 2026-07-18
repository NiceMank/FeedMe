<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Parcours utilisateur de bout en bout (C8) :
 * inscription → publication → like → commentaire → messagerie privée.
 *
 * Vérifie que les briques assemblées en Phases 2-4 fonctionnent ensemble,
 * pas seulement unitairement.
 */
class JourneyTest extends TestCase
{
    use RefreshDatabase;

    public function test_full_user_journey(): void
    {
        /* 1 — Inscription (web, session) */
        $this->post('/register', [
            'username' => 'chef_lina',
            'first_name' => 'Lina',
            'last_name' => 'Diallo',
            'email' => 'lina@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertRedirect();

        $lina = User::where('username', 'chef_lina')->firstOrFail();
        $this->assertAuthenticatedAs($lina);
        $this->assertDatabaseHas('users', ['email' => 'lina@example.com']);

        /* 2 — Lina publie une recette (API, session Sanctum stateful) */
        Sanctum::actingAs($lina);

        $postResponse = $this->postJson('/api/posts', [
            'content' => "Ma tarte tatin d'héritage #dessert #faitmaison",
            'privacy' => 'public',
        ])->assertCreated();

        $postId = $postResponse->json('data.id');

        // Les hashtags sont extraits automatiquement (Observer).
        $this->assertDatabaseHas('hashtags', ['name' => 'dessert']);
        $this->assertDatabaseHas('hashtags', ['name' => 'faitmaison']);

        /* 3 — Karim découvre le post dans le feed public, like et commente */
        $karim = User::factory()->create();
        Sanctum::actingAs($karim);

        $feed = $this->getJson('/api/posts')->assertOk();
        $this->assertContains($postId, collect($feed->json('data'))->pluck('id'));

        $this->postJson("/api/posts/{$postId}/like")->assertOk()
            ->assertJsonPath('liked', true);
        $this->postJson("/api/posts/{$postId}/like")->assertOk()
            ->assertJsonPath('liked', false); // toggle off
        $this->postJson("/api/posts/{$postId}/like")->assertOk()
            ->assertJsonPath('liked', true); // re-like
        $this->assertDatabaseCount('post_likes', 1);

        $this->postJson("/api/posts/{$postId}/comments", [
            'content' => 'Magnifique caramélisation !',
        ])->assertCreated();

        // Lina est notifiée du like et du commentaire.
        $this->assertDatabaseHas('notifications', [
            'user_id' => $lina->id,
            'type' => 'post_like',
            'related_id' => $postId,
        ]);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $lina->id,
            'type' => 'post_comment',
            'related_id' => $postId,
        ]);

        /* 4 — Karim envoie un message privé à Lina */
        $conversationResponse = $this->postJson('/api/conversations', [
            'type' => 'direct',
            'user_id' => $lina->id,
        ])->assertCreated();

        $conversationId = $conversationResponse->json('data.id');

        $this->postJson("/api/conversations/{$conversationId}/messages", [
            'message' => 'Tu partages la recette ?',
        ])->assertCreated();

        /* 5 — Lina lit sa messagerie : 1 conversation, 1 message non lu */
        Sanctum::actingAs($lina);

        $conversations = $this->getJson('/api/conversations')->assertOk();
        $entry = collect($conversations->json('data'))->firstWhere('id', $conversationId);
        $this->assertSame(1, $entry['unread_count']);

        $notifications = collect($this->getJson('/api/notifications')->json('data'));
        $this->assertTrue($notifications->contains('type', 'message'));

        $this->postJson("/api/conversations/{$conversationId}/read")->assertNoContent();

        $conversations = $this->getJson('/api/conversations');
        $entry = collect($conversations->json('data'))->firstWhere('id', $conversationId);
        $this->assertSame(0, $entry['unread_count']);
    }

    public function test_guest_cannot_reach_protected_endpoints(): void
    {
        $this->getJson('/api/posts')->assertUnauthorized();
        $this->get('/feed')->assertRedirect('/login');
    }
}
