<?php

use Illuminate\Support\Facades\Route;
use Modules\Corporate\Http\Controllers\CorporateController;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::resource('corporates', CorporateController::class)->names('corporate');
});
