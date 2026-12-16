<?php

use Illuminate\Support\Facades\Route;
use Webkul\WhatsApp\Http\Controllers\WebhookController;

Route::controller(WebhookController::class)
    ->prefix('whatsapp/webhook')
    ->name('whatsapp.webhook.')
    ->group(function () {
        Route::get('/', 'verify')->name('verify');

        Route::post('/', 'handle')->name('handle');
    });
