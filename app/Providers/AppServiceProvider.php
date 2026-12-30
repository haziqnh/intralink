<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\AlumniPlacement;
use App\Models\Appeal;
use App\Models\Application;
use App\Models\AuditLog;
use App\Models\BriefingSession;
use App\Models\Company;
use App\Models\CompanyContact;
use App\Models\Document;
use App\Models\Evaluation;
use App\Models\EvaluationAmendmentRequest;
use App\Models\ExternalAccessToken;
use App\Models\InternshipOpening;
use App\Models\LogbookEntry;
use App\Models\LogbookMonth;
use App\Models\Placement;
use App\Models\PolicyDocument;
use App\Models\Presentation;
use App\Models\StudentProfile;
use App\Models\SystemSetting;
use App\Observers\AlumniPlacementObserver;
use App\Observers\CompanyObserver;
use App\Observers\InternshipOpeningObserver;
use App\Observers\StudentProfileObserver;
use App\Observers\SystemSettingObserver;
use App\Policies\AppealPolicy;
use App\Policies\ApplicationPolicy;
use App\Policies\AuditLogPolicy;
use App\Policies\BriefingSessionPolicy;
use App\Policies\CompanyContactPolicy;
use App\Policies\CompanyPolicy;
use App\Policies\DocumentPolicy;
use App\Policies\EvaluationAmendmentPolicy;
use App\Policies\EvaluationPolicy;
use App\Policies\ExternalAccessPolicy;
use App\Policies\InternshipOpeningPolicy;
use App\Policies\LogbookEntryPolicy;
use App\Policies\LogbookMonthPolicy;
use App\Policies\PlacementPolicy;
use App\Policies\PolicyDocumentPolicy;
use App\Policies\PresentationPolicy;
use App\Services\ZeroTrust\ExternalSessionContext;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(ExternalSessionContext::class);
    }

    public function boot(): void
    {
        Gate::policy(BriefingSession::class, BriefingSessionPolicy::class);
        Gate::policy(Company::class, CompanyPolicy::class);
        Gate::policy(CompanyContact::class, CompanyContactPolicy::class);
        Gate::policy(InternshipOpening::class, InternshipOpeningPolicy::class);
        Gate::policy(Application::class, ApplicationPolicy::class);
        Gate::policy(Placement::class, PlacementPolicy::class);
        Gate::policy(LogbookEntry::class, LogbookEntryPolicy::class);
        Gate::policy(LogbookMonth::class, LogbookMonthPolicy::class);
        Gate::policy(Evaluation::class, EvaluationPolicy::class);
        Gate::policy(EvaluationAmendmentRequest::class, EvaluationAmendmentPolicy::class);
        Gate::policy(Appeal::class, AppealPolicy::class);
        Gate::policy(Presentation::class, PresentationPolicy::class);
        Gate::policy(Document::class, DocumentPolicy::class);
        Gate::policy(ExternalAccessToken::class, ExternalAccessPolicy::class);
        Gate::policy(PolicyDocument::class, PolicyDocumentPolicy::class);
        Gate::policy(AuditLog::class, AuditLogPolicy::class);

        StudentProfile::observe(StudentProfileObserver::class);
        Company::observe(CompanyObserver::class);
        InternshipOpening::observe(InternshipOpeningObserver::class);
        AlumniPlacement::observe(AlumniPlacementObserver::class);
        SystemSetting::observe(SystemSettingObserver::class);

        RateLimiter::for('external-link', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));
        RateLimiter::for('external-otp', fn (Request $request) => [
            Limit::perMinute(5)->by((string) $request->route('challenge').'|'.$request->ip()),
            Limit::perMinutes(15, 20)->by($request->ip()),
        ]);
        RateLimiter::for('document-download', fn (Request $request) => Limit::perMinute(30)->by(
            (string) (auth('external')->id() ?? auth('web')->id() ?? $request->ip())
        ));
        RateLimiter::for('visitor-magic-link', fn (Request $request) => [
            Limit::perMinutes(15, 3)->by(strtolower(trim((string) $request->input('email', ''))).'|'.$request->ip()),
            Limit::perMinutes(15, 10)->by($request->ip()),
        ]);
    }
}
