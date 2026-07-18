<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class UserApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_search_finds_by_name_and_excludes_self(): void
    {
        $me = User::factory()->create(['username' => 'chef_moi']);
        User::factory()->create(['username' => 'chef_gourmet']);
        User::factory()->create(['first_name' => 'Chefette']);
        User::factory()->create(['username' => 'pizzaiolo']);

        Sanctum::actingAs($me);

        $response = $this->getJson('/api/users?q=chef');

        $response->assertOk();

        $usernames = collect($response->json('data'))->pluck('username');
        $this->assertContains('chef_gourmet', $usernames);
        $this->assertNotContains('chef_moi', $usernames);
        $this->assertNotContains('pizzaiolo', $usernames);
    }

    public function test_search_requires_authentication(): void
    {
        $this->getJson('/api/users?q=chef')->assertUnauthorized();
    }

    public function test_public_profile_exposes_stats_and_viewer_relation(): void
    {
        [$me, $other] = User::factory()->count(2)->create();
        \App\Models\Post::factory()->count(3)->create(['user_id' => $other->id, 'privacy' => 'public']);

        Sanctum::actingAs($me);

        $response = $this->getJson("/api/users/{$other->id}");

        $response->assertOk()
            ->assertJsonPath('user.id', $other->id)
            ->assertJsonPath('stats.posts_count', 3)
            ->assertJsonPath('viewer.is_friend', false);
    }

    public function test_private_account_hides_friends_count_from_strangers(): void
    {
        [$me, $other] = User::factory()->count(2)->create();
        $other->update(['privacy_level' => 'private']);

        Sanctum::actingAs($me);

        $this->getJson("/api/users/{$other->id}")
            ->assertOk()
            ->assertJsonPath('viewer.is_private_account', true)
            ->assertJsonPath('stats.friends_count', null);
    }

    public function test_current_user_endpoint_returns_own_profile(): void
    {
        $me = User::factory()->create();
        Sanctum::actingAs($me);

        $this->getJson('/api/user')
            ->assertOk()
            ->assertJsonPath('data.username', $me->username);
    }
}
