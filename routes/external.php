<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

// Phase 2 mounts passwordless Zero-Trust magic-link, Email OTP, and Step-Up OTP routes here.
// External [CHR] and [CSV] Filament panels (/hr, /supervisor) strictly require the 'external' guard
// and have ->login(false) redirecting unauthenticated visitors to /visitor.
Route::prefix('external')->name('external.')->group(function (): void {
    Route::get('/', fn () => redirect()->route('visitor'))->name('entry');
});
