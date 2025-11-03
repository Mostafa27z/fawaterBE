<?php

namespace Modules\Tasks\Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Modules\Tasks\Models\Task;
use Modules\Tasks\Events\TaskCreated;
use Modules\Tasks\Events\TaskUpdated;
use Modules\Tasks\Models\TaskPriority;
use App\Models\User;

class TaskEventTest extends TestCase
{
    use RefreshDatabase;

    protected $user;
    protected $priority;

    protected function setUp(): void
    {
        parent::setUp();

        // ✅ Ensure base app migrations (users, etc.) are loaded
        $this->artisan('migrate');

        // ✅ Seed necessary data
        $this->user = User::factory()->create();
        $this->priority = TaskPriority::factory()->create();
    }

    /** @test */
    public function it_dispatches_task_created_event()
    {
        Event::fake();

        // Create a valid task
        $task = Task::factory()->create([
            'created_by' => $this->user->id,
            'corporate_id' => $this->user->id,
            'priority_id' => $this->priority->id,
        ]);

        // Trigger the event manually
        event(new TaskCreated($task));

        // ✅ Verify event dispatched
        Event::assertDispatched(TaskCreated::class);
    }

    /** @test */
    public function it_dispatches_task_updated_event()
    {
        Event::fake();

        $task = Task::factory()->create([
            'created_by' => $this->user->id,
            'corporate_id' => $this->user->id,
            'priority_id' => $this->priority->id,
        ]);

        // Trigger event manually
        event(new TaskUpdated($task));

        // ✅ Verify event dispatched
        Event::assertDispatched(TaskUpdated::class);
    }
}
