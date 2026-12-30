<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources\ExternalAccessTokenResource\Pages;

use App\Actions\ZeroTrust\IssueExternalMagicLinkAction;
use App\Enums\UserRole;
use App\Enums\VerificationStatus;
use App\Filament\Admin\Resources\ExternalAccessTokenResource;
use App\Models\CompanyContact;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;
use Throwable;

class ManageExternalAccessTokens extends ManageRecords
{
    protected static string $resource = ExternalAccessTokenResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('issue_link')
                ->label('Issue Magic Link')
                ->icon(Heroicon::PaperAirplane)
                ->schema([
                    Select::make('contact_id')
                        ->label('Verified External Contact')
                        ->options(fn () => CompanyContact::query()
                            ->with('company')
                            ->where('is_active', true)
                            ->where('verification_status', VerificationStatus::Verified->value)
                            ->get()
                            ->mapWithKeys(fn (CompanyContact $c) => [$c->id => "{$c->name} — {$c->company->name} ({$c->email})"]))
                        ->searchable()
                        ->required(),
                    Select::make('role_scope')
                        ->options([
                            UserRole::CompanyHr->value => 'Company HR [CHR]',
                            UserRole::CompanySupervisor->value => 'Company Supervisor [CSV]',
                        ])
                        ->required(),
                    TextInput::make('action_scope')->default('PORTAL_ACCESS')->required(),
                ])
                ->action(function (array $data, IssueExternalMagicLinkAction $issueAction): void {
                    try {
                        $contact = CompanyContact::query()->findOrFail($data['contact_id']);
                        $issueAction->execute($contact, UserRole::from($data['role_scope']), $data['action_scope'], null, auth('web')->user());
                        Notification::make()->title('Magic link dispatched to Mailpit')->success()->send();
                    } catch (Throwable $e) {
                        Notification::make()->title('Cannot issue magic link')->body($e->getMessage())->danger()->send();
                    }
                }),
        ];
    }
}
