<?php

namespace Modules\Tasks\Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Modules\Tasks\Models\Task;
use Modules\Tasks\Models\TaskComment;
use Modules\Tasks\Events\TaskCommentCreated;
use Modules\Tasks\Models\TaskPriority;
use App\Models\User;

class TaskCommentEventTest extends TestCase
{
    use RefreshDatabase;

    protected $user;
    protected $task;
    protected $priority;

    protected function setUp(): void
    {
        parent::setUp();

        // ✅ Run default migrations (users table, etc.)
        $this->artisan('migrate');

        // ✅ Seed required data
        $this->user = User::factory()->create();
        $this->priority = TaskPriority::factory()->create();

        // ✅ Create a task to attach comments to
        $this->task = Task::factory()->create([
            'created_by' => $this->user->id,
            'assigned_to' => $this->user->id,
            'corporate_id' => $this->user->id,
            'priority_id' => $this->priority->id,
        ]);
    }

    /** @test */
    public function it_dispatches_event_when_comment_is_created()
    {
        Event::fake();

        // Act: create comment via HTTP API
        $response = $this->actingAs($this->user)->postJson(
            "/api/tasks/{$this->task->id}/comments",
            ['comment' => 'This is a new test comment']
        );

        // Assert: API success
        $response->assertStatus(201)
                 ->assertJson([
                     'success' => true,
                     'message' => 'Comment added successfully',
                 ]);

        // Assert: event dispatched
        Event::assertDispatched(TaskCommentCreated::class, function ($event) {
            return $event->comment instanceof TaskComment &&
                   $event->comment->task_id === $this->task->id &&
                   $event->comment->user_id === $this->user->id;
        });
    }
}
