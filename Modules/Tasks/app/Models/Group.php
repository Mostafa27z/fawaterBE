<?php

namespace Modules\Tasks\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\User;

class Group extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'corporate_id',
        'created_by',
        'description',
    ];

    // Relationships
    public function corporate()
    {
        return $this->belongsTo(User::class, 'corporate_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function users()
    {
        return $this->belongsToMany(User::class, 'group_user')
                    ->using(GroupUser::class) // Use custom pivot model
                    ->withPivot('role')
                    ->withTimestamps();
    }

    public function tasks()
    {
        return $this->belongsToMany(Task::class, 'task_groups');
    }

    // Helper methods
    public function addUser(User $user, string $role = GroupUser::ROLE_MEMBER)
    {
        return $this->users()->attach($user->id, ['role' => $role]);
    }

    public function removeUser(User $user)
    {
        return $this->users()->detach($user->id);
    }

    public function updateUserRole(User $user, string $role)
    {
        return $this->users()->updateExistingPivot($user->id, ['role' => $role]);
    }
    protected static function newFactory()
    {
        return \Modules\Tasks\Database\Factories\GroupFactory::new();
    }
}