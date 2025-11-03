<?php

use Illuminate\Support\Facades\Route;
use Modules\Timer\Http\Controllers\WorkSessionController;
use Modules\Timer\Http\Controllers\CorporateWorkTimeController;
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/timer/start', [WorkSessionController::class, 'start']);
    Route::post('/timer/stop', [WorkSessionController::class, 'stop']);
    Route::get('/timer/user-time', [WorkSessionController::class, 'getUserWorkTime']);
    Route::get('/timer/recent-session', [WorkSessionController::class, 'hasActiveOrRecentSession']);
});


Route::middleware(['auth:sanctum', "role:corporate"])->group(function () {
    Route::get('/corporate/work-time', [CorporateWorkTimeController::class, 'index']);
});
