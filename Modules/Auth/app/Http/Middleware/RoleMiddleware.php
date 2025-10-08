<?php

namespace Modules\Auth\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class RoleMiddleware
{
    /**
     * Handle an incoming request.
     *
     * Usage: ->middleware('role:admin') or ->middleware('role:admin,moderator')
     */
    public function handle(Request $request, Closure $next, ?string $roles = null)
    {
        // require authentication first
        $user = $request->user();
        if (!$user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        if (!$roles) {
            return response()->json(['message' => 'No role(s) specified for middleware.'], 400);
        }

        // roles param can be "admin" or "admin,moderator"
        $allowed = array_map('trim', explode(',', $roles));

        // Get user's role names (case-insensitive comparison)
        $userRoleNames = $user->roles()->pluck('name')->map(fn($n) => strtolower($n))->toArray();
        
        foreach ($allowed as $role) {
            if (in_array(strtolower($role), $userRoleNames, true)) {
                return $next($request);
            }
        }

        return response()->json(['message' => 'Forbidden. Insufficient role.'], 403);
    }
}