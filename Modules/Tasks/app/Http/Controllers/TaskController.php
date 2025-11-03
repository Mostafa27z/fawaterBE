<?php

namespace Modules\Tasks\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Modules\Tasks\Models\Task;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class TaskController extends Controller
{
    /**
     * Display a listing of tasks.
     */
    public function index(Request $request): JsonResponse
    {
        try {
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

            $tasks = $query->paginate(10);

            return response()->json([
                'success' => true,
                'data' => $tasks
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve tasks',
                'error' => $e->getMessage()
            ], 500);
        }
    }
   public function myTasks(): JsonResponse
{
    try {
        $user = Auth::user();

        $query = Task::query()
            ->with(['assignedUsers', 'creator', 'priority', 'groups', 'comments.user'])
            ->whereNull('parent_id')
            ->where(function ($q) use ($user) {
                // Tasks assigned to the user (via task_assignments)
                $q->whereHas('assignedUsers', function ($q2) use ($user) {
                    $q2->where('user_id', $user->id);
                })
                // OR tasks created by the user
                ->orWhere('created_by', $user->id)
                // OR corporate tasks from same corporate
                ->orWhere(function ($q2) use ($user) {
                    $q2->where('visibility', 'corporate')
                       ->where('corporate_id', $user->corporate_id);
                });
            });

        // ✅ Apply search
        if (request()->filled('search')) {
            $search = request('search');
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        // ✅ Apply filters
        if (request()->filled('status')) {
            $query->where('status', request('status'));
        }

        if (request()->filled('priority_id')) {
            $query->where('priority_id', request('priority_id'));
        }

        if (request()->filled('start_date') && request()->filled('end_date')) {
            $query->whereBetween('due_date', [request('start_date'), request('end_date')]);
        }

        $tasks = $query->paginate(5);

        return response()->json([
            'success' => true,
            'data' => $tasks
        ]);
    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'message' => 'Failed to retrieve tasks',
            'error' => $e->getMessage()
        ], 500);
    }
}

    /**
     * Store a newly created task.
     */
    public function store(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'title' => 'required|string|max:255',
                'description' => 'nullable|string',
                'assigned_to' => 'nullable|exists:users,id',
                'corporate_id' => 'required|exists:users,id',
                'status' => 'sometimes|in:pending,in_progress,completed,canceled',
                'due_date' => 'nullable|date|after_or_equal:start_date',
                'start_date' => 'nullable|date',
                'visibility' => 'sometimes|in:private,group,corporate',
                'priority_id' => 'required|exists:task_priorities,id',
                'parent_id' => 'nullable|exists:tasks,id',
            ], [
                'title.required' => 'Task title is required',
                'title.max' => 'Task title cannot exceed 255 characters',
                'assigned_to.required' => 'Please assign this task to a user',
                'assigned_to.exists' => 'The selected user does not exist',
                'corporate_id.required' => 'Corporate ID is required',
                'corporate_id.exists' => 'The selected corporate user does not exist',
                'priority_id.required' => 'Please select a priority level',
                'priority_id.exists' => 'The selected priority does not exist',
                'due_date.after_or_equal' => 'Due date must be on or after the start date',
                'status.in' => 'Invalid status value',
                'visibility.in' => 'Invalid visibility value',
            ]);

            $validated['created_by'] = Auth::id();

            $task = Task::create($validated);
            event(new \Modules\Tasks\Events\TaskCreated($task));
            return response()->json([
                'success' => true,
                'message' => 'Task created successfully',
                'data' => $task->load(['assignedTo', 'creator', 'priority'])
            ], 201);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to create task',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified task.
     */
    public function show(Task $task): JsonResponse
    {
        try {
            // Check if user has access to this task
            if (!$this->userHasAccessToTask($task)) {
                return response()->json([
                    'success' => false,
                    'message' => 'You do not have permission to view this task'
                ], 403);
            }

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
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve task',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update the specified task.
     */
    public function update(Request $request, Task $task): JsonResponse
    {
        try {
            // Check if user has access to this task
            if (!$this->userHasAccessToTask($task)) {
                return response()->json([
                    'success' => false,
                    'message' => 'You do not have permission to update this task'
                ], 403);
            }

            $validated = $request->validate([
                'title' => 'sometimes|string|max:255',
                'description' => 'nullable|string',
                
                'corporate_id' => 'sometimes|exists:users,id',
                'status' => 'sometimes|in:pending,in_progress,completed,canceled',
                'due_date' => 'nullable|date',
                'start_date' => 'nullable|date',
                'visibility' => 'sometimes|in:private,group,corporate',
                'priority_id' => 'sometimes|exists:task_priorities,id',
                'parent_id' => 'nullable|exists:tasks,id',
            ], [
                'title.max' => 'Task title cannot exceed 255 characters',
                'assigned_to.exists' => 'The selected user does not exist',
                'corporate_id.exists' => 'The selected corporate user does not exist',
                'priority_id.exists' => 'The selected priority does not exist',
                'status.in' => 'Invalid status value',
                'visibility.in' => 'Invalid visibility value',
            ]);

            // Validate date logic if both dates are present
            if (isset($validated['due_date']) && isset($validated['start_date'])) {
                if (strtotime($validated['due_date']) < strtotime($validated['start_date'])) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Validation failed',
                        'errors' => [
                            'due_date' => ['Due date must be on or after the start date']
                        ]
                    ], 422);
                }
            }

            // Auto-set completed_at when status changes to completed
            if (isset($validated['status']) && $validated['status'] === 'completed' && $task->status !== 'completed') {
                $validated['completed_at'] = now();
            }

            // Reset completed_at if status changes from completed to something else
            if (isset($validated['status']) && $validated['status'] !== 'completed' && $task->status === 'completed') {
                $validated['completed_at'] = null;
            }

            $task->update($validated);
            event(new \Modules\Tasks\Events\TaskUpdated($task));
            return response()->json([
                'success' => true,
                'message' => 'Task updated successfully',
                'data' => $task->load(['assignedTo', 'creator', 'priority'])
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update task',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove the specified task.
     */
    public function destroy(Task $task): JsonResponse
    {
        try {
            // Check if user has access to this task
            if (!$this->userHasAccessToTask($task)) {
                return response()->json([
                    'success' => false,
                    'message' => 'You do not have permission to delete this task'
                ], 403);
            }

            $task->delete();

            return response()->json([
                'success' => true,
                'message' => 'Task deleted successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete task',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get subtasks of a task.
     */
    public function subtasks(Task $task): JsonResponse
    {
        try {
            // Check if user has access to this task
            if (!$this->userHasAccessToTask($task)) {
                return response()->json([
                    'success' => false,
                    'message' => 'You do not have permission to view subtasks'
                ], 403);
            }

            $subtasks = $task->subtasks()->with(['assignedTo', 'priority'])->get();

            return response()->json([
                'success' => true,
                'data' => $subtasks
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve subtasks',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Mark task as completed.
     */
    public function complete(Task $task): JsonResponse
    {
        try {
            // Check if user has access to this task
            if (!$this->userHasAccessToTask($task)) {
                return response()->json([
                    'success' => false,
                    'message' => 'You do not have permission to complete this task'
                ], 403);
            }

            if ($task->status === 'completed') {
                return response()->json([
                    'success' => false,
                    'message' => 'Task is already completed'
                ], 422);
            }

            $task->update([
                'status' => 'completed',
                'completed_at' => now()
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Task marked as completed',
                'data' => $task
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to complete task',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Check if current user has access to the task.
     */
    private function userHasAccessToTask(Task $task): bool
    {
        $userId = Auth::id();
        
        // User has access if they are:
        // - Assigned to the task
        // - Creator of the task
        // - Corporate user
        // - In the assigned users list
        return $task->assigned_to === $userId
            || $task->created_by === $userId
            || $task->corporate_id === $userId
            || $task->assignedUsers()->where('user_id', $userId)->exists();
    }
}