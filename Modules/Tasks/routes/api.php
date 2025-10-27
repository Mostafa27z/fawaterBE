<?php

use Illuminate\Support\Facades\Route;
use Modules\Tasks\Http\Controllers\TaskPriorityController;
use Modules\Tasks\Http\Controllers\GroupController;
use Modules\Tasks\Http\Controllers\TaskController;
use Modules\Tasks\Http\Controllers\TaskAssignmentController;
use Modules\Tasks\Http\Controllers\TaskGroupController;
use Modules\Tasks\Http\Controllers\TaskCommentController;
use Modules\Tasks\Http\Controllers\GroupUserController;

Route::middleware(['auth:sanctum'])->group(function () {
    
    // Task Priorities
    Route::apiResource('task-priorities', TaskPriorityController::class);
    
    // Groups
    Route::apiResource('groups', GroupController::class);
    Route::get('groups/{group}/users', [GroupController::class, 'users']);
    
    // Group Users
    Route::post('groups/{group}/users', [GroupUserController::class, 'store']);
    Route::put('groups/{group}/users/{userId}', [GroupUserController::class, 'update']);
    Route::delete('groups/{group}/users/{userId}', [GroupUserController::class, 'destroy']);
    Route::post('groups/{group}/users/bulk', [GroupUserController::class, 'bulkAdd']);
    
    // Tasks
    Route::apiResource('tasks', TaskController::class);
    Route::get('tasks/{task}/subtasks', [TaskController::class, 'subtasks']);
    Route::post('tasks/{task}/complete', [TaskController::class, 'complete']);
    
    // Task Assignments
    Route::get('tasks/{task}/assignments', [TaskAssignmentController::class, 'index']);
    Route::post('tasks/{task}/assignments', [TaskAssignmentController::class, 'store']);
    Route::delete('tasks/{task}/assignments/{taskAssignment}', [TaskAssignmentController::class, 'destroy']);
    Route::post('tasks/{task}/assignments/bulk', [TaskAssignmentController::class, 'bulkAssign']);
    
    // Task Groups
    Route::get('tasks/{task}/groups', [TaskGroupController::class, 'index']);
    Route::post('tasks/{task}/groups', [TaskGroupController::class, 'store']);
    Route::delete('tasks/{task}/groups/{taskGroup}', [TaskGroupController::class, 'destroy']);
    Route::post('tasks/{task}/groups/bulk', [TaskGroupController::class, 'bulkAssign']);
    
    // Task Comments
    Route::get('tasks/{task}/comments', [TaskCommentController::class, 'index']);
    Route::post('tasks/{task}/comments', [TaskCommentController::class, 'store']);
    Route::get('tasks/{task}/comments/{taskComment}', [TaskCommentController::class, 'show']);
    Route::put('tasks/{task}/comments/{taskComment}', [TaskCommentController::class, 'update']);
    Route::delete('tasks/{task}/comments/{taskComment}', [TaskCommentController::class, 'destroy']);
});