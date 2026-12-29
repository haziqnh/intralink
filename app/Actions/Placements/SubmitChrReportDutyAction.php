<?php

declare(strict_types=1);

namespace App\Actions\Placements;

use App\Enums\ContactCategory;
use App\Enums\VerificationStatus;
use App\Models\CompanyContact;
use App\Models\Placement;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class SubmitChrReportDutyAction
{
    public function __construct(
        private readonly ActivateIntraPlacementAction $activator
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>|null  $newCsvData
     */
    public function execute(
        Placement $placement,
        User $hrUser,
        array $data,
        ?CompanyContact $existingCsv = null,
        ?array $newCsvData = null
    ): Placement {
        DB::transaction(function () use ($placement, $hrUser, $data, $existingCsv, $newCsvData): void {
            $csvContact = $existingCsv;

            if (! $csvContact && $newCsvData !== null) {
                $csvContact = CompanyContact::query()->create([
                    'company_id' => $placement->company_id,
                    'user_id' => null,
                    'category' => ContactCategory::Training,
                    'name' => $newCsvData['name'],
                    'job_title' => $newCsvData['job_title'] ?? 'Company Supervisor',
                    'phone' => $newCsvData['phone'],
                    'email' => strtolower(trim((string) $newCsvData['email'])),
                    'is_active' => false,
                    'verification_status' => VerificationStatus::Pending,
                    'requested_by_user_id' => $hrUser->id,
                ]);
            }

            $duty = $placement->reportDuty()->firstOrCreate(['placement_id' => $placement->id]);
            $siteDiff = (bool) ($data['chr_site_address_different'] ?? false);

            $duty->forceFill([
                'chr_main_office_confirmed' => (bool) ($data['chr_main_office_confirmed'] ?? true),
                'chr_site_address_different' => $siteDiff,
                'chr_actual_location_address' => $siteDiff ? ($data['chr_actual_location_address'] ?? null) : null,
                'chr_actual_state' => $siteDiff ? ($data['chr_actual_state'] ?? null) : null,
                'chr_actual_city' => $siteDiff ? ($data['chr_actual_city'] ?? null) : null,
                'chr_actual_postcode' => $siteDiff ? ($data['chr_actual_postcode'] ?? null) : null,
                'chr_company_branch' => $data['chr_company_branch'] ?? null,
                'chr_assigned_csv_contact_id' => $csvContact?->id,
                'chr_submitted_by' => $hrUser->id,
                'chr_submitted_at' => now(),
            ])->save();
        });

        return $this->activator->tryActivate($placement);
    }
}
