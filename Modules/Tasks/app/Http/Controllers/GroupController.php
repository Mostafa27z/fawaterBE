<?php

namespace Modules\Tasks\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Modules\Tasks\Models\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class GroupController extends Controller
{
    /**
     * Display a listing of groups.
     */
    public function index(): JsonResponse
    {
        $groups = Group::with(['corporate', 'creator', 'users'])
            ->where('corporate_id', Auth::id())
            ->orWhereHas('users', function ($query) {
                $query->where('user_id', Auth::id());
            })
            ->get();

        return response()->json([
            'success' => true,
            'data' => $groups
        ]);
    }

    /**
     * Store a newly created group.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'corporate_id' => 'required|exists:users,id',
            'description' => 'nullable|string',
        ]);

        $validated['created_by'] = Auth::id();

        $group = Group::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Group created successfully',
            'data' => $group->load(['corporate', 'creator'])
        ], 201);
    }

    /**
     * Display the specified group.
     */
    public function show(Group $group): JsonResponse
    {
        $group->load(['corporate', 'creator', 'users', 'tasks']);

        return response()->json([
            'success' => true,
            'data' => $group
        ]);
    }

    /**
     * Update the specified group.
     */
    public function update(Request $request, Group $group): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'corporate_id' => 'sometimes|exists:users,id',
            'description' => 'nullable|string',
        ]);

        $group->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Group updated successfully',
            'data' => $group->load(['corporate', 'creator'])
        ]);
    }

    /**
     * Remove the specified group.
     */
    public function destroy(Group $group): JsonResponse
    {
        $group->delete();

        return response()->json([
            'success' => true,
            'message' => 'Group deleted successfully'
        ]);
    }

    /**
     * Get all users in a group.
     */
    public function users(Group $group): JsonResponse
    {
        $users = $group->users()->withPivot('role')->get();

        return response()->json([
            'success' => true,
            'data' => $users
        ]);
    }
}