<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources\AuditLogResource\Pages;

use App\Actions\Audit\VerifyAuditChainAction;
use App\Filament\Admin\Resources\AuditLogResource;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

class ManageAuditLogs extends ManageRecords
{
    protected static string $resource = AuditLogResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('verify_integrity')
                ->label('Verify Integrity')
                ->icon(Heroicon::ShieldCheck)
                ->color('success')
                ->action(function (VerifyAuditChainAction $verifier): void {
                    $result = $verifier->execute();

                    if ($result->intact) {
                        Notification::make()
                            ->title("CHAIN INTACT — {$result->checkedCount} row(s) verified")
                            ->body(sprintf('Latest seq #%d · Tip: %s… · %.2f ms', $result->lastSeqNo, substr($result->tipHash, 0, 16), $result->durationMs))
                            ->success()
                            ->persistent()
                            ->send();
                    } else {
                        Notification::make()
                            ->title("TAMPERING DETECTED at seq_no = {$result->brokenSeqNo}!")
                            ->body("Reason: {$result->failureReason} (verified {$result->checkedCount} prior row(s) in {$result->durationMs} ms).")
                            ->danger()
                            ->persistent()
                            ->send();
                    }
                }),
        ];
    }
}
