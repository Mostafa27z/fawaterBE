<?php

use Illuminate\Support\Facades\Route;
use Modules\Tasks\Http\Controllers\TaskPriorityController;
use Modules\Tasks\Http\Controllers\GroupController;
use Modules\Tasks\Http\Controllers\TaskController;
use Modules\Tasks\Http\Controllers\TaskAssignmentController;
use Modules\Tasks\Http\Controllers\TaskGroupController;
use Modules\Tasks\Http\Controllers\TaskCommentController;
use Modules\Tasks\Http\Controllers\GroupUserController;
use Modules\Tasks\Http\Controllers\NotificationController;
Route::middleware(['auth:sanctum'])->group(function () {
    
    // Task Priorities
    Route::prefix('task-priorities')->group(function () {
    // Public route
    Route::get('/', [TaskPriorityController::class, 'index']);

    // Protected routes for admin and super_admin
    Route::middleware([ 'role:admin|super_admin'])->group(function () {
        Route::post('/', [TaskPriorityController::class, 'store']);
        Route::get('/{id}', [TaskPriorityController::class, 'show']);
        Route::put('/{id}', [TaskPriorityController::class, 'update']);
        Route::delete('/{id}', [TaskPriorityController::class, 'destroy']);
    });
});
    
    // Groups
    Route::apiResource('groups', GroupController::class)->middleware(['role:corporate']);
    Route::get('groups/{group}/users', [GroupController::class, 'users'])->middleware([ 'role:corporate']);
    
    // Group Users
    Route::post('groups/{group}/users', [GroupUserController::class, 'store'])->middleware([ 'role:corporate']);
    Route::put('groups/{group}/users/{userId}', [GroupUserController::class, 'update'])->middleware([ 'role:corporate']);
    Route::delete('groups/{group}/users/{userId}', [GroupUserController::class, 'destroy'])->middleware([ 'role:corporate']);
    Route::post('groups/{group}/users/bulk', [GroupUserController::class, 'bulkAdd'])->middleware([ 'role:corporate']);
    
    // Tasks
    Route::get("tasks/mytasks", [TaskController::class, 'myTasks']);
    Route::apiResource('tasks', TaskController::class)->middleware([ 'role:corporate']);
    
    Route::get('tasks/{task}/subtasks', [TaskController::class, 'subtasks'])->middleware([ 'role:corporate']);
    Route::post('tasks/{task}/complete', [TaskController::class, 'complete'])->middleware([ 'role:corporate']);
    
    // Task Assignments
    Route::get('tasks/{task}/assignments', [TaskAssignmentController::class, 'index'])->middleware([ 'role:corporate']);
    Route::post('tasks/{task}/assignments', [TaskAssignmentController::class, 'store'])->middleware([ 'role:corporate']);
    Route::delete('tasks/{task}/assignments/{taskAssignment}', [TaskAssignmentController::class, 'destroy'])->middleware([ 'role:corporate']);
    Route::post('tasks/{task}/assignments/bulk', [TaskAssignmentController::class, 'bulkAssign'])->middleware([ 'role:corporate']);
    
    // Task Groups
    Route::get('tasks/{task}/groups', [TaskGroupController::class, 'index'])->middleware([ 'role:corporate']);
    Route::post('tasks/{task}/groups', [TaskGroupController::class, 'store'])->middleware([ 'role:corporate']);
    Route::delete('tasks/{task}/groups/{taskGroup}', [TaskGroupController::class, 'destroy'])->middleware([ 'role:corporate']);
    Route::post('tasks/{task}/groups/bulk', [TaskGroupController::class, 'bulkAssign'])->middleware([ 'role:corporate']);
    
    // Task Comments
    Route::get('tasks/{task}/comments', [TaskCommentController::class, 'index']);
    Route::post('tasks/{task}/comments', [TaskCommentController::class, 'store']);
    Route::get('tasks/{task}/comments/{taskComment}', [TaskCommentController::class, 'show']);
    Route::put('tasks/{task}/comments/{taskComment}', [TaskCommentController::class, 'update']);
    Route::delete('tasks/{task}/comments/{taskComment}', [TaskCommentController::class, 'destroy']);
    
});


Route::middleware('auth:sanctum')->prefix('notifications')->group(function () {
    Route::get('/', [NotificationController::class, 'index']);
    Route::post('/mark-all', [NotificationController::class, 'markAllAsRead']);
    Route::post('/{id}/mark', [NotificationController::class, 'markAsRead']);
});

