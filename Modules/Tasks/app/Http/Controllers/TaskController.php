<?php

namespace Modules\Tasks\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Modules\Tasks\Models\Task;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class TaskController extends Controller
{
    /**
     * Display a listing of tasks.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Task::with(['assignedTo', 'creator', 'priority', 'groups', 'comments'])->whereNull('parent_id');

        // Filter by status
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        // Filter by visibility
        if ($request->has('visibility')) {
            $query->where('visibility', $request->visibility);
        }

        // Filter by assigned user
        if ($request->has('assigned_to')) {
            $query->where('assigned_to', $request->assigned_to);
        }

        // Filter by creator
        if ($request->has('created_by')) {
            $query->where('created_by', $request->created_by);
        }

        // Filter by corporate
        if ($request->has('corporate_id')) {
            $query->where('corporate_id', $request->corporate_id);
        }

        // Only show tasks user has access to
        $query->where(function ($q) {
            $q->where('assigned_to', Auth::id())
              ->orWhere('created_by', Auth::id())
              ->orWhere('corporate_id', Auth::id())
              ->orWhereHas('assignedUsers', function ($query) {
                  $query->where('user_id', Auth::id());
              });
        });

        $tasks = $query->paginate($request->per_page ?? 15);

        return response()->json([
            'success' => true,
            'data' => $tasks
        ]);
    }

    /**
     * Store a newly created task.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'assigned_to' => 'required|exists:users,id',
            'corporate_id' => 'required|exists:users,id',
            'status' => 'sometimes|in:pending,in_progress,completed,canceled',
            'due_date' => 'nullable|date',
            'start_date' => 'nullable|date',
            'visibility' => 'sometimes|in:private,group,corporate',
            'priority_id' => 'required|exists:task_priorities,id',
            'parent_id' => 'nullable|exists:tasks,id',
        ]);

        $validated['created_by'] = Auth::id();

        $task = Task::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Task created successfully',
            'data' => $task->load(['assignedTo', 'creator', 'priority'])
        ], 201);
    }

    /**
     * Display the specified task.
     */
    public function show(Task $task): JsonResponse
    {
        $task->load([
            'assignedTo',
            'creator',
            'corporate',
            'priority',
            'parent',
            'subtasks',
            'assignedUsers',
            'groups',
            'comments.user'
        ]);

        return response()->json([
            'success' => true,
            'data' => $task
        ]);
    }

    /**
     * Update the specified task.
     */
    public function update(Request $request, Task $task): JsonResponse
    {
        $validated = $request->validate([
            'title' => 'sometimes|string|max:255',
            'description' => 'nullable|string',
            'assigned_to' => 'sometimes|exists:users,id',
            'corporate_id' => 'sometimes|exists:users,id',
            'status' => 'sometimes|in:pending,in_progress,completed,canceled',
            'due_date' => 'nullable|date',
            'start_date' => 'nullable|date',
            'visibility' => 'sometimes|in:private,group,corporate',
            'priority_id' => 'sometimes|exists:task_priorities,id',
            'parent_id' => 'nullable|exists:tasks,id',
        ]);

        // Auto-set completed_at when status changes to completed
        if (isset($validated['status']) && $validated['status'] === 'completed' && $task->status !== 'completed') {
            $validated['completed_at'] = now();
        }

        $task->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Task updated successfully',
            'data' => $task->load(['assignedTo', 'creator', 'priority'])
        ]);
    }

    /**
     * Remove the specified task.
     */
    public function destroy(Task $task): JsonResponse
    {
        $task->delete();

        return response()->json([
            'success' => true,
            'message' => 'Task deleted successfully'
        ]);
    }

    /**
     * Get subtasks of a task.
     */
    public function subtasks(Task $task): JsonResponse
    {
        $subtasks = $task->subtasks()->with(['assignedTo', 'priority'])->get();

        return response()->json([
            'success' => true,
            'data' => $subtasks
        ]);
    }

    /**
     * Mark task as completed.
     */
    public function complete(Task $task): JsonResponse
    {
        $task->update([
            'status' => 'completed',
            'completed_at' => now()
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Task marked as completed',
            'data' => $task
        ]);
    }
}