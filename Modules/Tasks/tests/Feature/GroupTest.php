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

    protected $user;
    protected $corporate;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->corporate = User::factory()->create();
    }

    /** @test */
    public function it_can_list_all_groups()
    {
        Group::factory()->count(3)->create([
            'corporate_id' => $this->corporate->id,
            'created_by' => $this->user->id,
        ]);

        $response = $this->actingAs($this->user)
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
    public function it_can_create_a_group()
    {
        $data = [
            'name' => 'Development Team',
            'corporate_id' => $this->corporate->id,
            'description' => 'Team for development tasks',
        ];

        $response = $this->actingAs($this->user)
            ->postJson('/api/groups', $data);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'message' => 'Group created successfully',
            ]);

        $this->assertDatabaseHas('groups', [
            'name' => 'Development Team',
            'corporate_id' => $this->corporate->id,
            'created_by' => $this->user->id,
        ]);
    }

    /** @test */
    public function it_requires_name_and_corporate_id_to_create_group()
    {
        $response = $this->actingAs($this->user)
            ->postJson('/api/groups', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'corporate_id']);
    }

    /** @test */
    public function it_can_show_a_group()
    {
        $group = Group::factory()->create([
            'corporate_id' => $this->corporate->id,
            'created_by' => $this->user->id,
        ]);

        $response = $this->actingAs($this->user)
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
    public function it_can_update_a_group()
    {
        $group = Group::factory()->create([
            'corporate_id' => $this->corporate->id,
            'created_by' => $this->user->id,
        ]);

        $data = [
            'name' => 'Updated Group Name',
            'description' => 'Updated description',
        ];

        $response = $this->actingAs($this->user)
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
    public function it_can_delete_a_group()
    {
        $group = Group::factory()->create([
            'corporate_id' => $this->corporate->id,
            'created_by' => $this->user->id,
        ]);

        $response = $this->actingAs($this->user)
            ->deleteJson("/api/groups/{$group->id}");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Group deleted successfully',
            ]);

        $this->assertDatabaseMissing('groups', ['id' => $group->id]);
    }

    /** @test */
    public function it_can_get_users_in_a_group()
    {
        $group = Group::factory()->create([
            'corporate_id' => $this->corporate->id,
            'created_by' => $this->user->id,
        ]);

        $users = User::factory()->count(3)->create();
        foreach ($users as $user) {
            $group->users()->attach($user->id, ['role' => 'member']);
        }

        $response = $this->actingAs($this->user)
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