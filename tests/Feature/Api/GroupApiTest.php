<?php

namespace Tests\Feature\Api;

use App\Models\Group;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class GroupApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_create_group_makes_creator_owner_member(): void
    {
        $me = User::factory()->create();
        Sanctum::actingAs($me);

        $response = $this->postJson('/api/groups', [
            'name' => 'Les pâtissiers fous',
            'description' => 'Groupe de test',
            'privacy' => 'public',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.members_count', 1)
            ->assertJsonPath('data.is_member', true)
            ->assertJsonPath('data.my_role', 'owner');

        $this->assertDatabaseHas('group_members', [
            'group_id' => $response->json('data.id'),
            'user_id' => $me->id,
            'role' => 'owner',
        ]);
    }

    public function test_join_and_leave_public_group_updates_count(): void
    {
        $owner = User::factory()->create();
        $me = User::factory()->create();
        $group = Group::create(['name' => 'Cuisine du monde', 'created_by' => $owner->id, 'members_count' => 1]);
        $group->members()->create(['user_id' => $owner->id, 'role' => 'owner']);

        Sanctum::actingAs($me);

        $this->postJson("/api/groups/{$group->id}/join")
            ->assertCreated()
            ->assertJsonPath('members_count', 2);

        $this->postJson("/api/groups/{$group->id}/join")->assertStatus(409);

        $this->postJson("/api/groups/{$group->id}/leave")
            ->assertOk()
            ->assertJsonPath('members_count', 1);
    }

    public function test_private_group_cannot_be_joined_or_viewed_by_outsider(): void
    {
        $owner = User::factory()->create();
        $me = User::factory()->create();
        $group = Group::create(['name' => 'Secret', 'privacy' => 'private', 'created_by' => $owner->id, 'members_count' => 1]);
        $group->members()->create(['user_id' => $owner->id, 'role' => 'owner']);

        Sanctum::actingAs($me);

        $this->postJson("/api/groups/{$group->id}/join")->assertForbidden();
        $this->getJson("/api/groups/{$group->id}")->assertForbidden();
    }

    public function test_owner_cannot_leave_their_group(): void
    {
        $owner = User::factory()->create();
        $group = Group::create(['name' => 'Mon groupe', 'created_by' => $owner->id, 'members_count' => 1]);
        $group->members()->create(['user_id' => $owner->id, 'role' => 'owner']);

        Sanctum::actingAs($owner);

        $this->postJson("/api/groups/{$group->id}/leave")->assertStatus(422);
    }

    public function test_simple_member_cannot_update_or_delete_group(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $group = Group::create(['name' => 'Fans de ramen', 'created_by' => $owner->id, 'members_count' => 2]);
        $group->members()->create(['user_id' => $owner->id, 'role' => 'owner']);
        $group->members()->create(['user_id' => $member->id, 'role' => 'member']);

        Sanctum::actingAs($member);

        $this->patchJson("/api/groups/{$group->id}", ['name' => 'piraté'])->assertForbidden();
        $this->deleteJson("/api/groups/{$group->id}")->assertForbidden();
    }

    public function test_owner_can_exclude_member_and_count_decreases(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $group = Group::create(['name' => 'Club BBQ', 'created_by' => $owner->id, 'members_count' => 2]);
        $group->members()->create(['user_id' => $owner->id, 'role' => 'owner']);
        $group->members()->create(['user_id' => $member->id, 'role' => 'member']);

        Sanctum::actingAs($owner);

        $this->deleteJson("/api/groups/{$group->id}/members/{$member->id}")->assertNoContent();

        $this->assertEquals(1, $group->refresh()->members_count);
        $this->assertDatabaseMissing('group_members', ['group_id' => $group->id, 'user_id' => $member->id]);
    }
}
