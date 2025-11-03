<?php

namespace Modules\Tasks\Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Modules\Tasks\Models\Group;
use App\Models\User;

class GroupTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected $corporateUser;
    protected $normalUser;

    protected function setUp(): void
{
    parent::setUp();

    // 🧱 Create roles using Spatie model factory
    \Modules\Auth\Models\Role::factory()->create(['name' => 'corporate']);
    \Modules\Auth\Models\Role::factory()->create(['name' => 'moderator']);

    // 👤 Corporate user (authorized)
    $this->corporateUser = \App\Models\User::factory()->create([
        'name' => 'Corporate User',
        'email' => 'corporate@test.com',
    ]);
    $this->corporateUser->assignRole('corporate');

    // 🚫 Normal user (not authorized)
    $this->normalUser = \App\Models\User::factory()->create([
        'name' => 'Normal User',
        'email' => 'user@test.com',
    ]);
    $this->normalUser->assignRole('moderator');
}


    /** @test */
    public function corporate_user_can_list_all_groups()
    {
        Group::factory()->count(3)->create([
            'corporate_id' => $this->corporateUser->id,
            'created_by' => $this->corporateUser->id,
        ]);

        $response = $this->actingAs($this->corporateUser)
            ->getJson('/api/groups');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    '*' => ['id', 'name', 'corporate_id', 'created_by', 'description']
                ]
            ]);
    }

    /** @test */
    public function non_corporate_user_cannot_access_groups()
    {
        $response = $this->actingAs($this->normalUser)
            ->getJson('/api/groups');

        $response->assertStatus(403);
    }

    /** @test */
    public function corporate_user_can_create_a_group()
    {
        $data = [
            'name' => 'Development Team',
            'corporate_id' => $this->corporateUser->id,
            'description' => 'Team for development tasks',
        ];

        $response = $this->actingAs($this->corporateUser)
            ->postJson('/api/groups', $data);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'message' => 'Group created successfully',
            ]);

        $this->assertDatabaseHas('groups', [
            'name' => 'Development Team',
            'corporate_id' => $this->corporateUser->id,
            'created_by' => $this->corporateUser->id,
        ]);
    }

    /** @test */
    public function it_requires_name_and_corporate_id_to_create_group()
    {
        $response = $this->actingAs($this->corporateUser)
            ->postJson('/api/groups', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'corporate_id']);
    }

    /** @test */
    public function corporate_user_can_show_a_group()
    {
        $group = Group::factory()->create([
            'corporate_id' => $this->corporateUser->id,
            'created_by' => $this->corporateUser->id,
        ]);

        $response = $this->actingAs($this->corporateUser)
            ->getJson("/api/groups/{$group->id}");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'id' => $group->id,
                    'name' => $group->name,
                ]
            ]);
    }

    /** @test */
    public function corporate_user_can_update_a_group()
    {
        $group = Group::factory()->create([
            'corporate_id' => $this->corporateUser->id,
            'created_by' => $this->corporateUser->id,
        ]);

        $data = [
            'name' => 'Updated Group Name',
            'description' => 'Updated description',
        ];

        $response = $this->actingAs($this->corporateUser)
            ->putJson("/api/groups/{$group->id}", $data);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Group updated successfully',
            ]);

        $this->assertDatabaseHas('groups', [
            'id' => $group->id,
            'name' => 'Updated Group Name',
        ]);
    }

    /** @test */
    public function corporate_user_can_delete_a_group()
    {
        $group = Group::factory()->create([
            'corporate_id' => $this->corporateUser->id,
            'created_by' => $this->corporateUser->id,
        ]);

        $response = $this->actingAs($this->corporateUser)
            ->deleteJson("/api/groups/{$group->id}");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Group deleted successfully',
            ]);

        $this->assertDatabaseMissing('groups', ['id' => $group->id]);
    }

    /** @test */
    public function corporate_user_can_get_users_in_a_group()
    {
        $group = Group::factory()->create([
            'corporate_id' => $this->corporateUser->id,
            'created_by' => $this->corporateUser->id,
        ]);

        $users = User::factory()->count(3)->create();
        foreach ($users as $user) {
            $group->users()->attach($user->id, ['role' => 'member']);
        }

        $response = $this->actingAs($this->corporateUser)
            ->getJson("/api/groups/{$group->id}/users");

        $response->assertStatus(200)
            ->assertJsonCount(3, 'data');
    }

    /** @test */
    public function guest_cannot_access_groups()
    {
        $response = $this->getJson('/api/groups');
        $response->assertStatus(401);
    }
}
