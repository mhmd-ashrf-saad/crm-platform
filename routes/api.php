<?php

use Illuminate\Support\Facades\Route;
use Webkul\Admin\Http\Controllers\Api\LeadApiController;
use Webkul\Admin\Http\Controllers\Api\UserApiController;
use Webkul\Admin\Http\Middleware\EnsureApiUserActive;

Route::middleware(['auth:sanctum', EnsureApiUserActive::class, 'abilities:user.read', 'throttle:api-tokens'])
    ->get('/user', [UserApiController::class, 'show'])
    ->name('api.user');

Route::middleware(['auth:sanctum', EnsureApiUserActive::class, 'abilities:leads.read', 'throttle:api-tokens'])
    ->prefix('v1')
    ->group(function () {
        Route::get('leads', [LeadApiController::class, 'index'])->name('api.v1.leads.index');
    });
