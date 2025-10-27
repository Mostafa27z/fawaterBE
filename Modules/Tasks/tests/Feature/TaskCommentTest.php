<?php

namespace Modules\Tasks\Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Modules\Tasks\Models\Task;
use Modules\Tasks\Models\TaskComment;
use Modules\Tasks\Models\TaskPriority;
use App\Models\User;

class TaskCommentTest extends TestCase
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
    public function it_can_list_task_comments()
    {
        TaskComment::factory()->count(3)->create([
            'task_id' => $this->task->id,
            'user_id' => $this->user->id,
        ]);

        $response = $this->actingAs($this->user)
            ->getJson("/api/tasks/{$this->task->id}/comments");

        $response->assertStatus(200)
            ->assertJsonCount(3, 'data');
    }

    /** @test */
    public function it_can_create_a_comment()
    {
        $data = [
            'comment' => 'This is a test comment',
        ];

        $response = $this->actingAs($this->user)
            ->postJson("/api/tasks/{$this->task->id}/comments", $data);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'message' => 'Comment added successfully',
            ]);

        $this->assertDatabaseHas('task_comments', [
            'task_id' => $this->task->id,
            'user_id' => $this->user->id,
            'comment' => 'This is a test comment',
        ]);
    }

    /** @test */
    public function it_requires_comment_text()
    {
        $response = $this->actingAs($this->user)
            ->postJson("/api/tasks/{$this->task->id}/comments", []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['comment']);
    }

    /** @test */
    public function it_can_show_a_comment()
    {
        $comment = TaskComment::factory()->create([
            'task_id' => $this->task->id,
            'user_id' => $this->user->id,
        ]);

        $response = $this->actingAs($this->user)
            ->getJson("/api/tasks/{$this->task->id}/comments/{$comment->id}");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'id' => $comment->id,
                    'comment' => $comment->comment,
                ]
            ]);
    }

    /** @test */
    public function it_can_update_own_comment()
    {
        $comment = TaskComment::factory()->create([
            'task_id' => $this->task->id,
            'user_id' => $this->user->id,
        ]);

        $data = [
            'comment' => 'Updated comment text',
        ];

        $response = $this->actingAs($this->user)
            ->putJson("/api/tasks/{$this->task->id}/comments/{$comment->id}", $data);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Comment updated successfully',
            ]);

        $this->assertDatabaseHas('task_comments', [
            'id' => $comment->id,
            'comment' => 'Updated comment text',
        ]);
    }

    /** @test */
    public function it_cannot_update_other_users_comment()
    {
        $otherUser = User::factory()->create();
        $comment = TaskComment::factory()->create([
            'task_id' => $this->task->id,
            'user_id' => $otherUser->id,
        ]);

        $data = [
            'comment' => 'Trying to update',
        ];

        $response = $this->actingAs($this->user)
            ->putJson("/api/tasks/{$this->task->id}/comments/{$comment->id}", $data);

        $response->assertStatus(403)
            ->assertJson([
                'success' => false,
                'message' => 'Unauthorized to update this comment',
            ]);
    }

    /** @test */
    public function it_can_delete_own_comment()
    {
        $comment = TaskComment::factory()->create([
            'task_id' => $this->task->id,
            'user_id' => $this->user->id,
        ]);

        $response = $this->actingAs($this->user)
            ->deleteJson("/api/tasks/{$this->task->id}/comments/{$comment->id}");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Comment deleted successfully',
            ]);

        $this->assertDatabaseMissing('task_comments', [
            'id' => $comment->id,
        ]);
    }

    /** @test */
    public function it_cannot_delete_other_users_comment()
    {
        $otherUser = User::factory()->create();
        $comment = TaskComment::factory()->create([
            'task_id' => $this->task->id,
            'user_id' => $otherUser->id,
        ]);

        $response = $this->actingAs($this->user)
            ->deleteJson("/api/tasks/{$this->task->id}/comments/{$comment->id}");

        $response->assertStatus(403)
            ->assertJson([
                'success' => false,
                'message' => 'Unauthorized to delete this comment',
            ]);
    }

    /** @test */
    public function it_returns_404_for_comment_from_different_task()
    {
        $otherTask = Task::factory()->create([
            'assigned_to' => $this->user->id,
            'created_by' => $this->user->id,
            'corporate_id' => $this->user->id,
            'priority_id' => TaskPriority::factory()->create()->id,
        ]);

        $comment = TaskComment::factory()->create([
            'task_id' => $otherTask->id,
            'user_id' => $this->user->id,
        ]);

        $response = $this->actingAs($this->user)
            ->getJson("/api/tasks/{$this->task->id}/comments/{$comment->id}");

        $response->assertStatus(404)
            ->assertJson([
                'success' => false,
                'message' => 'Comment does not belong to this task',
            ]);
    }

    /** @test */
    public function guest_cannot_access_task_comments()
    {
        $response = $this->getJson("/api/tasks/{$this->task->id}/comments");
        $response->assertStatus(401);
    }
}