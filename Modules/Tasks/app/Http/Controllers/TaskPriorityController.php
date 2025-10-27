<?php

namespace Modules\Tasks\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Modules\Tasks\Models\TaskPriority;
use Illuminate\Http\JsonResponse;

class TaskPriorityController extends Controller
{
    /**
     * Display a listing of task priorities.
     */
    public function index(): JsonResponse
    {
        $priorities = TaskPriority::orderBy('level')->get();
        
        return response()->json([
            'success' => true,
            'data' => $priorities
        ]);
    }

    /**
     * Store a newly created task priority.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'level' => 'required|integer|unique:task_priorities,level',
        ]);

        $priority = TaskPriority::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Task priority created successfully',
            'data' => $priority
        ], 201);
    }

    /**
     * Display the specified task priority.
     */
    public function show(TaskPriority $taskPriority): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $taskPriority
        ]);
    }

    /**
     * Update the specified task priority.
     */
    public function update(Request $request, TaskPriority $taskPriority): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'level' => 'sometimes|integer|unique:task_priorities,level,' . $taskPriority->id,
        ]);

        $taskPriority->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Task priority updated successfully',
            'data' => $taskPriority
        ]);
    }

    /**
     * Remove the specified task priority.
     */
    public function destroy(TaskPriority $taskPriority): JsonResponse
    {
        $taskPriority->delete();

        return response()->json([
            'success' => true,
            'message' => 'Task priority deleted successfully'
        ]);
    }
}