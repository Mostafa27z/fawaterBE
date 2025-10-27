<?php

namespace Modules\Tasks\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class TaskGroup extends Model
{
    use HasFactory;

    protected $fillable = [
        'task_id',
        'group_id',
    ];

    // Relationships
    public function task()
    {
        return $this->belongsTo(Task::class);
    }

    public function group()
    {
        return $this->belongsTo(Group::class);
    }
    protected static function newFactory()
    {
        return \Modules\Tasks\Database\Factories\TaskGroupFactory::new();
    }
}