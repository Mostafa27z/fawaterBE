<?php

use Illuminate\Support\Facades\Route;
use Modules\Analysis\Http\Controllers\AdminAnalysisController;
use Modules\Analysis\Http\Controllers\CorporateAnalysisController;

Route::prefix('analysis')->middleware('auth:sanctum')->group(function () {

    // 🔹 Corporate routes (for users with role corporate)
    Route::middleware('role:corporate')->group(function () {
        Route::get('/corporate/overview', [CorporateAnalysisController::class, 'overview']);
        Route::get('/corporate/revenue', [CorporateAnalysisController::class, 'revenue']);
        Route::get('/corporate/top-products', [CorporateAnalysisController::class, 'topProducts']);
        Route::get('/corporate/clients', [CorporateAnalysisController::class, 'clientStats']);
    });

    // 🔹 Admin routes (for super admin / system admin)
    Route::middleware('role:super_admin|admin')->group(function () {
        Route::get('/admin/overview', [AdminAnalysisController::class, 'overview']);
        Route::get('/admin/corporates', [AdminAnalysisController::class, 'corporateStats']);
        Route::get('/admin/revenue', [AdminAnalysisController::class, 'revenue']);
        Route::get('/admin/top-corporates', [AdminAnalysisController::class, 'topCorporates']);
    });
});
