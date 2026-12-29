<?php

declare(strict_types=1);

namespace App\Livewire\Student;

use App\Actions\Applications\AcceptStudentOfferAction;
use App\Actions\Applications\NotifyApplicationPicAction;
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

    public string $picMode = 'existing'; // 'existing' | 'new'

    public string $pic_name = '';

    public string $pic_email = '';

    public string $pic_job_title = '';

    public string $pic_phone = '';

    public string $pic_role = 'CHR'; // 'CHR' | 'CSV' | 'BOTH'

    public ?string $flash = null;

    public ?string $error = null;

    public function updatedSelectedCompanyId(): void
    {
        $this->reset(['selectedOpeningId', 'selectedContactId']);
    }

    public function apply(SubmitApplicationAction $action): void
    {
        $this->reset(['flash', 'error']);

        $rules = [
            'selectedCompanyId' => ['required', 'integer', 'exists:companies,id'],
            'selectedOpeningId' => ['nullable', 'integer', 'exists:internship_openings,id'],
            'picMode' => ['required', 'in:existing,new'],
        ];

        if ($this->picMode === 'existing') {
            $rules['selectedContactId'] = ['required', 'integer', 'exists:company_contacts,id'];
        } else {
            $rules['pic_name'] = ['required', 'string', 'max:150'];
            $rules['pic_email'] = ['required', 'email', 'max:191'];
            $rules['pic_job_title'] = ['required', 'string', 'max:120'];
            $rules['pic_phone'] = ['required', 'string', 'max:30'];
            $rules['pic_role'] = ['required', 'in:CHR,CSV,BOTH'];
        }

        $this->validate($rules);

        try {
            $student = auth('web')->user()->studentProfile()->firstOrFail();
            $company = Company::query()->findOrFail($this->selectedCompanyId);
            $opening = $this->selectedOpeningId ? InternshipOpening::query()->findOrFail($this->selectedOpeningId) : null;

            if ($this->picMode === 'existing') {
                $contact = CompanyContact::query()->findOrFail($this->selectedContactId);
                $app = $action->execute($student, $company, $contact, $opening);
            } else {
                $app = $action->execute($student, $company, null, $opening, [
                    'name' => $this->pic_name,
                    'email' => $this->pic_email,
                    'job_title' => $this->pic_job_title,
                    'phone' => $this->pic_phone,
                    'pic_role' => $this->pic_role,
                ]);
            }

            $this->reset([
                'selectedCompanyId',
                'selectedOpeningId',
                'selectedContactId',
                'picMode',
                'pic_name',
                'pic_email',
                'pic_job_title',
                'pic_phone',
                'pic_role',
            ]);
            $this->picMode = 'existing';
            $this->pic_role = 'CHR';

            $this->flash = "Application {$app->reference_no} submitted! Formal email with Cover Letter PDF attached and passwordless portal access sent to {$app->contact->email}.";
        } catch (Throwable $e) {
            $this->error = $e->getMessage();
        }
    }

    public function notifyPic(int $applicationId, NotifyApplicationPicAction $action): void
    {
        $this->reset(['flash', 'error']);

        try {
            $user = auth('web')->user();
            $student = $user->studentProfile()->firstOrFail();
            $app = Application::query()
                ->where('student_profile_id', $student->id)
                ->findOrFail($applicationId);

            $updated = $action->execute($app, $user);
            $this->flash = "Reminder sent to {$updated->contact->name} ({$updated->contact->email}) with your Cover Letter PDF attached.";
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

        $notifyStates = [];
        foreach ($applications as $app) {
            $notifyStates[$app->id] = NotifyApplicationPicAction::availability($app);
        }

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
            'notifyStates' => $notifyStates,
            'companies' => $companies,
            'contacts' => $contacts,
            'openings' => $openings,
        ]);
    }
}
