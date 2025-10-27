<?php

namespace Modules\Tasks\Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Modules\Tasks\Models\Group;
use App\Models\User;

class GroupUserTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected $user;
    protected $group;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $corporate = User::factory()->create();

        $this->group = Group::factory()->create([
            'corporate_id' => $corporate->id,
            'created_by' => $this->user->id,
        ]);
    }

    /** @test */
    public function it_can_add_user_to_group()
    {
        $newUser = User::factory()->create();

        $response = $this->actingAs($this->user)
            ->postJson("/api/groups/{$this->group->id}/users", [
                'user_id' => $newUser->id,
                'role' => 'member',
            ]);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'message' => 'User added to group successfully',
            ]);

        $this->assertDatabaseHas('group_user', [
            'group_id' => $this->group->id,
            'user_id' => $newUser->id,
            'role' => 'member',
        ]);
    }

    /** @test */
    public function it_defaults_to_member_role()
    {
        $newUser = User::factory()->create();

        $response = $this->actingAs($this->user)
            ->postJson("/api/groups/{$this->group->id}/users", [
                'user_id' => $newUser->id,
            ]);

        $response->assertStatus(201);

        $this->assertDatabaseHas('group_user', [
            'group_id' => $this->group->id,
            'user_id' => $newUser->id,
            'role' => 'member',
        ]);
    }

    /** @test */
    public function it_cannot_add_same_user_twice()
    {
        $newUser = User::factory()->create();

        $this->group->users()->attach($newUser->id, ['role' => 'member']);

        $response = $this->actingAs($this->user)
            ->postJson("/api/groups/{$this->group->id}/users", [
                'user_id' => $newUser->id,
            ]);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'message' => 'User is already a member of this group',
            ]);
    }

    /** @test */
    public function it_requires_user_id()
    {
        $response = $this->actingAs($this->user)
            ->postJson("/api/groups/{$this->group->id}/users", []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['user_id']);
    }

    /** @test */
    public function it_validates_role_values()
    {
        $newUser = User::factory()->create();

        $response = $this->actingAs($this->user)
            ->postJson("/api/groups/{$this->group->id}/users", [
                'user_id' => $newUser->id,
                'role' => 'invalid_role',
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['role']);
    }

    /** @test */
    public function it_can_update_user_role()
    {
        $newUser = User::factory()->create();
        $this->group->users()->attach($newUser->id, ['role' => 'member']);

        $response = $this->actingAs($this->user)
            ->putJson("/api/groups/{$this->group->id}/users/{$newUser->id}", [
                'role' => 'admin',
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'User role updated successfully',
            ]);

        $this->assertDatabaseHas('group_user', [
            'group_id' => $this->group->id,
            'user_id' => $newUser->id,
            'role' => 'admin',
        ]);
    }

    /** @test */
    public function it_cannot_update_role_for_non_member()
    {
        $newUser = User::factory()->create();

        $response = $this->actingAs($this->user)
            ->putJson("/api/groups/{$this->group->id}/users/{$newUser->id}", [
                'role' => 'admin',
            ]);

        $response->assertStatus(404)
            ->assertJson([
                'success' => false,
                'message' => 'User is not a member of this group',
            ]);
    }

    /** @test */
    public function it_requires_role_to_update()
    {
        $newUser = User::factory()->create();
        $this->group->users()->attach($newUser->id, ['role' => 'member']);

        $response = $this->actingAs($this->user)
            ->putJson("/api/groups/{$this->group->id}/users/{$newUser->id}", []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['role']);
    }

    /** @test */
    public function it_can_remove_user_from_group()
    {
        $newUser = User::factory()->create();
        $this->group->users()->attach($newUser->id, ['role' => 'member']);

        $response = $this->actingAs($this->user)
            ->deleteJson("/api/groups/{$this->group->id}/users/{$newUser->id}");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'User removed from group successfully',
            ]);

        $this->assertDatabaseMissing('group_user', [
            'group_id' => $this->group->id,
            'user_id' => $newUser->id,
        ]);
    }

    /** @test */
    public function it_cannot_remove_non_member()
    {
        $newUser = User::factory()->create();

        $response = $this->actingAs($this->user)
            ->deleteJson("/api/groups/{$this->group->id}/users/{$newUser->id}");

        $response->assertStatus(404)
            ->assertJson([
                'success' => false,
                'message' => 'User is not a member of this group',
            ]);
    }

    /** @test */
    public function it_can_bulk_add_users()
    {
        $users = User::factory()->count(3)->create();

        $usersData = $users->map(function ($user, $index) {
            return [
                'user_id' => $user->id,
                'role' => $index === 0 ? 'admin' : 'member',
            ];
        })->toArray();

        $response = $this->actingAs($this->user)
            ->postJson("/api/groups/{$this->group->id}/users/bulk", [
                'users' => $usersData,
            ]);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'message' => 'Users added to group successfully',
            ]);

        foreach ($usersData as $userData) {
            $this->assertDatabaseHas('group_user', [
                'group_id' => $this->group->id,
                'user_id' => $userData['user_id'],
                'role' => $userData['role'],
            ]);
        }
    }

    /** @test */
    public function bulk_add_skips_existing_members()
    {
        $existingUser = User::factory()->create();
        $this->group->users()->attach($existingUser->id, ['role' => 'member']);

        $newUser = User::factory()->create();

        $response = $this->actingAs($this->user)
            ->postJson("/api/groups/{$this->group->id}/users/bulk", [
                'users' => [
                    ['user_id' => $existingUser->id, 'role' => 'admin'],
                    ['user_id' => $newUser->id, 'role' => 'member'],
                ],
            ]);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'data' => [
                    'added_count' => 1,
                ]
            ]);
    }

    /** @test */
    public function it_requires_users_array_for_bulk_add()
    {
        $response = $this->actingAs($this->user)
            ->postJson("/api/groups/{$this->group->id}/users/bulk", []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['users']);
    }

    /** @test */
    public function guest_cannot_manage_group_users()
    {
        $newUser = User::factory()->create();

        $response = $this->postJson("/api/groups/{$this->group->id}/users", [
            'user_id' => $newUser->id,
        ]);

        $response->assertStatus(401);
    }
}