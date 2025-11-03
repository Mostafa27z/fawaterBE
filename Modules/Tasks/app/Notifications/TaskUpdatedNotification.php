<?php

namespace Modules\Tasks\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use Modules\Tasks\Models\Task;

class TaskUpdatedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public $task;

    public function __construct(Task $task)
    {
        $this->task = $task;
    }

    public function via($notifiable)
    {
        return ['database'];
    }

    public function toDatabase($notifiable)
    {
        return [
            'type'        => 'task_updated',
            'task_id'     => $this->task->id,
            'title'       => $this->task->title,
            'updated_by'  => $this->task->creator->only(['id', 'name', 'email']),
            'updated_at'  => now(),
        ];
    }
}
