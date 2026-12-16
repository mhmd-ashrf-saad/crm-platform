<?php

use Illuminate\Support\Facades\Route;
use Webkul\Marketing\Http\Controllers\UnsubscribeController;

Route::middleware('web')->group(function () {
    Route::get('marketing/unsubscribe/{token}', [UnsubscribeController::class, 'confirm'])
        ->name('marketing.unsubscribe');

    Route::post('marketing/unsubscribe/{token}', [UnsubscribeController::class, 'store'])
        ->name('marketing.unsubscribe.store')
        ->middleware('throttle:10,1');
});
