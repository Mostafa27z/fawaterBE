<?php

namespace Modules\Tasks\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Modules\Tasks\Models\Group;
use Modules\Tasks\Models\GroupUser;
use Illuminate\Http\JsonResponse;

class GroupUserController extends Controller
{
    /**
     * Add a user to a group.
     */
    public function store(Request $request, Group $group): JsonResponse
    {
        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
            'role' => 'sometimes|string|in:admin,member,moderator',
        ]);

        $role = $validated['role'] ?? 'member';

        // Check if user is already in the group
        if ($group->users()->where('user_id', $validated['user_id'])->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'User is already a member of this group'
            ], 422);
        }

        $group->users()->attach($validated['user_id'], ['role' => $role]);

        return response()->json([
            'success' => true,
            'message' => 'User added to group successfully',
            'data' => $group->users()->where('user_id', $validated['user_id'])->first()
        ], 201);
    }

    /**
     * Update a user's role in a group.
     */
    public function update(Request $request, Group $group, $userId): JsonResponse
    {
        $validated = $request->validate([
            'role' => 'required|string|in:admin,member,moderator',
        ]);

        if (!$group->users()->where('user_id', $userId)->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'User is not a member of this group'
            ], 404);
        }

        $group->users()->updateExistingPivot($userId, ['role' => $validated['role']]);

        return response()->json([
            'success' => true,
            'message' => 'User role updated successfully',
            'data' => $group->users()->where('user_id', $userId)->first()
        ]);
    }

    /**
     * Remove a user from a group.
     */
    public function destroy(Group $group, $userId): JsonResponse
    {
        if (!$group->users()->where('user_id', $userId)->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'User is not a member of this group'
            ], 404);
        }

        $group->users()->detach($userId);

        return response()->json([
            'success' => true,
            'message' => 'User removed from group successfully'
        ]);
    }

    /**
     * Bulk add users to a group.
     */
    public function bulkAdd(Request $request, Group $group): JsonResponse
    {
        $validated = $request->validate([
            'users' => 'required|array',
            'users.*.user_id' => 'required|exists:users,id',
            'users.*.role' => 'sometimes|string|in:admin,member,moderator',
        ]);

        $added = [];
        foreach ($validated['users'] as $userData) {
            $userId = $userData['user_id'];
            $role = $userData['role'] ?? 'member';

            // Skip if already in group
            if (!$group->users()->where('user_id', $userId)->exists()) {
                $group->users()->attach($userId, ['role' => $role]);
                $added[] = $userId;
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Users added to group successfully',
            'data' => [
                'added_count' => count($added),
                'added_user_ids' => $added
            ]
        ], 201);
    }
}