<?php

namespace Modules\Tasks\Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Modules\Tasks\Models\Task;
use Modules\Tasks\Models\TaskGroup;
use Modules\Tasks\Models\Group;
use Modules\Tasks\Models\TaskPriority;
use Modules\Auth\Models\Role;
use App\Models\User;

class TaskGroupTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected $corporateUser;
    protected $normalUser;
    protected $task;

    protected function setUp(): void
    {
        parent::setUp();

        // 🧱 Create roles
        Role::factory()->create(['name' => 'corporate']);
        Role::factory()->create(['name' => 'moderator']);

        // 👤 Corporate user (authorized)
        $this->corporateUser = User::factory()->create([
            'name' => 'Corporate User',
            'email' => 'corporate@test.com',
        ]);
        $this->corporateUser->assignRole('corporate');

        // 🚫 Normal user (unauthorized)
        $this->normalUser = User::factory()->create([
            'name' => 'Normal User',
            'email' => 'user@test.com',
        ]);
        $this->normalUser->assignRole('moderator');

        // 📋 Create a task setup
        $priority = TaskPriority::factory()->create();
        $assignedUser = User::factory()->create();

        $this->task = Task::factory()->create([
            'assigned_to' => $assignedUser->id,
            'created_by' => $this->corporateUser->id,
            'corporate_id' => $this->corporateUser->id,
            'priority_id' => $priority->id,
        ]);
    }

    /** @test */
    public function corporate_user_can_list_task_groups()
    {
        $groups = Group::factory()->count(3)->create([
            'corporate_id' => $this->corporateUser->id,
            'created_by' => $this->corporateUser->id,
        ]);

        foreach ($groups as $group) {
            TaskGroup::create([
                'task_id' => $this->task->id,
                'group_id' => $group->id,
            ]);
        }

        $response = $this->actingAs($this->corporateUser)
            ->getJson("/api/tasks/{$this->task->id}/groups");

        $response->assertStatus(200)
            ->assertJsonCount(3, 'data');
    }

    /** @test */
    public function corporate_user_can_assign_group_to_task()
    {
        $group = Group::factory()->create([
            'corporate_id' => $this->corporateUser->id,
            'created_by' => $this->corporateUser->id,
        ]);

        $response = $this->actingAs($this->corporateUser)
            ->postJson("/api/tasks/{$this->task->id}/groups", [
                'group_id' => $group->id,
            ]);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'message' => 'Group assigned to task successfully',
            ]);

        $this->assertDatabaseHas('task_groups', [
            'task_id' => $this->task->id,
            'group_id' => $group->id,
        ]);
    }

    /** @test */
    public function it_cannot_assign_same_group_twice()
    {
        $group = Group::factory()->create([
            'corporate_id' => $this->corporateUser->id,
            'created_by' => $this->corporateUser->id,
        ]);

        TaskGroup::create([
            'task_id' => $this->task->id,
            'group_id' => $group->id,
        ]);

        $response = $this->actingAs($this->corporateUser)
            ->postJson("/api/tasks/{$this->task->id}/groups", [
                'group_id' => $group->id,
            ]);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'message' => 'Group is already assigned to this task',
            ]);
    }

    /** @test */
    public function it_requires_group_id_to_assign()
    {
        $response = $this->actingAs($this->corporateUser)
            ->postJson("/api/tasks/{$this->task->id}/groups", []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['group_id']);
    }

    /** @test */
    public function corporate_user_can_remove_group_assignment()
    {
        $group = Group::factory()->create([
            'corporate_id' => $this->corporateUser->id,
            'created_by' => $this->corporateUser->id,
        ]);

        $taskGroup = TaskGroup::create([
            'task_id' => $this->task->id,
            'group_id' => $group->id,
        ]);

        $response = $this->actingAs($this->corporateUser)
            ->deleteJson("/api/tasks/{$this->task->id}/groups/{$taskGroup->id}");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Group unassigned from task successfully',
            ]);

        $this->assertDatabaseMissing('task_groups', [
            'id' => $taskGroup->id,
        ]);
    }

    /** @test */
    public function corporate_user_can_bulk_assign_groups()
    {
        $groups = Group::factory()->count(3)->create([
            'corporate_id' => $this->corporateUser->id,
            'created_by' => $this->corporateUser->id,
        ]);

        $response = $this->actingAs($this->corporateUser)
            ->postJson("/api/tasks/{$this->task->id}/groups/bulk", [
                'group_ids' => $groups->pluck('id')->toArray(),
            ]);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'message' => 'Groups assigned to task successfully',
            ]);

        foreach ($groups as $group) {
            $this->assertDatabaseHas('task_groups', [
                'task_id' => $this->task->id,
                'group_id' => $group->id,
            ]);
        }
    }

    /** @test */
    public function guest_cannot_access_task_groups()
    {
        $response = $this->getJson("/api/tasks/{$this->task->id}/groups");
        $response->assertStatus(401);
    }

    /** @test */
    public function non_corporate_user_cannot_access_task_group_routes()
    {
        $response = $this->actingAs($this->normalUser)
            ->getJson("/api/tasks/{$this->task->id}/groups");

        $response->assertStatus(403); // forbidden by 'role:corporate' middleware
    }
}
