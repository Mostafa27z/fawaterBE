<?php

namespace Modules\Tasks\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;
use Modules\Tasks\Models\TaskComment;

class TaskCommentNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public $comment;

    public function __construct(TaskComment $comment)
    {
        $this->comment = $comment;
    }

    /**
     * Send only through database channel.
     */
    public function via($notifiable)
    {
        return ['database'];
    }

    /**
     * Store notification data in the database.
     */
    public function toDatabase($notifiable)
    {
        $task = $this->comment->task;

        // Logging for debugging
        Log::info("🗨️ TaskCommentNotification stored for user #{$notifiable->id} on task #{$task->id}");

        return [
            'task_id'      => $task->id,
            'task_title'   => $task->title,
            'comment_id'   => $this->comment->id,
            'comment'      => $this->comment->comment,
            'commented_by' => $this->comment->user->only(['id', 'name', 'email']),
            'created_at'   => now(),
        ];
    }
}
