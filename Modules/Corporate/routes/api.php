<?php

use Illuminate\Support\Facades\Route;
use Modules\Corporate\Http\Controllers\ClientController;

Route::middleware(['auth:sanctum'])->group(function () {
    Route::apiResource('clients', ClientController::class);
});
