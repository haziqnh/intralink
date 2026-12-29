<?php

declare(strict_types=1);

namespace App\Livewire\Student;

use App\Actions\Companies\RequestNewCompanyAction;
use App\Enums\ContactCategory;
use App\Enums\VerificationStatus;
use App\Models\Company;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class CompanyDirectoryAndRequest extends Component
{
    public bool $showWizard = false;

    public int $step = 1;

    public string $search = '';

    public ?string $flash = null;

    // Step 1: Company Info
    public string $name = '';

    public string $ssm_number = '';

    public string $nature_of_business = '';

    public string $address_line_1 = '';

    public string $city = '';

    public string $state = 'Selangor';

    public string $postcode = '';

    public string $office_tel = '';

    public string $email = '';

    // Step 2: Contact Info
    public string $contact_category = 'HR';

    public string $contact_name = '';

    public string $contact_job_title = '';

    public string $contact_phone = '';

    public string $contact_email = '';

    public function nextStep(): void
    {
        $this->validate([
            'name' => ['required', 'string', 'max:180'],
            'ssm_number' => ['required', 'string', 'max:40', 'unique:companies,ssm_number'],
            'nature_of_business' => ['required', 'string', 'max:180'],
            'address_line_1' => ['required', 'string', 'max:200'],
            'city' => ['required', 'string', 'max:100'],
            'state' => ['required', 'string', 'max:60'],
            'postcode' => ['required', 'string', 'max:10'],
            'office_tel' => ['required', 'string', 'max:30'],
            'email' => ['required', 'email', 'max:191'],
        ]);

        $this->step = 2;
    }

    public function submitRequest(RequestNewCompanyAction $action): void
    {
        $this->validate([
            'contact_category' => ['required', 'in:GENERAL,HR,TRAINING,OTHERS'],
            'contact_name' => ['required', 'string', 'max:150'],
            'contact_job_title' => ['required', 'string', 'max:120'],
            'contact_phone' => ['required', 'string', 'max:30'],
            'contact_email' => ['required', 'email', 'max:191'],
        ]);

        $student = auth('web')->user()->studentProfile()->firstOrFail();

        $action->execute(
            $student,
            [
                'name' => $this->name,
                'ssm_number' => $this->ssm_number,
                'nature_of_business' => $this->nature_of_business,
                'address_line_1' => $this->address_line_1,
                'city' => $this->city,
                'state' => $this->state,
                'postcode' => $this->postcode,
                'office_tel' => $this->office_tel,
                'email' => $this->email,
            ],
            [
                'category' => ContactCategory::from($this->contact_category),
                'name' => $this->contact_name,
                'job_title' => $this->contact_job_title,
                'phone' => $this->contact_phone,
                'email' => $this->contact_email,
            ]
        );

        $this->reset(['showWizard', 'step', 'name', 'ssm_number', 'nature_of_business', 'address_line_1', 'city', 'postcode', 'office_tel', 'email', 'contact_name', 'contact_job_title', 'contact_phone', 'contact_email']);
        $this->flash = 'Company request submitted as PENDING. Unit INTRA must verify both the company and contact before applications are allowed.';
    }

    public function render(): View
    {
        $student = auth('web')->user()->studentProfile()->firstOrFail();

        $verifiedCompanies = Company::query()
            ->where('verification_status', VerificationStatus::Verified->value)
            ->when($this->search !== '', fn ($q) => $q->where('name', 'like', '%'.$this->search.'%'))
            ->withCount(['openings', 'contacts' => fn ($q) => $q->where('is_active', true)->where('verification_status', VerificationStatus::Verified->value)])
            ->orderBy('name')
            ->get();

        $myRequests = Company::query()
            ->where('requested_by_student_id', $student->id)
            ->latest()
            ->get();

        return view('livewire.student.company-directory-and-request', [
            'verifiedCompanies' => $verifiedCompanies,
            'myRequests' => $myRequests,
        ]);
    }
}
