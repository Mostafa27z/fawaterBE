<?php

namespace Modules\Tasks\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Modules\Tasks\Models\Task;
use Modules\Tasks\Models\TaskComment;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class TaskCommentController extends Controller
{
    /**
     * Display all comments for a task.
     */
    public function index(Task $task): JsonResponse
    {
        $comments = $task->comments()
            ->with('user')
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $comments
        ]);
    }

    /**
     * Store a new comment on a task.
     */
    public function store(Request $request, Task $task): JsonResponse
    {
        $validated = $request->validate([
            'comment' => 'required|string',
        ]);

        $comment = TaskComment::create([
            'task_id' => $task->id,
            'user_id' => Auth::id(),
            'comment' => $validated['comment']
        ]);
        event(new \Modules\Tasks\Events\TaskCommentCreated($comment));

        return response()->json([
            'success' => true,
            'message' => 'Comment added successfully',
            'data' => $comment->load('user')
        ], 201);
    }

    /**
     * Display a specific comment.
     */
    public function show(Task $task, TaskComment $taskComment): JsonResponse
    {
        if ($taskComment->task_id !== $task->id) {
            return response()->json([
                'success' => false,
                'message' => 'Comment does not belong to this task'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $taskComment->load('user')
        ]);
    }

    /**
     * Update a comment.
     */
    public function update(Request $request, Task $task, TaskComment $taskComment): JsonResponse
    {
        if ($taskComment->task_id !== $task->id) {
            return response()->json([
                'success' => false,
                'message' => 'Comment does not belong to this task'
            ], 404);
        }

        // Only allow the comment owner to update
        if ($taskComment->user_id !== Auth::id()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized to update this comment'
            ], 403);
        }

        $validated = $request->validate([
            'comment' => 'required|string',
        ]);

        $taskComment->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Comment updated successfully',
            'data' => $taskComment->load('user')
        ]);
    }

    /**
     * Remove a comment.
     */
    public function destroy(Task $task, TaskComment $taskComment): JsonResponse
    {
        if ($taskComment->task_id !== $task->id) {
            return response()->json([
                'success' => false,
                'message' => 'Comment does not belong to this task'
            ], 404);
        }

        // Only allow the comment owner to delete
        if ($taskComment->user_id !== Auth::id()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized to delete this comment'
            ], 403);
        }

        $taskComment->delete();

        return response()->json([
            'success' => true,
            'message' => 'Comment deleted successfully'
        ]);
    }
}