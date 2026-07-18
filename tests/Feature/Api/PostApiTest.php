<?php

namespace Tests\Feature\Api;

use App\Models\Friendship;
use App\Models\Hashtag;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PostApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_feed_contains_public_posts_and_own_ones(): void
    {
        $me = User::factory()->create();
        $other = User::factory()->create();

        Post::factory()->create(['user_id' => $other->id, 'privacy' => 'public']);
        Post::factory()->create(['user_id' => $other->id, 'privacy' => 'private']);
        Post::factory()->create(['user_id' => $me->id, 'privacy' => 'private']);

        Sanctum::actingAs($me);

        $response = $this->getJson('/api/posts');

        $response->assertOk();
        $this->assertCount(2, $response->json('data'));
    }

    public function test_feed_shows_friends_posts_only_to_friends(): void
    {
        $me = User::factory()->create();
        $friend = User::factory()->create();
        $stranger = User::factory()->create();

        Friendship::create([
            'requester_id' => $me->id,
            'addressee_id' => $friend->id,
            'status' => 'accepted',
        ]);

        $friendPost = Post::factory()->create(['user_id' => $friend->id, 'privacy' => 'friends']);
        Post::factory()->create(['user_id' => $stranger->id, 'privacy' => 'friends']);

        Sanctum::actingAs($me);

        $response = $this->getJson('/api/posts');

        $response->assertOk();
        $ids = collect($response->json('data'))->pluck('id');
        $this->assertContains($friendPost->id, $ids);
        $this->assertCount(1, $ids);
    }

    public function test_create_post_extracts_hashtags(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $response = $this->postJson('/api/posts', [
            'content' => 'J'."adore la #Pizza et les #Pâtes maison #pizza",
            'privacy' => 'public',
        ]);

        $response->assertCreated();
        $this->assertEqualsCanonicalizing(['pizza', 'pâtes'], $response->json('data.hashtags'));

        $this->assertDatabaseHas('hashtags', ['name' => 'pizza', 'usage_count' => 1]);
        $this->assertDatabaseHas('hashtags', ['name' => 'pâtes', 'usage_count' => 1]);
    }

    public function test_create_post_requires_content_or_images(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/posts', ['privacy' => 'public'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('content');
    }

    public function test_create_post_with_images(): void
    {
        Storage::fake('uploads');
        \Illuminate\Support\Facades\Queue::fake();

        Sanctum::actingAs(User::factory()->create());

        // post() (multipart) — postJson ne sait pas transporter de fichiers.
        $response = $this->post('/api/posts', [
            'content' => 'Mon plat du jour',
            'images' => [
                UploadedFile::fake()->image('plat1.jpg'),
                UploadedFile::fake()->image('plat2.png'),
            ],
        ], ['Accept' => 'application/json']);

        $response->assertCreated();
        $this->assertCount(2, $response->json('data.images'));

        // Le redimensionnement passe en file d'attente (job ProcessPostImage).
        \Illuminate\Support\Facades\Queue::assertPushed(
            \App\Jobs\ProcessPostImage::class,
            fn ($job) => $job->disk === 'uploads' && str_starts_with($job->path, 'posts/'),
        );
    }

    public function test_like_toggle_sends_notification_once(): void
    {
        $author = User::factory()->create();
        $me = User::factory()->create();
        $post = Post::factory()->create(['user_id' => $author->id, 'privacy' => 'public']);

        Sanctum::actingAs($me);

        $liked = $this->postJson("/api/posts/{$post->id}/like");
        $liked->assertOk()->assertJsonPath('liked', true)->assertJsonPath('likes_count', 1);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $author->id,
            'type' => 'post_like',
            'related_id' => $post->id,
        ]);

        $unliked = $this->postJson("/api/posts/{$post->id}/like");
        $unliked->assertOk()->assertJsonPath('liked', false)->assertJsonPath('likes_count', 0);
    }

    public function test_comment_notifies_post_author(): void
    {
        $author = User::factory()->create();
        $me = User::factory()->create();
        $post = Post::factory()->create(['user_id' => $author->id, 'privacy' => 'public']);

        Sanctum::actingAs($me);

        $response = $this->postJson("/api/posts/{$post->id}/comments", [
            'content' => 'Ça a l’air délicieux !',
        ]);

        $response->assertCreated();
        $this->assertDatabaseHas('post_comments', ['post_id' => $post->id, 'user_id' => $me->id]);
        $this->assertDatabaseHas('notifications', ['user_id' => $author->id, 'type' => 'post_comment']);
    }

    public function test_comment_author_or_post_owner_can_delete(): void
    {
        $author = User::factory()->create();
        $me = User::factory()->create();
        $third = User::factory()->create();
        $post = Post::factory()->create(['user_id' => $author->id, 'privacy' => 'public']);
        $comment = $post->comments()->create(['content' => 'test', 'user_id' => $me->id]);

        Sanctum::actingAs($third);
        $this->deleteJson("/api/comments/{$comment->id}")->assertForbidden();

        Sanctum::actingAs($author);
        $this->deleteJson("/api/comments/{$comment->id}")->assertNoContent();
    }

    public function test_update_and_delete_forbidden_for_non_owner(): void
    {
        $author = User::factory()->create();
        $me = User::factory()->create();
        $post = Post::factory()->create(['user_id' => $author->id, 'privacy' => 'public']);

        Sanctum::actingAs($me);

        $this->patchJson("/api/posts/{$post->id}", ['content' => 'piraté'])->assertForbidden();
        $this->deleteJson("/api/posts/{$post->id}")->assertForbidden();
    }

    public function test_private_post_is_forbidden_to_strangers(): void
    {
        $author = User::factory()->create();
        $me = User::factory()->create();
        $post = Post::factory()->create(['user_id' => $author->id, 'privacy' => 'private']);

        Sanctum::actingAs($me);

        $this->getJson("/api/posts/{$post->id}")->assertForbidden();
    }

    public function test_update_resyncs_hashtags(): void
    {
        $me = User::factory()->create();
        $post = Post::factory()->create(['user_id' => $me->id, 'content' => 'J’aime le #riz']);

        Sanctum::actingAs($me);

        $this->patchJson("/api/posts/{$post->id}", ['content' => 'Finalement je préfère le #couscous'])
            ->assertOk();

        $this->assertDatabaseHas('hashtags', ['name' => 'riz', 'usage_count' => 0]);
        $this->assertDatabaseHas('hashtags', ['name' => 'couscous', 'usage_count' => 1]);
    }

    public function test_owner_can_soft_delete_post(): void
    {
        $me = User::factory()->create();
        $post = Post::factory()->create(['user_id' => $me->id]);

        Sanctum::actingAs($me);

        $this->deleteJson("/api/posts/{$post->id}")->assertNoContent();

        $this->assertSoftDeleted('posts', ['id' => $post->id]);
    }

    public function test_guest_cannot_access_api(): void
    {
        $this->getJson('/api/posts')->assertUnauthorized();
    }
}
