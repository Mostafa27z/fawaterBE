<?php

namespace Modules\Tasks\Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Modules\Tasks\Models\Task;
use Modules\Tasks\Models\TaskPriority;
use App\Models\User;

class TaskTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected $user;
    protected $assignedUser;
    protected $corporate;
    protected $priority;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->assignedUser = User::factory()->create();
        $this->corporate = User::factory()->create();
        $this->priority = TaskPriority::factory()->create();
    }

    /** @test */
    public function it_can_list_all_tasks()
    {
        Task::factory()->count(3)->create([
            'assigned_to' => $this->assignedUser->id,
            'created_by' => $this->user->id,
            'corporate_id' => $this->corporate->id,
            'priority_id' => $this->priority->id,
        ]);

        $response = $this->actingAs($this->user)
            ->getJson('/api/tasks');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'data' => [
                        '*' => ['id', 'title', 'description', 'status', 'due_date']
                    ]
                ]
            ]);
    }

    /** @test */
    public function it_can_create_a_task()
    {
        $data = [
            'title' => 'New Task',
            'description' => 'Task description',
            'assigned_to' => $this->assignedUser->id,
            'corporate_id' => $this->corporate->id,
            'status' => 'pending',
            'visibility' => 'private',
            'priority_id' => $this->priority->id,
            'due_date' => now()->addDays(7)->format('Y-m-d'),
        ];

        $response = $this->actingAs($this->user)
            ->postJson('/api/tasks', $data);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'message' => 'Task created successfully',
            ]);

        $this->assertDatabaseHas('tasks', [
            'title' => 'New Task',
            'created_by' => $this->user->id,
        ]);
    }

    /** @test */
    public function it_requires_required_fields_to_create_task()
    {
        $response = $this->actingAs($this->user)
            ->postJson('/api/tasks', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['title', 'assigned_to', 'corporate_id', 'priority_id']);
    }

    /** @test */
    public function it_can_show_a_task()
    {
        $task = Task::factory()->create([
            'assigned_to' => $this->assignedUser->id,
            'created_by' => $this->user->id,
            'corporate_id' => $this->corporate->id,
            'priority_id' => $this->priority->id,
        ]);

        $response = $this->actingAs($this->user)
            ->getJson("/api/tasks/{$task->id}");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'id' => $task->id,
                    'title' => $task->title,
                ]
            ]);
    }

    /** @test */
    public function it_can_update_a_task()
    {
        $task = Task::factory()->create([
            'assigned_to' => $this->assignedUser->id,
            'created_by' => $this->user->id,
            'corporate_id' => $this->corporate->id,
            'priority_id' => $this->priority->id,
        ]);

        $data = [
            'title' => 'Updated Task Title',
            'status' => 'in_progress',
        ];

        $response = $this->actingAs($this->user)
            ->putJson("/api/tasks/{$task->id}", $data);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Task updated successfully',
            ]);

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'title' => 'Updated Task Title',
            'status' => 'in_progress',
        ]);
    }

    /** @test */
    public function it_can_delete_a_task()
    {
        $task = Task::factory()->create([
            'assigned_to' => $this->assignedUser->id,
            'created_by' => $this->user->id,
            'corporate_id' => $this->corporate->id,
            'priority_id' => $this->priority->id,
        ]);

        $response = $this->actingAs($this->user)
            ->deleteJson("/api/tasks/{$task->id}");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Task deleted successfully',
            ]);

        $this->assertDatabaseMissing('tasks', ['id' => $task->id]);
    }

    /** @test */
    public function it_can_mark_task_as_completed()
    {
        $task = Task::factory()->create([
            'assigned_to' => $this->assignedUser->id,
            'created_by' => $this->user->id,
            'corporate_id' => $this->corporate->id,
            'priority_id' => $this->priority->id,
            'status' => 'in_progress',
        ]);

        $response = $this->actingAs($this->user)
            ->postJson("/api/tasks/{$task->id}/complete");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Task marked as completed',
            ]);

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'status' => 'completed',
        ]);

        $task->refresh();
        $this->assertNotNull($task->completed_at);
    }

    /** @test */
    public function it_can_get_subtasks()
    {
        $parentTask = Task::factory()->create([
            'assigned_to' => $this->assignedUser->id,
            'created_by' => $this->user->id,
            'corporate_id' => $this->corporate->id,
            'priority_id' => $this->priority->id,
        ]);

        Task::factory()->count(3)->create([
            'parent_id' => $parentTask->id,
            'assigned_to' => $this->assignedUser->id,
            'created_by' => $this->user->id,
            'corporate_id' => $this->corporate->id,
            'priority_id' => $this->priority->id,
        ]);

        $response = $this->actingAs($this->user)
            ->getJson("/api/tasks/{$parentTask->id}/subtasks");

        $response->assertStatus(200)
            ->assertJsonCount(3, 'data');
    }

    /** @test */
    public function it_can_filter_tasks_by_status()
    {
        Task::factory()->create([
            'status' => 'completed',
            'assigned_to' => $this->assignedUser->id,
            'created_by' => $this->user->id,
            'corporate_id' => $this->corporate->id,
            'priority_id' => $this->priority->id,
        ]);

        Task::factory()->create([
            'status' => 'pending',
            'assigned_to' => $this->assignedUser->id,
            'created_by' => $this->user->id,
            'corporate_id' => $this->corporate->id,
            'priority_id' => $this->priority->id,
        ]);

        $response = $this->actingAs($this->user)
            ->getJson('/api/tasks?status=completed');

        $response->assertStatus(200);
        
        $tasks = $response->json('data.data');
        foreach ($tasks as $task) {
            $this->assertEquals('completed', $task['status']);
        }
    }

    /** @test */
    public function guest_cannot_access_tasks()
    {
        $response = $this->getJson('/api/tasks');
        $response->assertStatus(401);
    }
}