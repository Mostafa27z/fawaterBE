<?php

use Illuminate\Support\Facades\Route;
use Modules\Corporate\Http\Controllers\ClientController;
use Modules\Corporate\Http\Controllers\ProductController;
use Modules\Corporate\Http\Controllers\CorporateController;
Route::prefix('corporate')
    ->middleware(['auth:sanctum'])
    ->group(function () {
        Route::apiResource('clients', ClientController::class);
    });


Route::middleware('auth:sanctum')->group(function () {
    Route::get('products', [ProductController::class, 'index']);
    Route::post('products', [ProductController::class, 'store']);
    Route::get('products/{product}', [ProductController::class, 'show']);
    Route::put('products/{product}', [ProductController::class, 'update']);
    Route::delete('products/{product}', [ProductController::class, 'destroy']);
});


Route::prefix('corporate/moderators')->middleware(['auth:sanctum', 'role:corporate'])->group(function () {
    Route::get('/', [CorporateController::class, 'index']); // List moderators
    Route::post('/', [CorporateController::class, 'store']); // Create moderator
    Route::put('/{id}', [CorporateController::class, 'update']); // Update moderator
    Route::delete('/{id}', [CorporateController::class, 'destroy']); // Delete moderator
});