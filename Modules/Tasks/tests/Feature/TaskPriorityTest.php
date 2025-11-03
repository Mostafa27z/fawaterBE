<?php

namespace Modules\Tasks\Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Modules\Tasks\Models\TaskPriority;
use App\Models\User;

class TaskPriorityTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected $admin;
    protected $superAdmin;
    protected $normalUser;

    protected function setUp(): void
{
    parent::setUp();

    // Create roles (Spatie style)
    \Modules\Auth\Models\Role::factory()->create(['name' => 'admin']);
    \Modules\Auth\Models\Role::factory()->create(['name' => 'super_admin']);
    \Modules\Auth\Models\Role::factory()->create(['name' => 'user']);

    // Create users
    $this->admin = \App\Models\User::factory()->create([
        'name' => 'Admin User',
        'email' => 'admin@test.com',
    ]);
    $this->admin->assignRole('admin');

    $this->superAdmin = \App\Models\User::factory()->create([
        'name' => 'Super Admin',
        'email' => 'superadmin@test.com',
    ]);
    $this->superAdmin->assignRole('super_admin');

    $this->normalUser = \App\Models\User::factory()->create([
        'name' => 'Normal User',
        'email' => 'user@test.com',
    ]);
    $this->normalUser->assignRole('user');
}


    /** @test */
    public function it_can_list_all_task_priorities_publicly()
    {
        TaskPriority::factory()->count(3)->create();

        // No auth needed for index
        $response = $this->actingAs($this->normalUser)->getJson('/api/task-priorities');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    '*' => ['id', 'name', 'level', 'created_at', 'updated_at']
                ]
            ]);
    }

    /** @test */
    public function only_admin_or_super_admin_can_create_task_priority()
    {
        $data = [
            'name' => 'High Priority',
            'level' => 1,
        ];

        // ❌ Normal user cannot create
        $this->actingAs($this->normalUser)
            ->postJson('/api/task-priorities', $data)
            ->assertStatus(403);

        // ✅ Admin can create
        $this->actingAs($this->admin)
            ->postJson('/api/task-priorities', $data)
            ->assertStatus(201)
            ->assertJson(['success' => true]);

        // ✅ Super admin can create
        $data['level'] = 2;
        $this->actingAs($this->superAdmin)
            ->postJson('/api/task-priorities', $data)
            ->assertStatus(201)
            ->assertJson(['success' => true]);
    }

    /** @test */
    public function it_requires_name_and_level_to_create_task_priority()
    {
        $this->actingAs($this->admin)
            ->postJson('/api/task-priorities', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'level']);
    }

    /** @test */
    public function it_requires_unique_level()
    {
        TaskPriority::factory()->create(['level' => 1]);

        $data = ['name' => 'Another Priority', 'level' => 1];

        $this->actingAs($this->admin)
            ->postJson('/api/task-priorities', $data)
            ->assertStatus(422)
            ->assertJsonValidationErrors(['level']);
    }

    /** @test */
    public function only_admin_or_super_admin_can_show_a_task_priority()
    {
        $priority = TaskPriority::factory()->create();

        // ❌ Normal user cannot access
        $this->actingAs($this->normalUser)
            ->getJson("/api/task-priorities/{$priority->id}")
            ->assertStatus(403);

        // ✅ Admin can access
        $this->actingAs($this->admin)
            ->getJson("/api/task-priorities/{$priority->id}")
            ->assertStatus(200)
            ->assertJson(['success' => true]);
    }

    /** @test */
    public function only_admin_or_super_admin_can_update_a_task_priority()
    {
        $priority = TaskPriority::factory()->create();

        $data = ['name' => 'Updated', 'level' => 5];

        // ❌ Normal user cannot update
        $this->actingAs($this->normalUser)
            ->putJson("/api/task-priorities/{$priority->id}", $data)
            ->assertStatus(403);

        // ✅ Admin can update
        $this->actingAs($this->admin)
            ->putJson("/api/task-priorities/{$priority->id}", $data)
            ->assertStatus(200)
            ->assertJson(['success' => true]);
    }

    // /** @test */
    // public function only_admin_or_super_admin_can_delete_a_task_priority()
    // {
    //     $priority = TaskPriority::factory()->create();

    //     // ❌ Normal user cannot delete
    //     $this->actingAs($this->normalUser)
    //         ->deleteJson("/api/task-priorities/{$priority->id}")
    //         ->assertStatus(403);

    //     // ✅ Super admin can delete
    //     $this->actingAs($this->superAdmin)
    //         ->deleteJson("/api/task-priorities/{$priority->id}")
    //         ->assertStatus(200)
    //         ->assertJson(['success' => true]);

    //     $this->assertDatabaseMissing('task_priorities', ['id' => $priority->id]);
    // }
}
