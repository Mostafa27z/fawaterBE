<?php

namespace Modules\Tasks\Listeners;

use Modules\Tasks\Events\TaskUpdated;
use Modules\Tasks\Notifications\TaskUpdatedNotification;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Log;
use App\Models\User;

class SendTaskUpdatedNotification
{
    public function handle(TaskUpdated $event): void
    {
        $task = $event->task;
        $task->load(['assignedUsers', 'groups.users', 'creator']);

        $usersToNotify = collect();

        switch ($task->visibility) {
            case 'corporate':
                $usersToNotify = User::where('corporate_id', $task->corporate_id)->get();
                Log::info("🏢 TaskUpdated — notifying all corporate users for task #{$task->id}");
                break;

            case 'group':
                foreach ($task->groups as $group) {
                    $usersToNotify = $usersToNotify->merge($group->users);
                }
                Log::info("👥 TaskUpdated — notifying group users for task #{$task->id}");
                break;

            default:
                $usersToNotify = $task->assignedUsers;
                Log::info("🔒 TaskUpdated — notifying assigned users for task #{$task->id}");
                break;
        }

        $usersToNotify = $usersToNotify
            ->unique('id')
            ->reject(fn($u) => $u->id === $task->created_by)
            ->values();

        if ($usersToNotify->isNotEmpty()) {
            Notification::send($usersToNotify, new TaskUpdatedNotification($task));
            Log::info("📢 TaskUpdated notified users: [" . $usersToNotify->pluck('id')->implode(', ') . "]");
        } else {
            Log::info("ℹ️ No users to notify for task update #{$task->id}");
        }
    }
}
