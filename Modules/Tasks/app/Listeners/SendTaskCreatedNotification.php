<?php

namespace Modules\Tasks\Listeners;

use Modules\Tasks\Events\TaskCreated;
use Modules\Tasks\Notifications\TaskCreatedNotification;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Log;
use App\Models\User;

class SendTaskCreatedNotification
{
    public function handle(TaskCreated $event): void
    {
        $task = $event->task;
        $task->load(['assignedUsers', 'groups.users', 'creator']);

        $usersToNotify = collect();

        switch ($task->visibility) {
            case 'corporate':
                $usersToNotify = User::where('corporate_id', $task->corporate_id)->get();
                Log::info("🏢 TaskCreated — notifying all corporate users for task #{$task->id}");
                break;

            case 'group':
                foreach ($task->groups as $group) {
                    $usersToNotify = $usersToNotify->merge($group->users);
                }
                Log::info("👥 TaskCreated — notifying group users for task #{$task->id}");
                break;

            default:
                $usersToNotify = $task->assignedUsers;
                Log::info("🔒 TaskCreated — notifying assigned users for task #{$task->id}");
                break;
        }

        $usersToNotify = $usersToNotify
            ->unique('id')
            ->reject(fn($u) => $u->id === $task->created_by)
            ->values();

        if ($usersToNotify->isNotEmpty()) {
            Notification::send($usersToNotify, new TaskCreatedNotification($task));
            Log::info("📢 TaskCreated notified users: [" . $usersToNotify->pluck('id')->implode(', ') . "]");
        } else {
            Log::info("ℹ️ No users to notify for task creation #{$task->id}");
        }
    }
}
