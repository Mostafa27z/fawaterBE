<?php

namespace Modules\Tasks\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class TaskPriority extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'level',
    ];

    protected $casts = [
        'level' => 'integer',
    ];

    // Relationships
    public function tasks()
    {
        return $this->hasMany(Task::class, 'priority_id');
    }
    protected static function newFactory()
    {
        return \Modules\Tasks\Database\Factories\TaskPriorityFactory::new();
    }
}