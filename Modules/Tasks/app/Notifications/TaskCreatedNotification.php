<?php

namespace Modules\Tasks\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use Modules\Tasks\Models\Task;

class TaskCreatedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public $task;

    public function __construct(Task $task)
    {
        $this->task = $task;
    }

    public function via($notifiable)
    {
        return ['database']; // store only in DB
    }

    public function toDatabase($notifiable)
    {
        return [
            'type'        => 'task_created',
            'task_id'     => $this->task->id,
            'title'       => $this->task->title,
            'description' => $this->task->description,
            'created_by'  => $this->task->creator->only(['id', 'name', 'email']),
            'created_at'  => now(),
        ];
    }
}
