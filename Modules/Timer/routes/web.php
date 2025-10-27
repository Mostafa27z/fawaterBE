<?php

use Illuminate\Support\Facades\Route;
use Modules\Timer\Http\Controllers\TimerController;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::resource('timers', TimerController::class)->names('timer');
});
