<?php

declare(strict_types=1);

namespace App\Filament\Hr\Resources\CompanyCsvAccessResource\Pages;

use App\Actions\ZeroTrust\IssueExternalMagicLinkAction;
use App\Enums\UserRole;
use App\Enums\VerificationStatus;
use App\Filament\Hr\Resources\CompanyCsvAccessResource;
use App\Models\CompanyContact;
use App\Services\ZeroTrust\ExternalSessionContext;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;
use Throwable;

class ManageCompanyCsvAccess extends ManageRecords
{
    protected static string $resource = CompanyCsvAccessResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('invite_csv')
                ->label('Issue [CSV] Magic Link')
                ->icon(Heroicon::PaperAirplane)
                ->schema([
                    Select::make('contact_id')
                        ->label('Verified Company Supervisor')
                        ->options(function () {
                            $companyId = app(ExternalSessionContext::class)->companyId();

                            return CompanyContact::query()
                                ->where('company_id', $companyId ?? 0)
                                ->where('is_active', true)
                                ->where('verification_status', VerificationStatus::Verified->value)
                                ->whereHas('user', fn ($q) => $q->role(UserRole::CompanySupervisor->value, 'external'))
                                ->pluck('name', 'id');
                        })
                        ->required(),
                ])
                ->action(function (array $data, IssueExternalMagicLinkAction $issueAction): void {
                    try {
                        $contact = CompanyContact::query()->findOrFail($data['contact_id']);
                        $issueAction->execute($contact, UserRole::CompanySupervisor, 'SUPERVISOR_ACCESS', null, auth('external')->user());
                        Notification::make()->title('Magic link sent to verified supervisor email (Mailpit)')->success()->send();
                    } catch (Throwable $e) {
                        Notification::make()->title('Cannot issue link')->body($e->getMessage())->danger()->send();
                    }
                }),
        ];
    }
}
