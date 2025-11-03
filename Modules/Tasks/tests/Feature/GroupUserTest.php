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

    protected $corporateUser;
    protected $normalUser;
    protected $group;

    protected function setUp(): void
    {
        parent::setUp();

        // 🧱 Create roles
        \Modules\Auth\Models\Role::factory()->create(['name' => 'corporate']);
        \Modules\Auth\Models\Role::factory()->create(['name' => 'moderator']);

        // 👤 Authorized corporate user
        $this->corporateUser = \App\Models\User::factory()->create([
            'name' => 'Corporate User',
            'email' => 'corporate@test.com',
        ]);
        $this->corporateUser->assignRole('corporate');

        // 🚫 Unauthorized normal user
        $this->normalUser = \App\Models\User::factory()->create([
            'name' => 'Normal User',
            'email' => 'user@test.com',
        ]);
        $this->normalUser->assignRole('moderator');

        // 🧩 Group owned by corporate user
        $this->group = Group::factory()->create([
            'corporate_id' => $this->corporateUser->id,
            'created_by' => $this->corporateUser->id,
        ]);
    }

    /** @test */
    public function corporate_can_add_user_to_group()
    {
        $newUser = User::factory()->create();

        $response = $this->actingAs($this->corporateUser)
            ->postJson("/api/groups/{$this->group->id}/users", [
                'user_id' => $newUser->id,
                'role' => 'member',
            ]);

        $response->assertStatus(201)
            ->assertJson(['success' => true]);

        $this->assertDatabaseHas('group_user', [
            'group_id' => $this->group->id,
            'user_id' => $newUser->id,
        ]);
    }

    /** @test */
    public function non_corporate_user_cannot_manage_group_users()
    {
        $newUser = User::factory()->create();

        // Attempt to add user with moderator
        $response = $this->actingAs($this->normalUser)
            ->postJson("/api/groups/{$this->group->id}/users", [
                'user_id' => $newUser->id,
            ]);

        $response->assertStatus(403);
    }

    /** @test */
    public function guest_cannot_access_group_user_routes()
    {
        $newUser = User::factory()->create();

        $response = $this->postJson("/api/groups/{$this->group->id}/users", [
            'user_id' => $newUser->id,
        ]);

        $response->assertStatus(401);
    }

    /** @test */
    public function corporate_can_bulk_add_users()
    {
        $users = User::factory()->count(2)->create();

        $response = $this->actingAs($this->corporateUser)
            ->postJson("/api/groups/{$this->group->id}/users/bulk", [
                'users' => $users->map(fn($u) => ['user_id' => $u->id, 'role' => 'member'])->toArray(),
            ]);

        $response->assertStatus(201)
            ->assertJson(['success' => true]);

        foreach ($users as $user) {
            $this->assertDatabaseHas('group_user', [
                'group_id' => $this->group->id,
                'user_id' => $user->id,
            ]);
        }
    }

    /** @test */
    public function non_corporate_user_cannot_bulk_add_users()
    {
        $users = User::factory()->count(2)->create();

        $response = $this->actingAs($this->normalUser)
            ->postJson("/api/groups/{$this->group->id}/users/bulk", [
                'users' => $users->map(fn($u) => ['user_id' => $u->id, 'role' => 'member'])->toArray(),
            ]);

        $response->assertStatus(403);
    }
}
