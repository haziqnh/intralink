<?php

declare(strict_types=1);

use App\Http\Controllers\Auth\DemoSwitcherController;
use App\Http\Controllers\Auth\StaffLoginController;
use App\Http\Controllers\Auth\StudentLoginController;
use App\Http\Controllers\Documents\CoverLetterController;
use App\Http\Controllers\Documents\DocumentDownloadController;
use App\Http\Controllers\LandingController;
use Illuminate\Support\Facades\Route;

// Public ECITIE2-style 3-card landing & visitor guidance
Route::get('/', [LandingController::class, 'index'])->name('home');
Route::get('/visitor', [LandingController::class, 'visitor'])->name('visitor');

// Internal auth routes (web guard only — external users rejected)
Route::middleware('guest:web')->group(function (): void {
    Route::get('/student/login', [StudentLoginController::class, 'show'])->name('student.login');
    Route::post('/student/login', [StudentLoginController::class, 'store'])->middleware('throttle:10,1')->name('student.login.store');

    Route::get('/staff/login', [StaffLoginController::class, 'show'])->name('staff.login');
    Route::post('/staff/login', [StaffLoginController::class, 'store'])->middleware('throttle:10,1')->name('staff.login.store');
});

Route::post('/logout', [StudentLoginController::class, 'destroy'])->middleware('auth:web')->name('logout');

// Local-only Quick Demo Switcher (404 when DEMO_SWITCHER_ENABLED=false or APP_ENV=production)
Route::post('/demo/switch/{persona}', DemoSwitcherController::class)
    ->middleware('demo.switcher')
    ->name('demo.switch');

// Cover Letter PDF download (authorized via ApplicationPolicy)
Route::get('/applications/{application}/cover-letter', [CoverLetterController::class, 'download'])
    ->middleware('auth:web')
    ->name('applications.cover-letter');

// Private AES-256-GCM encrypted document streaming download (web or external guard)
Route::get('/documents/{document:uuid}/download', [DocumentDownloadController::class, 'download'])
    ->middleware(['auth:web,external', 'throttle:document-download'])
    ->name('documents.download');
