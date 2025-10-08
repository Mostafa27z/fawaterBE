<?php

use Illuminate\Support\Facades\Route;
use Modules\Auth\Http\Controllers\AuthController;
use Modules\Auth\Http\Controllers\RoleController;
Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/refresh', [AuthController::class, 'refresh']);
        Route::put('/profile', [AuthController::class, 'updateProfile']);
        Route::post('/logout', [AuthController::class, 'logout']);
    });
});


// this will be for ADMIN ONLY
Route::prefix('auth')->middleware('auth:sanctum')->group(function () {
    Route::get('users', [RoleController::class, 'index']);
    Route::get('users/{id}', [RoleController::class, 'show']);
    Route::post('users', [RoleController::class, 'store']);
    Route::put('users/{id}', [RoleController::class, 'update']);
    Route::post('users/{id}/assign-role', [RoleController::class, 'assignRole']);
    Route::post('users/{id}/remove-role', [RoleController::class, 'removeRole']);
    Route::delete('users/{id}', [RoleController::class, 'destroy']);
});
