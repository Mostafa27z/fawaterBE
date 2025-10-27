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

    protected $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    /** @test */
    public function it_can_list_all_task_priorities()
    {
        TaskPriority::factory()->count(3)->create();

        $response = $this->actingAs($this->user)
            ->getJson('/api/task-priorities');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    '*' => ['id', 'name', 'level', 'created_at', 'updated_at']
                ]
            ]);
    }

    /** @test */
    public function it_can_create_a_task_priority()
    {
        $data = [
            'name' => 'High Priority',
            'level' => 1,
        ];

        $response = $this->actingAs($this->user)
            ->postJson('/api/task-priorities', $data);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'message' => 'Task priority created successfully',
            ]);

        $this->assertDatabaseHas('task_priorities', $data);
    }

    /** @test */
    public function it_requires_name_and_level_to_create_task_priority()
    {
        $response = $this->actingAs($this->user)
            ->postJson('/api/task-priorities', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'level']);
    }

    /** @test */
    public function it_requires_unique_level()
    {
        TaskPriority::factory()->create(['level' => 1]);

        $data = [
            'name' => 'Another Priority',
            'level' => 1,
        ];

        $response = $this->actingAs($this->user)
            ->postJson('/api/task-priorities', $data);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['level']);
    }

    /** @test */
    public function it_can_show_a_task_priority()
    {
        $priority = TaskPriority::factory()->create();

        $response = $this->actingAs($this->user)
            ->getJson("/api/task-priorities/{$priority->id}");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'id' => $priority->id,
                    'name' => $priority->name,
                    'level' => $priority->level,
                ]
            ]);
    }

    /** @test */
    public function it_can_update_a_task_priority()
    {
        $priority = TaskPriority::factory()->create();

        $data = [
            'name' => 'Updated Priority',
            'level' => 5,
        ];

        $response = $this->actingAs($this->user)
            ->putJson("/api/task-priorities/{$priority->id}", $data);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Task priority updated successfully',
            ]);

        $this->assertDatabaseHas('task_priorities', [
            'id' => $priority->id,
            'name' => 'Updated Priority',
            'level' => 5,
        ]);
    }

    /** @test */
    public function it_can_delete_a_task_priority()
    {
        $priority = TaskPriority::factory()->create();

        $response = $this->actingAs($this->user)
            ->deleteJson("/api/task-priorities/{$priority->id}");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Task priority deleted successfully',
            ]);

        $this->assertDatabaseMissing('task_priorities', ['id' => $priority->id]);
    }

    /** @test */
    public function guest_cannot_access_task_priorities()
    {
        $response = $this->getJson('/api/task-priorities');
        $response->assertStatus(401);
    }
}