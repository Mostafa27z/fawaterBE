<?php

namespace Modules\Auth\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use Modules\Auth\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Hash;

class RoleController extends Controller
{
    // Role hierarchy constants
    const ROLE_SUPER_ADMIN = 'super_admin';
    const ROLE_ADMIN = 'admin';
    const ROLE_CORPORATE = 'corporate';
    const ROLE_MODERATOR = 'moderator';

    /**
     * Check if user is super admin
     */
    protected function isSuperAdmin(User $user): bool
    {
        return $user->hasRole(self::ROLE_SUPER_ADMIN);
    }

    /**
     * Check if user is admin (not super admin)
     */
    protected function isAdmin(User $user): bool
    {
        return $user->hasRole(self::ROLE_ADMIN) && !$this->isSuperAdmin($user);
    }

    /**
     * Check if user has admin privileges (super admin or admin)
     */
    protected function hasAdminPrivileges(User $user): bool
    {
        return $this->isSuperAdmin($user) || $this->isAdmin($user);
    }

    /**
     * Get roles that current user can manage
     */
    protected function getManageableRoles(User $user): array
    {
        if ($this->isSuperAdmin($user)) {
            // Super admin can manage all roles
            return [self::ROLE_SUPER_ADMIN, self::ROLE_ADMIN, self::ROLE_CORPORATE, self::ROLE_MODERATOR];
        }

        if ($this->isAdmin($user)) {
            // Admin can only manage corporate and moderator roles
            return [self::ROLE_CORPORATE, self::ROLE_MODERATOR];
        }

        return [];
    }

    /**
     * Check if target user can be accessed by current user
     */
    protected function canAccessUser(User $currentUser, User $targetUser, bool $readOnly = false): bool
    {
        // Super admin can access everyone
        if ($this->isSuperAdmin($currentUser)) {
            return true;
        }

        // Admin cannot see super admins
        if ($this->isAdmin($currentUser)) {
            if ($this->isSuperAdmin($targetUser)) {
                return false;
            }

            // Admin can view other admins (read-only)
            if ($this->isAdmin($targetUser)) {
                return $readOnly; // Only read, no modifications
            }

            // Admin can access corporate and moderator users
            return true;
        }

        return false;
    }

    /**
     * Filter users based on current user's permissions
     */
    protected function filterUsers(User $currentUser, $users)
    {
        if ($this->isSuperAdmin($currentUser)) {
            // Super admin sees everyone
            return $users;
        }

        if ($this->isAdmin($currentUser)) {
            // Admin cannot see super admins
            return $users->filter(function ($user) {
                return !$this->isSuperAdmin($user);
            })->values();
        }

        return collect([]);
    }

    public function index(Request $request)
{
    $currentUser = $request->user();

    if (!$this->hasAdminPrivileges($currentUser)) {
        abort(403, 'Access denied. Admins only.');
    }

    // Get query parameters
    $search = $request->input('search');       // for name or email
    $role = $request->input('role');           // specific role filter
    $perPage = $request->input('per_page', 10); // default 10 items per page

    // Start query with relationships
    $query = User::with('roles');

    // Apply search filter (by name or email)
    if ($search) {
        $query->where(function ($q) use ($search) {
            $q->where('name', 'like', "%{$search}%")
              ->orWhere('email', 'like', "%{$search}%");
        });
    }

    // Apply role filter
    if ($role) {
        $query->whereHas('roles', function ($q) use ($role) {
            $q->where('name', $role);
        });
    }

    // Execute query with pagination
    $users = $query->paginate($perPage);

    // Filter users according to current user's privileges
    $filteredUsers = $this->filterUsers($currentUser, collect($users->items()));


    // Return paginated response (with metadata)
    return response()->json([
        'data' => $filteredUsers,
        'meta' => [
            'current_page' => $users->currentPage(),
            'per_page' => $users->perPage(),
            'total' => $users->total(),
            'last_page' => $users->lastPage(),
        ]
    ]);
}


    public function show(Request $request, $id)
    {
        $currentUser = $request->user();

        if (!$this->hasAdminPrivileges($currentUser)) {
            abort(403, 'Access denied. Admins only.');
        }

        $user = User::with('roles')->findOrFail($id);

        if (!$this->canAccessUser($currentUser, $user, true)) {
            abort(403, 'You do not have permission to view this user.');
        }

        return response()->json($user);
    }
 // 🆕 CREATE USER
    public function store(Request $request)
    {
        $currentUser = $request->user();

        if (!$this->hasAdminPrivileges($currentUser)) {
            return response()->json(['message' => 'Access denied. Admins only.'], 403);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:6',
            'role' => ['required', Rule::exists('roles', 'name')],
        ]);

        // Ensure admin cannot create super admins or other admins
        $manageableRoles = $this->getManageableRoles($currentUser);
        if (!in_array($validated['role'], $manageableRoles)) {
            return response()->json(['message' => "You do not have permission to assign '{$validated['role']}' role."], 403);
        }

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
        ]);

        $role = Role::where('name', $validated['role'])->firstOrFail();
        $user->roles()->attach($role->id);

        return response()->json([
            'message' => 'User created successfully.',
            'user' => $user->load('roles'),
        ], 201);
    }

    // 🟡 UPDATE USER
    public function update(Request $request, $id)
{
    $currentUser = $request->user();

    if (!$this->hasAdminPrivileges($currentUser)) {
        return response()->json(['message' => 'Access denied. Admins only.'], 403);
    }

    $targetUser = User::findOrFail($id);

    if (!$this->canAccessUser($currentUser, $targetUser, false)) {
        return response()->json(['message' => 'You do not have permission to update this user.'], 403);
    }

    $validated = $request->validate([
        'name' => 'sometimes|string|max:255',
        'email' => ['sometimes', 'email', Rule::unique('users')->ignore($targetUser->id)],
        'password' => 'nullable|string|min:6',
        'roles' => 'nullable|array',
        'roles.*' => 'string|exists:roles,name', // each must match an existing role name
    ]);

    // Update user basic info
    $targetUser->update(array_filter([
        'name' => $validated['name'] ?? $targetUser->name,
        'email' => $validated['email'] ?? $targetUser->email,
        'password' => isset($validated['password'])
            ? Hash::make($validated['password'])
            : $targetUser->password,
    ]));

    // === Update roles if provided ===
    if (isset($validated['roles'])) {
        // Prevent regular admins from assigning super_admin role
        if (!$currentUser->hasRole('super_admin') &&
            in_array('super_admin', $validated['roles'], true)) {
            return response()->json(['message' => 'Only super admins can assign the super_admin role.'], 403);
        }

        // Fetch the role IDs matching the provided names
        $roleIds = Role::whereIn('name', $validated['roles'])->pluck('id')->toArray();

        // Sync the roles
        $targetUser->roles()->sync($roleIds);
    }

    return response()->json([
        'message' => 'User updated successfully.',
        'user' => $targetUser->load('roles'),
    ]);
}

    
    public function assignRole(Request $request, $userId)
    {
        $currentUser = $request->user();

        if (!$this->hasAdminPrivileges($currentUser)) {
            abort(403, 'Access denied. Admins only.');
        }

        $request->validate([
            'role' => 'required|string|exists:roles,name',
        ]);

        $targetUser = User::findOrFail($userId);
        $role = Role::where('name', $request->role)->firstOrFail();

        // Check if current user can access and modify target user
        if (!$this->canAccessUser($currentUser, $targetUser, false)) {
            abort(403, 'You do not have permission to modify this user.');
        }

        // Check if current user can manage the role being assigned
        $manageableRoles = $this->getManageableRoles($currentUser);
        if (!in_array($role->name, $manageableRoles)) {
            abort(403, "You do not have permission to assign the '{$role->name}' role.");
        }

        $targetUser->roles()->syncWithoutDetaching([$role->id]);

        return response()->json([
            'message' => "Role '{$role->name}' assigned to user successfully",
            'user'    => $targetUser->load('roles'),
        ]);
    }

    public function removeRole(Request $request, $userId)
    {
        $currentUser = $request->user();

        if (!$this->hasAdminPrivileges($currentUser)) {
            abort(403, 'Access denied. Admins only.');
        }

        $request->validate([
            'role' => 'required|string|exists:roles,name',
        ]);

        $targetUser = User::findOrFail($userId);
        $role = Role::where('name', $request->role)->firstOrFail();

        // Check if current user can access and modify target user
        if (!$this->canAccessUser($currentUser, $targetUser, false)) {
            abort(403, 'You do not have permission to modify this user.');
        }

        // Check if current user can manage the role being removed
        $manageableRoles = $this->getManageableRoles($currentUser);
        if (!in_array($role->name, $manageableRoles)) {
            abort(403, "You do not have permission to remove the '{$role->name}' role.");
        }

        $targetUser->roles()->detach($role->id);

        return response()->json([
            'message' => "Role '{$role->name}' removed from user successfully",
            'user'    => $targetUser->load('roles'),
        ]);
    }

    public function destroy(Request $request, $id)
{
    $currentUser = $request->user();

    if (!$this->hasAdminPrivileges($currentUser)) {
        return response()->json(['message' => 'Access denied. Admins only.'], 403);
    }

    $targetUser = User::find($id);
    if (!$targetUser) {
        return response()->json(['message' => 'User not found.'], 404);
    }

    // Prevent deleting yourself
    if ($currentUser->id === $targetUser->id) {
        return response()->json(['message' => 'You cannot delete your own account.'], 403);
    }

    // Check if current user can access and modify target user
    if (!$this->canAccessUser($currentUser, $targetUser, false)) {
        return response()->json(['message' => 'You do not have permission to delete this user.'], 403);
    }

    $targetUser->delete();

    return response()->json(['message' => 'User deleted successfully']);
}

}