<?php

declare(strict_types=1);

use App\Http\Controllers\Auth\DemoSwitcherController;
use App\Http\Controllers\Auth\StaffLoginController;
use App\Http\Controllers\Auth\StudentLoginController;
use App\Http\Controllers\Auth\StudentPasswordSetupController;
use App\Http\Controllers\Documents\CoverLetterController;
use App\Http\Controllers\Documents\DocumentDownloadController;
use App\Http\Controllers\LandingController;
use Illuminate\Support\Facades\Route;

// Public ECITIE2-style 3-card landing & visitor guidance + self-service magic link recovery
Route::get('/', [LandingController::class, 'index'])->name('home');
Route::get('/visitor', [LandingController::class, 'visitor'])->name('visitor');
Route::post('/visitor/request-link', [LandingController::class, 'requestMagicLink'])
    ->middleware('throttle:visitor-magic-link')
    ->name('visitor.request-link');

// Internal auth routes (web guard only — external users rejected)
Route::middleware('guest:web')->group(function (): void {
    Route::get('/student/login', [StudentLoginController::class, 'show'])->name('student.login');
    Route::post('/student/login', [StudentLoginController::class, 'store'])->middleware('throttle:10,1')->name('student.login.store');

    Route::get('/student/set-password/{token}', [StudentPasswordSetupController::class, 'show'])->name('student.password.setup');
    Route::post('/student/set-password', [StudentPasswordSetupController::class, 'store'])->middleware('throttle:10,1')->name('student.password.setup.store');

    Route::get('/staff/login', [StaffLoginController::class, 'show'])->name('staff.login');
    Route::post('/staff/login', [StaffLoginController::class, 'store'])->middleware('throttle:10,1')->name('staff.login.store');
});

Route::post('/logout', [StudentLoginController::class, 'destroy'])->middleware('auth:web')->name('logout');

// Local-only Quick Demo Switcher (404 when DEMO_SWITCHER_ENABLED=false or APP_ENV=production)
Route::post('/demo/switch/{persona}', DemoSwitcherController::class)
    ->middleware('demo.switcher')
    ->name('demo.switch');

// Cover Letter PDF inline preview (authorized via ApplicationPolicy for [S], [INTRA], [USV], [CHR], [CSV] PIC)
Route::get('/applications/{application}/cover-letter', [CoverLetterController::class, 'download'])
    ->middleware('auth:web,external')
    ->name('applications.cover-letter');

// Private AES-256-GCM encrypted document streaming download (web or external guard)
Route::get('/documents/{document:uuid}/download', [DocumentDownloadController::class, 'download'])
    ->middleware(['auth:web,external', 'throttle:document-download'])
    ->name('documents.download');
