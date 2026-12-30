<?php

declare(strict_types=1);

use App\Livewire\Student\AppealsManager;
use App\Livewire\Student\ApplicationsManager;
use App\Livewire\Student\BriefingList;
use App\Livewire\Student\CompanyDirectoryAndRequest;
use App\Livewire\Student\DashboardOverview;
use App\Livewire\Student\IndustrialReportUploader;
use App\Livewire\Student\LogbookEntryEditor;
use App\Livewire\Student\MonthlySummaryManager;
use App\Livewire\Student\PresentationAndGradesView;
use App\Livewire\Student\ReportDutyForm;
use App\Livewire\Student\SmartRecommenderBoard;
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
        Route::get('/monthly-summary', MonthlySummaryManager::class)->name('monthly-summary');
        Route::view('/policy-assistant', 'student.policy-assistant')->name('policy-assistant');

        Route::get('/recommendations', SmartRecommenderBoard::class)->name('recommendations');
        Route::get('/appeals', AppealsManager::class)->name('appeals');
        Route::get('/industrial-report', IndustrialReportUploader::class)->name('industrial-report');
        Route::get('/presentation', PresentationAndGradesView::class)->name('presentation');
    });
