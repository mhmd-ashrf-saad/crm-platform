<?php

use App\Http\Controllers\MarketingController;
use Illuminate\Support\Facades\Route;

/*
 * Public marketing pages (crm-az6).
 *
 * The product domain points here first: a guest lands on the landing
 * page, not on the admin login. Authenticated staff still reach the CRM
 * under /admin. The pages live in the brand package's views and carry
 * screenshots of the real interface; see docs/ops/landing-page.md for
 * putting them live on the product domain.
 */

Route::get('/', [MarketingController::class, 'landing'])->name('marketing.home');

Route::get('/offer', [MarketingController::class, 'offer'])->name('marketing.offer');

Route::get('/contact', [MarketingController::class, 'contact'])->name('marketing.contact');

Route::post('/contact', [MarketingController::class, 'storeContact'])
    ->middleware('throttle:10,1')
    ->name('marketing.contact.store');

Route::get('/marketing/shot/{shot}', [MarketingController::class, 'screenshot'])
    ->where('shot', '[A-Za-z0-9_\-\.]+')
    ->name('marketing.screenshot');
