<?php

declare(strict_types=1);

use App\Livewire\Student\ApplicationsManager;
use App\Livewire\Student\BriefingList;
use App\Livewire\Student\CompanyDirectoryAndRequest;
use App\Livewire\Student\DashboardOverview;
use App\Livewire\Student\LogbookEntryEditor;
use App\Livewire\Student\ReportDutyForm;
use Illuminate\Support\Facades\Route;

Route::prefix('student')
    ->name('student.')
    ->middleware(['auth:web', 'active:web', 'role:student,web'])
    ->group(function (): void {
        Route::redirect('/', '/student/dashboard');
        Route::get('/dashboard', DashboardOverview::class)->name('dashboard');
        Route::get('/briefings', BriefingList::class)->name('briefings');
        Route::get('/companies', CompanyDirectoryAndRequest::class)->name('companies');
        Route::get('/applications', ApplicationsManager::class)->name('applications');
        Route::get('/report-duty', ReportDutyForm::class)->name('report-duty');
        Route::get('/logbook', LogbookEntryEditor::class)->name('logbook');

        // Clean Phase 3–5 navigation placeholders so zero 404 links exist in Phase 1
        Route::view('/recommendations', 'student.placeholder', [
            'title' => 'Smart Internship Recommender & Fit Score',
            'phase' => 'Phase 4',
            'description' => 'Hybrid 6-factor explainable Fit Score matching (Programme 25%, Skills 20%, CGPA 15%, Semantic 15%, Alumni 15%, Location/Mode 10%) is scheduled for Phase 4.',
        ])->name('recommendations');

        Route::view('/policy-assistant', 'student.placeholder', [
            'title' => '24/7 INTRA Policy Assistant (RAG)',
            'phase' => 'Phase 3',
            'description' => 'MySQL 8 FULLTEXT + local Ollama cosine RAG chatbot with citations and anti-hallucination refusal is scheduled for Phase 3.',
        ])->name('policy-assistant');

        Route::view('/appeals', 'student.placeholder', [
            'title' => 'Appeals & Requests',
            'phase' => 'Phase 5',
            'description' => 'Student appeal submission and Unit INTRA decision UI is scheduled for Phase 5. Seeded appeals are already visible in Unit INTRA (/admin).',
        ])->name('appeals');

        Route::view('/industrial-report', 'student.placeholder', [
            'title' => 'Industrial Report Upload',
            'phase' => 'Phase 2 / Phase 5',
            'description' => 'Encrypted AES-256-GCM Industrial Report PDF upload and versioning activates in Phase 2/5.',
        ])->name('industrial-report');

        Route::view('/presentation', 'student.placeholder', [
            'title' => 'Presentation Schedule & Final Results',
            'phase' => 'Phase 5',
            'description' => 'Read-only presentation schedule and final grade release view (CSV evaluation scores and remarks remain hidden until GRADED) activates in Phase 5.',
        ])->name('presentation');
    });
