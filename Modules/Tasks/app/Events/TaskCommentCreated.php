<?php

namespace Modules\Tasks\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

use Modules\Tasks\Models\TaskComment;

class TaskCommentCreated
{
    use Dispatchable, SerializesModels;

    public $comment;

    public function __construct(TaskComment $comment)
    {
        $this->comment = $comment;
    }
}