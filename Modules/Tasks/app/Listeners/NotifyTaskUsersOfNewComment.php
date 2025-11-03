<?php

namespace Modules\Tasks\Listeners;

use Modules\Tasks\Events\TaskCommentCreated;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Log;
use Modules\Tasks\Notifications\TaskCommentNotification;
use App\Models\User;

class NotifyTaskUsersOfNewComment
{
    public function handle(TaskCommentCreated $event): void
    {
        $comment = $event->comment;

        $task = $comment->task()->with([
            'assignedUsers',
            'groups.users',
            'creator'
        ])->first();

        if (!$task) {
            Log::warning("⚠️ Task not found for comment ID {$comment->id}");
            return;
        }

        $usersToNotify = collect();

        // 🧩 If visibility is corporate → notify all corporate users
        if ($task->visibility === 'corporate' && $task->corporate_id) {
            $corporateUsers = User::where('corporate_id', $task->corporate_id)->get();
            $usersToNotify = $usersToNotify->merge($corporateUsers);
            Log::info("🏢 Corporate visibility — notifying all corporate users for task #{$task->id}");
        } else {
            // Default behavior
            $usersToNotify = $usersToNotify->merge($task->assignedUsers);

            foreach ($task->groups as $group) {
                $usersToNotify = $usersToNotify->merge($group->users);
            }
        }

        // Exclude the comment creator and the task creator
        $usersToNotify = $usersToNotify
            ->unique('id')
            ->reject(fn($user) =>
                $user->id === $comment->user_id ||
                $user->id === $task->created_by
            )
            ->values();

        if ($usersToNotify->isEmpty()) {
            Log::info("ℹ️ No users to notify for task #{$task->id}");
            return;
        }

        Notification::send($usersToNotify, new TaskCommentNotification($comment));

        Log::info("📢 Comment on Task #{$task->id} notified users: [" . $usersToNotify->pluck('id')->implode(', ') . "]");
    }
}
