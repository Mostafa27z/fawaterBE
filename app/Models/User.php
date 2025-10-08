<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Modules\Auth\Models\Role;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'corporate_id',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * The roles that belong to the user.
     */
    public function roles()
    {
        return $this->belongsToMany(Role::class, 'role_user', 'user_id', 'role_id');
    }

    /**
     * Check if user has a specific role
     *
     * @param string $roleName
     * @return bool
     */
    public function hasRole(string $roleName): bool
    {
        // Eager load roles if not already loaded to avoid N+1 queries
        if (!$this->relationLoaded('roles')) {
            $this->load('roles');
        }

        return $this->roles->contains(function ($role) use ($roleName) {
            return strcasecmp($role->name, $roleName) === 0;
        });
    }

    /**
     * Check if user has any of the given roles
     *
     * @param array $roleNames
     * @return bool
     */
    public function hasAnyRole(array $roleNames): bool
    {
        if (!$this->relationLoaded('roles')) {
            $this->load('roles');
        }

        $roleNamesLower = array_map('strtolower', $roleNames);
        
        return $this->roles->contains(function ($role) use ($roleNamesLower) {
            return in_array(strtolower($role->name), $roleNamesLower, true);
        });
    }

    /**
     * Check if user has all of the given roles
     *
     * @param array $roleNames
     * @return bool
     */
    public function hasAllRoles(array $roleNames): bool
    {
        if (!$this->relationLoaded('roles')) {
            $this->load('roles');
        }

        $userRoles = $this->roles->pluck('name')->map(fn($n) => strtolower($n))->toArray();
        $requiredRoles = array_map('strtolower', $roleNames);

        foreach ($requiredRoles as $role) {
            if (!in_array($role, $userRoles, true)) {
                return false;
            }
        }

        return true;
    }
     public function corporate()
    {
        return $this->belongsTo(User::class, 'corporate_id');
    }

    /**
     * The users that belong to this corporate account.
     */
    public function corporateMembers()
    {
        return $this->hasMany(User::class, 'corporate_id');
    }

    /**
     * Check if the user's linked corporate has the 'corporate' role.
     */
    public function corporateIsValid(): bool
    {
        return $this->corporate && $this->corporate->hasRole('corporate');
    }
}