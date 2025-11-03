<?php

namespace Modules\Tasks\Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Modules\Tasks\Models\Task;
use Modules\Tasks\Models\TaskPriority;
use Modules\Tasks\Models\TaskAssignment;
use App\Models\User;

class TaskTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected $corporateUser;
    protected $normalUser;
    protected $assignedUser;
    protected $corporate;
    protected $priority;

    protected function setUp(): void
    {
        parent::setUp();

        // 🧱 Create roles using Spatie model factory
        \Modules\Auth\Models\Role::factory()->create(['name' => 'corporate']);
        \Modules\Auth\Models\Role::factory()->create(['name' => 'moderator']);

        // 👤 Corporate user (authorized)
        $this->corporateUser = User::factory()->create([
            'name' => 'Corporate User',
            'email' => 'corporate@test.com',
        ]);
        $this->corporateUser->assignRole('corporate');

        // 🚫 Normal user (not authorized)
        $this->normalUser = User::factory()->create([
            'name' => 'Normal User',
            'email' => 'user@test.com',
        ]);
        $this->normalUser->assignRole('moderator');

        // Additional users for task assignments
        $this->assignedUser = User::factory()->create();
        $this->assignedUser->assignRole('corporate');
        
        $this->corporate = User::factory()->create();
        $this->corporate->assignRole('corporate');
        
        $this->priority = TaskPriority::factory()->create();
    }

    /** @test */
    public function it_can_list_all_tasks()
    {
        Task::factory()->count(3)->create([
            'assigned_to' => $this->assignedUser->id,
            'created_by' => $this->corporateUser->id,
            'corporate_id' => $this->corporate->id,
            'priority_id' => $this->priority->id,
        ]);

        $response = $this->actingAs($this->corporateUser)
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

        $response = $this->actingAs($this->corporateUser)
            ->postJson('/api/tasks', $data);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'message' => 'Task created successfully',
            ]);

        $this->assertDatabaseHas('tasks', [
            'title' => 'New Task',
            'created_by' => $this->corporateUser->id,
        ]);
    }

    /** @test */
    public function it_requires_required_fields_to_create_task()
    {
        $response = $this->actingAs($this->corporateUser)
            ->postJson('/api/tasks', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['title', 'corporate_id', 'priority_id']);
    }

    /** @test */
    public function it_can_show_a_task()
    {
        $task = Task::factory()->create([
            'assigned_to' => $this->assignedUser->id,
            'created_by' => $this->corporateUser->id,
            'corporate_id' => $this->corporate->id,
            'priority_id' => $this->priority->id,
        ]);

        $response = $this->actingAs($this->corporateUser)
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
            'created_by' => $this->corporateUser->id,
            'corporate_id' => $this->corporate->id,
            'priority_id' => $this->priority->id,
        ]);

        $data = [
            'title' => 'Updated Task Title',
            'status' => 'in_progress',
        ];

        $response = $this->actingAs($this->corporateUser)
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
            'created_by' => $this->corporateUser->id,
            'corporate_id' => $this->corporate->id,
            'priority_id' => $this->priority->id,
        ]);

        $response = $this->actingAs($this->corporateUser)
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
            'created_by' => $this->corporateUser->id,
            'corporate_id' => $this->corporate->id,
            'priority_id' => $this->priority->id,
            'status' => 'in_progress',
        ]);

        $response = $this->actingAs($this->corporateUser)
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
            'created_by' => $this->corporateUser->id,
            'corporate_id' => $this->corporate->id,
            'priority_id' => $this->priority->id,
        ]);

        Task::factory()->count(3)->create([
            'parent_id' => $parentTask->id,
            'assigned_to' => $this->assignedUser->id,
            'created_by' => $this->corporateUser->id,
            'corporate_id' => $this->corporate->id,
            'priority_id' => $this->priority->id,
        ]);

        $response = $this->actingAs($this->corporateUser)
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
            'created_by' => $this->corporateUser->id,
            'corporate_id' => $this->corporate->id,
            'priority_id' => $this->priority->id,
        ]);

        Task::factory()->create([
            'status' => 'pending',
            'assigned_to' => $this->assignedUser->id,
            'created_by' => $this->corporateUser->id,
            'corporate_id' => $this->corporate->id,
            'priority_id' => $this->priority->id,
        ]);

        $response = $this->actingAs($this->corporateUser)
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

    /** @test */
    public function non_corporate_user_cannot_access_tasks()
    {
        $response = $this->actingAs($this->normalUser)
            ->getJson('/api/tasks');
        
        $response->assertStatus(403);
    }

    /** @test */
    public function non_corporate_user_cannot_create_tasks()
    {
        $data = [
            'title' => 'Unauthorized Task',
            'description' => 'Should not be created',
            'assigned_to' => $this->assignedUser->id,
            'corporate_id' => $this->corporate->id,
            'status' => 'pending',
            'visibility' => 'private',
            'priority_id' => $this->priority->id,
            'due_date' => now()->addDays(7)->format('Y-m-d'),
        ];

        $response = $this->actingAs($this->normalUser)
            ->postJson('/api/tasks', $data);

        $response->assertStatus(403);
    }

    /** @test */
    public function it_can_filter_and_search_my_tasks()
    {
        // Create tasks for the current user using task_assignments
        $matchingTask = Task::factory()->create([
            'title' => 'Important Report',
            'description' => 'Prepare the annual report',
            'created_by' => $this->corporateUser->id,
            'priority_id' => $this->priority->id,
            'status' => 'pending',
            'corporate_id' => $this->corporate->id,
        ]);
        
        // Assign task to user via task_assignments
        TaskAssignment::create([
            'task_id' => $matchingTask->id,
            'user_id' => $this->corporateUser->id,
        ]);

        $nonMatchingTask = Task::factory()->create([
            'title' => 'Random Task',
            'description' => 'Not related',
            'created_by' => $this->corporateUser->id,
            'priority_id' => $this->priority->id,
            'status' => 'completed',
            'corporate_id' => $this->corporate->id,
        ]);
        
        // Assign task to user via task_assignments
        TaskAssignment::create([
            'task_id' => $nonMatchingTask->id,
            'user_id' => $this->corporateUser->id,
        ]);

        // ✅ Test search filter
        $response = $this->actingAs($this->corporateUser)
            ->getJson('/api/tasks/mytasks?search=Report');

        $response->assertStatus(200);
        $response->assertJsonPath('data.data.0.title', $matchingTask->title);

        // ✅ Test status filter
        $response = $this->actingAs($this->corporateUser)
            ->getJson('/api/tasks/mytasks?status=pending');

        $response->assertStatus(200);
        $tasks = $response->json('data.data');
        $this->assertNotEmpty($tasks);

        foreach ($tasks as $task) {
            $this->assertEquals('pending', $task['status']);
        }

        // ✅ Test priority filter
        $response = $this->actingAs($this->corporateUser)
            ->getJson("/api/tasks/mytasks?priority_id={$this->priority->id}");

        $response->assertStatus(200);
        $response->assertJsonStructure(['data' => ['data' => [['id', 'title', 'priority_id']]]]);
    }

    /** @test */
    public function it_can_get_my_tasks()
    {
        // Create a task assigned to another user
        $task = Task::factory()->create([
            'created_by' => $this->corporateUser->id,
            'corporate_id' => $this->corporate->id,
            'priority_id' => $this->priority->id,
        ]);

        // Assign to another user as primary assignee
        TaskAssignment::create([
            'user_id' => $this->assignedUser->id,
            'task_id' => $task->id,
        ]);

        // Give visibility to the logged-in user through assignment
        TaskAssignment::create([
            'user_id' => $this->corporateUser->id,
            'task_id' => $task->id,
        ]);

        // Request the endpoint as the logged-in user
        $response = $this->actingAs($this->corporateUser)
            ->getJson('/api/tasks/mytasks');

        $response->assertStatus(200);

        $tasks = $response->json('data.data');

        // Ensure tasks exist
        $this->assertNotEmpty($tasks, 'Expected at least one visible task for the user.');

        // Extract task IDs from response
        $taskIds = collect($tasks)->pluck('id')->toArray();

        // ✅ Ensure the created task is among the visible ones
        $this->assertContains(
            $task->id,
            $taskIds,
            'The task assigned to multiple users through TaskAssignment should be visible.'
        );

        // ✅ Ensure structure of assigned_users is array with correct keys
        foreach ($tasks as $taskData) {
            $this->assertIsArray($taskData['assigned_users']);
            
            // Check that each assigned user has the correct structure
            foreach ($taskData['assigned_users'] as $assignedUser) {
                $this->assertArrayHasKey('id', $assignedUser);
                $this->assertArrayHasKey('name', $assignedUser);
            }
        }
    }

    /** @test */
    public function it_shows_corporate_tasks_to_user_in_same_corporate()
    {
        // Ensure the current user has a corporate_id
        $this->corporateUser->update(['corporate_id' => $this->corporate->id]);
        
        // Create another user in the same corporate
        $corporateUserInSameCorp = User::factory()->create([
            'corporate_id' => $this->corporate->id,
        ]);
        $corporateUserInSameCorp->assignRole('corporate');

        // Create a corporate task (not assigned to current user)
        $corporateTask = Task::factory()->create([
            'title' => 'Corporate Wide Task',
            'visibility' => 'corporate',
            'created_by' => $corporateUserInSameCorp->id,
            'corporate_id' => $this->corporate->id,
            'priority_id' => $this->priority->id,
            'parent_id' => null,
        ]);

        // Request my tasks
        $response = $this->actingAs($this->corporateUser)
            ->getJson('/api/tasks/mytasks');

        $response->assertStatus(200);

        $tasks = $response->json('data.data');
        $taskIds = collect($tasks)->pluck('id')->toArray();

        // ✅ Corporate task should be visible
        $this->assertContains(
            $corporateTask->id,
            $taskIds,
            'Corporate tasks should be visible to users in the same corporate.'
        );
    }

    /** @test */
    public function it_shows_tasks_created_by_user()
    {
        // Create a task created by the user but not assigned to them
        $createdTask = Task::factory()->create([
            'title' => 'Task I Created',
            'created_by' => $this->corporateUser->id,
            'corporate_id' => $this->corporate->id,
            'priority_id' => $this->priority->id,
        ]);

        // Assign to someone else
        TaskAssignment::create([
            'user_id' => $this->assignedUser->id,
            'task_id' => $createdTask->id,
        ]);

        // Request my tasks
        $response = $this->actingAs($this->corporateUser)
            ->getJson('/api/tasks/mytasks');

        $response->assertStatus(200);

        $tasks = $response->json('data.data');
        $taskIds = collect($tasks)->pluck('id')->toArray();

        // ✅ Task created by user should be visible
        $this->assertContains(
            $createdTask->id,
            $taskIds,
            'Tasks created by the user should always be visible.'
        );
    }
}