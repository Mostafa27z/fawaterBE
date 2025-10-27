<?php
use Illuminate\Support\Facades\Route;
use Modules\Currencies\Http\Controllers\CurrencyController;

Route::prefix('currencies')->group(function () {
    Route::get('/', [CurrencyController::class, 'index']);
    Route::post('/', [CurrencyController::class, 'store']);
    Route::get('/default', [CurrencyController::class, 'getDefault']);
    Route::get('/{currency}', [CurrencyController::class, 'show']);
    Route::put('/{currency}', [CurrencyController::class, 'update']);
    Route::delete('/{currency}', [CurrencyController::class, 'destroy']);
});
