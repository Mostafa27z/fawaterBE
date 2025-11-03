<?php

namespace Modules\Tasks\Providers;

use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

class EventServiceProvider extends ServiceProvider
{
    /**
     * The event handler mappings for the application.
     *
     * @var array<string, array<int, string>>
     */
    protected $listen = [
        \Modules\Tasks\Events\TaskCreated::class => [
            \Modules\Tasks\Listeners\SendTaskCreatedNotification::class,
        ],
        \Modules\Tasks\Events\TaskUpdated::class => [
            \Modules\Tasks\Listeners\SendTaskUpdatedNotification::class,
        ],
        \Modules\Tasks\Events\TaskCommentCreated::class => [
            \Modules\Tasks\Listeners\NotifyTaskUsersOfNewComment::class,
        ],
         
    ];


    /**
     * Indicates if events should be discovered.
     *
     * @var bool
     */
    protected static $shouldDiscoverEvents = true;

    /**
     * Configure the proper event listeners for email verification.
     */
    protected function configureEmailVerification(): void {}
}
