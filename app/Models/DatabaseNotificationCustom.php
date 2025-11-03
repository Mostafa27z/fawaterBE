<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Notifications\DatabaseNotification as BaseDatabaseNotification;

class DatabaseNotificationCustom extends BaseDatabaseNotification
{
    use HasFactory;

    protected static function newFactory()
    {
        return \Database\Factories\DatabaseNotificationFactory::new();
    }
}
