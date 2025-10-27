<?php

namespace Modules\Tasks\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Modules\Tasks\Models\Task;
use Modules\Tasks\Models\TaskAssignment;
use Illuminate\Http\JsonResponse;

class TaskAssignmentController extends Controller
{
    /**
     * Display all assignments for a task.
     */
    public function index(Task $task): JsonResponse
    {
        $assignments = $task->assignments()->with('user')->get();

        return response()->json([
            'success' => true,
            'data' => $assignments
        ]);
    }

    /**
     * Assign users to a task.
     */
    public function store(Request $request, Task $task): JsonResponse
    {
        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
        ]);

        // Check if already assigned
        $exists = TaskAssignment::where('task_id', $task->id)
            ->where('user_id', $validated['user_id'])
            ->exists();

        if ($exists) {
            return response()->json([
                'success' => false,
                'message' => 'User is already assigned to this task'
            ], 422);
        }

        $assignment = TaskAssignment::create([
            'task_id' => $task->id,
            'user_id' => $validated['user_id']
        ]);

        return response()->json([
            'success' => true,
            'message' => 'User assigned to task successfully',
            'data' => $assignment->load('user')
        ], 201);
    }

    /**
     * Remove a user assignment from a task.
     */
    public function destroy(Task $task, TaskAssignment $taskAssignment): JsonResponse
    {
        if ($taskAssignment->task_id !== $task->id) {
            return response()->json([
                'success' => false,
                'message' => 'Assignment does not belong to this task'
            ], 404);
        }

        $taskAssignment->delete();

        return response()->json([
            'success' => true,
            'message' => 'User unassigned from task successfully'
        ]);
    }

    /**
     * Bulk assign users to a task.
     */
    public function bulkAssign(Request $request, Task $task): JsonResponse
    {
        $validated = $request->validate([
            'user_ids' => 'required|array',
            'user_ids.*' => 'exists:users,id',
        ]);

        $assignments = [];
        foreach ($validated['user_ids'] as $userId) {
            // Skip if already assigned
            $exists = TaskAssignment::where('task_id', $task->id)
                ->where('user_id', $userId)
                ->exists();

            if (!$exists) {
                $assignments[] = TaskAssignment::create([
                    'task_id' => $task->id,
                    'user_id' => $userId
                ]);
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Users assigned to task successfully',
            'data' => $assignments
        ], 201);
    }
}