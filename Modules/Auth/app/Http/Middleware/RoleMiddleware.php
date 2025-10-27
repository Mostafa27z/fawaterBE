<?php

namespace Modules\Auth\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class RoleMiddleware
{
    /**
     * Handle an incoming request.
     *
     * Usage: 
     * - ->middleware('role:admin,moderator')
     * - ->middleware('role:admin|moderator')
     * - ->middleware('role:admin')
     */
    public function handle(Request $request, Closure $next, ?string $roles = null)
    {
        // Require authentication first
        $user = $request->user();
        
        if (!$user) {
            return response()->json([
                'message' => 'Unauthenticated.'
            ], 401);
        }

        if (!$roles) {
            return response()->json([
                'message' => 'No role(s) specified for middleware.'
            ], 400);
        }

        // Parse allowed roles - support both comma and pipe
        $allowedRoles = $this->parseRoles($roles);

        // Get user's roles - FORCE LOAD to ensure relationship is fresh
        $userRoles = $this->getUserRoles($user);

        // 🔍 DEBUG: Log the comparison
        Log::info('Role Middleware Check', [
            'user_id' => $user->id,
            'user_email' => $user->email,
            'user_roles' => $userRoles,
            'allowed_roles' => $allowedRoles,
            'raw_roles_param' => $roles,
            'has_access' => $this->userHasAnyRole($userRoles, $allowedRoles)
        ]);

        // Check if user has any of the allowed roles
        if ($this->userHasAnyRole($userRoles, $allowedRoles)) {
            return $next($request);
        }

        // Access denied
        return response()->json([
            'message' => 'Forbidden. Insufficient permissions.',
            'required_roles' => $allowedRoles,
            'your_roles' => $userRoles
        ], 403);
    }

    /**
     * Parse roles from string - supports comma, pipe, or both
     */
    protected function parseRoles(string $roles): array
    {
        // Replace pipes with commas for uniform handling
        $normalized = str_replace('|', ',', $roles);
        
        // Split by comma and clean up
        $parsed = explode(',', $normalized);
        
        // Trim whitespace and convert to lowercase
        $cleaned = array_map(function($role) {
            return strtolower(trim($role));
        }, $parsed);
        
        // Remove empty values and re-index
        return array_values(array_filter($cleaned, function($role) {
            return !empty($role);
        }));
    }

    /**
     * Get user's normalized role names
     * ALWAYS fresh load to avoid stale data in tests
     */
    protected function getUserRoles($user): array
    {
        // Force fresh load of roles relationship
        $user->load('roles');

        $roleNames = $user->roles
            ->pluck('name')
            ->map(function($name) {
                return strtolower(trim($name));
            })
            ->toArray();

        // Re-index array to avoid issues with array_intersect
        return array_values($roleNames);
    }

    /**
     * Check if user has any of the allowed roles
     */
    protected function userHasAnyRole(array $userRoles, array $allowedRoles): bool
    {
        // Use array_intersect to find common roles
        $intersection = array_intersect($allowedRoles, $userRoles);
        
        return !empty($intersection);
    }
}