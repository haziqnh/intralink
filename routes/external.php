<?php

declare(strict_types=1);

use App\Http\Controllers\External\ExternalOtpController;
use App\Http\Controllers\External\MagicLinkController;
use App\Http\Controllers\External\StepUpOtpController;
use Illuminate\Support\Facades\Route;

Route::prefix('external')->name('external.')->group(function (): void {
    Route::get('/', fn () => redirect()->route('visitor'))->name('entry');

    Route::view('/link-invalid', 'external.link-invalid')->name('link-invalid');
    Route::view('/session-revoked', 'external.session-revoked')->name('session-revoked');

    // Signed single-use magic link click (does NOT authenticate — dispatches Email OTP)
    Route::get('/access/{uuid}', [MagicLinkController::class, 'click'])
        ->middleware(['signed', 'throttle:external-link'])
        ->name('access.click');

    // Email OTP verification (consumes magic link atomically + binds device cookie)
    Route::get('/otp/{challenge:uuid}', [ExternalOtpController::class, 'show'])
        ->name('otp.show');
    Route::post('/otp/{challenge:uuid}', [ExternalOtpController::class, 'verify'])
        ->middleware('throttle:external-otp')
        ->name('otp.verify');

    // High-stakes action Step-Up OTP re-authentication
    Route::middleware(['auth:external', 'external.zt', 'external.scope'])->group(function (): void {
        Route::get('/step-up/{purpose}', [StepUpOtpController::class, 'show'])->name('step-up.show');
        Route::post('/step-up/{challenge:uuid}', [StepUpOtpController::class, 'verify'])
            ->middleware('throttle:external-otp')
            ->name('step-up.verify');
    });
});
