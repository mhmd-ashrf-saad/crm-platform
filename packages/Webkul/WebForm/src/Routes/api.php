<?php

use Illuminate\Support\Facades\Route;
use Webkul\WebForm\Http\Controllers\LeadCaptureIntakeController;
use Webkul\WebForm\Http\Middleware\VerifyLeadCaptureKey;

Route::middleware(['api', 'throttle:lead-capture-intake', VerifyLeadCaptureKey::class])
    ->prefix('api/v1/web-forms')
    ->group(function () {
        Route::post('{form_id}/intake', [LeadCaptureIntakeController::class, 'store'])
            ->name('web_forms.intake.store');
    });
