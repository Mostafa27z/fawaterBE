<?php

namespace Modules\Tasks\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Modules\Tasks\Models\Task;
use Modules\Tasks\Models\TaskGroup;
use Illuminate\Http\JsonResponse;

class TaskGroupController extends Controller
{
    /**
     * Display all groups for a task.
     */
    public function index(Task $task): JsonResponse
    {
        $groups = $task->groups()->with('users')->get();

        return response()->json([
            'success' => true,
            'data' => $groups
        ]);
    }

    /**
     * Assign a group to a task.
     */
    public function store(Request $request, Task $task): JsonResponse
    {
        $validated = $request->validate([
            'group_id' => 'required|exists:groups,id',
        ]);

        // Check if already assigned
        $exists = TaskGroup::where('task_id', $task->id)
            ->where('group_id', $validated['group_id'])
            ->exists();

        if ($exists) {
            return response()->json([
                'success' => false,
                'message' => 'Group is already assigned to this task'
            ], 422);
        }

        $taskGroup = TaskGroup::create([
            'task_id' => $task->id,
            'group_id' => $validated['group_id']
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Group assigned to task successfully',
            'data' => $taskGroup->load('group')
        ], 201);
    }

    /**
     * Remove a group assignment from a task.
     */
    public function destroy(Task $task, TaskGroup $taskGroup): JsonResponse
    {
        if ($taskGroup->task_id !== $task->id) {
            return response()->json([
                'success' => false,
                'message' => 'Group assignment does not belong to this task'
            ], 404);
        }

        $taskGroup->delete();

        return response()->json([
            'success' => true,
            'message' => 'Group unassigned from task successfully'
        ]);
    }

    /**
     * Bulk assign groups to a task.
     */
    public function bulkAssign(Request $request, Task $task): JsonResponse
    {
        $validated = $request->validate([
            'group_ids' => 'required|array',
            'group_ids.*' => 'exists:groups,id',
        ]);

        $taskGroups = [];
        foreach ($validated['group_ids'] as $groupId) {
            // Skip if already assigned
            $exists = TaskGroup::where('task_id', $task->id)
                ->where('group_id', $groupId)
                ->exists();

            if (!$exists) {
                $taskGroups[] = TaskGroup::create([
                    'task_id' => $task->id,
                    'group_id' => $groupId
                ]);
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Groups assigned to task successfully',
            'data' => $taskGroups
        ], 201);
    }
}