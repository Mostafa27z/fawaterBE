<?php

use Illuminate\Support\Facades\Route;
use Modules\Invoices\Http\Controllers\InvoiceController;
use Modules\Invoices\Http\Controllers\InvoiceLayoutController;
use Modules\Invoices\Http\Controllers\QuoteController;
Route::prefix('invoices')
    ->middleware(['auth:sanctum'])
    ->group(function () {
        Route::get('/', [InvoiceController::class, 'index']);
        Route::post('/', [InvoiceController::class, 'store']);

        // Specific routes must come BEFORE the dynamic {invoice} route
        Route::post('{invoice}/generate-pdf', [InvoiceController::class, 'generatePdf']);
        Route::get('templates/{template}', [InvoiceController::class, 'preview']);

        // Then the dynamic invoice routes
        Route::get('{invoice}', [InvoiceController::class, 'show']);
        Route::put('{invoice}', [InvoiceController::class, 'update']);
        Route::delete('{invoice}', [InvoiceController::class, 'destroy']);
    });


Route::apiResource('invoice-layouts', InvoiceLayoutController::class);
Route::get('invoice-layouts/{id}/print', [InvoiceLayoutController::class, 'print']);



    // Quotes resource
    Route::apiResource('quotes', QuoteController::class)->middleware(['auth:sanctum']);

    // Convert route
    Route::post('quotes/{quote}/convert', [QuoteController::class, 'convert'])->middleware(['auth:sanctum']);

