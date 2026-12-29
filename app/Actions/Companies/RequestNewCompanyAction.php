<?php

declare(strict_types=1);

namespace App\Actions\Companies;

use App\Enums\ContactCategory;
use App\Enums\VerificationStatus;
use App\Models\Company;
use App\Models\CompanyContact;
use App\Models\StudentProfile;
use Illuminate\Support\Facades\DB;

class RequestNewCompanyAction
{
    /**
     * @param  array<string, mixed>  $companyData
     * @param  array<string, mixed>  $contactData
     * @return array{company: Company, contact: CompanyContact}
     */
    public function execute(StudentProfile $student, array $companyData, array $contactData): array
    {
        return DB::transaction(function () use ($student, $companyData, $contactData): array {
            $company = Company::query()->create([
                'parent_company_name' => $companyData['parent_company_name'] ?? null,
                'name' => $companyData['name'],
                'ssm_number' => $companyData['ssm_number'],
                'nature_of_business' => $companyData['nature_of_business'],
                'address_line_1' => $companyData['address_line_1'],
                'address_line_2' => $companyData['address_line_2'] ?? null,
                'city' => $companyData['city'],
                'state' => $companyData['state'],
                'postcode' => $companyData['postcode'],
                'office_tel' => $companyData['office_tel'],
                'fax' => $companyData['fax'] ?? null,
                'email' => strtolower(trim((string) $companyData['email'])),
                'website' => $companyData['website'] ?? null,
                'default_work_mode' => $companyData['default_work_mode'] ?? 'ON_SITE',
                'verification_status' => VerificationStatus::Pending,
                'requested_by_student_id' => $student->id,
            ]);

            $contact = CompanyContact::query()->create([
                'company_id' => $company->id,
                'user_id' => null,
                'category' => $contactData['category'] ?? ContactCategory::Hr,
                'name' => $contactData['name'],
                'job_title' => $contactData['job_title'],
                'phone' => $contactData['phone'],
                'fax' => $contactData['fax'] ?? null,
                'email' => strtolower(trim((string) $contactData['email'])),
                'is_active' => false,
                'verification_status' => VerificationStatus::Pending,
                'requested_by_user_id' => $student->user_id,
            ]);

            return ['company' => $company, 'contact' => $contact];
        });
    }
}
