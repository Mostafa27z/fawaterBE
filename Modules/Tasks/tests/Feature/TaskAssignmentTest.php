<?php

namespace Modules\Tasks\Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Modules\Tasks\Models\Task;
use Modules\Tasks\Models\TaskAssignment;
use Modules\Tasks\Models\TaskPriority;
use App\Models\User;

class TaskAssignmentTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected $user;
    protected $task;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $corporate = User::factory()->create();
        $assignedUser = User::factory()->create();
        $priority = TaskPriority::factory()->create();

        $this->task = Task::factory()->create([
            'assigned_to' => $assignedUser->id,
            'created_by' => $this->user->id,
            'corporate_id' => $corporate->id,
            'priority_id' => $priority->id,
        ]);
    }

    /** @test */
    public function it_can_list_task_assignments()
    {
        $users = User::factory()->count(3)->create();
        foreach ($users as $user) {
            TaskAssignment::create([
                'task_id' => $this->task->id,
                'user_id' => $user->id,
            ]);
        }

        $response = $this->actingAs($this->user)
            ->getJson("/api/tasks/{$this->task->id}/assignments");

        $response->assertStatus(200)
            ->assertJsonCount(3, 'data');
    }

    /** @test */
    public function it_can_assign_user_to_task()
    {
        $newUser = User::factory()->create();

        $response = $this->actingAs($this->user)
            ->postJson("/api/tasks/{$this->task->id}/assignments", [
                'user_id' => $newUser->id,
            ]);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'message' => 'User assigned to task successfully',
            ]);

        $this->assertDatabaseHas('task_assignments', [
            'task_id' => $this->task->id,
            'user_id' => $newUser->id,
        ]);
    }

    /** @test */
    public function it_cannot_assign_same_user_twice()
    {
        $newUser = User::factory()->create();

        TaskAssignment::create([
            'task_id' => $this->task->id,
            'user_id' => $newUser->id,
        ]);

        $response = $this->actingAs($this->user)
            ->postJson("/api/tasks/{$this->task->id}/assignments", [
                'user_id' => $newUser->id,
            ]);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'message' => 'User is already assigned to this task',
            ]);
    }

    /** @test */
    public function it_requires_user_id_to_assign()
    {
        $response = $this->actingAs($this->user)
            ->postJson("/api/tasks/{$this->task->id}/assignments", []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['user_id']);
    }

    /** @test */
    public function it_can_remove_user_assignment()
    {
        $newUser = User::factory()->create();
        $assignment = TaskAssignment::create([
            'task_id' => $this->task->id,
            'user_id' => $newUser->id,
        ]);

        $response = $this->actingAs($this->user)
            ->deleteJson("/api/tasks/{$this->task->id}/assignments/{$assignment->id}");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'User unassigned from task successfully',
            ]);

        $this->assertDatabaseMissing('task_assignments', [
            'id' => $assignment->id,
        ]);
    }

    /** @test */
    public function it_can_bulk_assign_users()
    {
        $users = User::factory()->count(3)->create();

        $response = $this->actingAs($this->user)
            ->postJson("/api/tasks/{$this->task->id}/assignments/bulk", [
                'user_ids' => $users->pluck('id')->toArray(),
            ]);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'message' => 'Users assigned to task successfully',
            ]);

        foreach ($users as $user) {
            $this->assertDatabaseHas('task_assignments', [
                'task_id' => $this->task->id,
                'user_id' => $user->id,
            ]);
        }
    }

    /** @test */
    public function guest_cannot_access_task_assignments()
    {
        $response = $this->getJson("/api/tasks/{$this->task->id}/assignments");
        $response->assertStatus(401);
    }
}