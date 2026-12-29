<?php

declare(strict_types=1);

namespace App\Livewire\Student;

use App\Actions\Applications\AcceptStudentOfferAction;
use App\Actions\Applications\SubmitApplicationAction;
use App\Enums\ApplicationStatus;
use App\Enums\VerificationStatus;
use App\Models\Application;
use App\Models\Company;
use App\Models\CompanyContact;
use App\Models\InternshipOpening;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use Throwable;

class ApplicationsManager extends Component
{
    public ?int $selectedCompanyId = null;

    public ?int $selectedOpeningId = null;

    public ?int $selectedContactId = null;

    public ?string $flash = null;

    public ?string $error = null;

    public function apply(SubmitApplicationAction $action): void
    {
        $this->reset(['flash', 'error']);

        $this->validate([
            'selectedCompanyId' => ['required', 'integer', 'exists:companies,id'],
            'selectedContactId' => ['required', 'integer', 'exists:company_contacts,id'],
            'selectedOpeningId' => ['nullable', 'integer', 'exists:internship_openings,id'],
        ]);

        try {
            $student = auth('web')->user()->studentProfile()->firstOrFail();
            $company = Company::query()->findOrFail($this->selectedCompanyId);
            $contact = CompanyContact::query()->findOrFail($this->selectedContactId);
            $opening = $this->selectedOpeningId ? InternshipOpening::query()->findOrFail($this->selectedOpeningId) : null;

            $app = $action->execute($student, $company, $contact, $opening);
            $this->reset(['selectedCompanyId', 'selectedOpeningId', 'selectedContactId']);
            $this->flash = "Application {$app->reference_no} submitted! ECITIE2 Cover Letter PDF generated with PDPA-masked NRIC.";
        } catch (Throwable $e) {
            $this->error = $e->getMessage();
        }
    }

    public function acceptOffer(int $applicationId, AcceptStudentOfferAction $action): void
    {
        $this->reset(['flash', 'error']);

        try {
            $student = auth('web')->user()->studentProfile()->firstOrFail();
            $app = Application::query()->where('student_profile_id', $student->id)->findOrFail($applicationId);
            $result = $action->execute($app);
            $this->flash = "Offer accepted! {$result['locked_out_count']} sibling application(s) locked out.";
        } catch (Throwable $e) {
            $this->error = $e->getMessage();
        }
    }

    public function declineOffer(int $applicationId): void
    {
        $student = auth('web')->user()->studentProfile()->firstOrFail();
        $app = Application::query()->where('student_profile_id', $student->id)->where('status', ApplicationStatus::Offered->value)->findOrFail($applicationId);
        $app->forceFill(['status' => ApplicationStatus::DeclinedByStudent, 'student_responded_at' => now()])->save();
        $this->flash = "Offer from {$app->company->name} declined.";
    }

    public function render(): View
    {
        $student = auth('web')->user()->studentProfile()->with('semester')->firstOrFail();

        $applications = Application::query()
            ->where('student_profile_id', $student->id)
            ->with(['company', 'opening', 'contact'])
            ->latest()
            ->get();

        $companies = Company::query()
            ->where('verification_status', VerificationStatus::Verified->value)
            ->orderBy('name')
            ->get();

        $contacts = $this->selectedCompanyId
            ? CompanyContact::query()
                ->where('company_id', $this->selectedCompanyId)
                ->where('verification_status', VerificationStatus::Verified->value)
                ->where('is_active', true)
                ->get()
            : collect();

        $openings = $this->selectedCompanyId
            ? InternshipOpening::query()
                ->where('company_id', $this->selectedCompanyId)
                ->where('semester_id', $student->semester_id)
                ->where('status', 'OPEN')
                ->get()
            : collect();

        return view('livewire.student.applications-manager', [
            'student' => $student,
            'applications' => $applications,
            'companies' => $companies,
            'contacts' => $contacts,
            'openings' => $openings,
        ]);
    }
}
