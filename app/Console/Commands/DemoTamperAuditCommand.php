<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class DemoTamperAuditCommand extends Command
{
    protected $signature = 'intralink:demo-tamper-audit
        {--simulate : Temporarily mutate the latest audit_logs row to demonstrate Verify Integrity detection}
        {--restore : Restore the original audit_logs row from local backup and verify triggers}';

    protected $description = 'Local academic demo helper to simulate and restore audit_logs tampering (blocked in production).';

    private const BACKUP_PATH = 'demo/audit_tamper_backup.json';

    public function handle(): int
    {
        if (app()->isProduction()) {
            $this->error('SECURITY BLOCK: intralink:demo-tamper-audit is prohibited when APP_ENV=production.');

            return self::FAILURE;
        }

        if ($this->option('simulate')) {
            return $this->simulate();
        }

        if ($this->option('restore')) {
            return $this->restore();
        }

        $this->warn('Specify either --simulate or --restore.');

        return self::INVALID;
    }

    private function simulate(): int
    {
        $row = DB::table('audit_logs')->orderByDesc('seq_no')->first();
        if (! $row) {
            $this->error('audit_logs is empty.');

            return self::FAILURE;
        }

        Storage::disk('private')->put(self::BACKUP_PATH, json_encode([
            'seq_no' => $row->seq_no,
            'reason' => $row->reason,
        ], JSON_THROW_ON_ERROR));

        $this->dropTriggers();
        try {
            DB::table('audit_logs')
                ->where('seq_no', $row->seq_no)
                ->update(['reason' => '[SIMULATED_TAMPER] Altered directly in DB']);
        } finally {
            $this->recreateTriggers();
        }

        $this->warn("Simulated DB tamper applied to audit_logs seq_no={$row->seq_no}. Run Verify Integrity in /admin to detect it.");

        return self::SUCCESS;
    }

    private function restore(): int
    {
        if (! Storage::disk('private')->exists(self::BACKUP_PATH)) {
            $this->error('No tamper backup found.');

            return self::FAILURE;
        }

        $backup = json_decode((string) Storage::disk('private')->get(self::BACKUP_PATH), true, 512, JSON_THROW_ON_ERROR);

        $this->dropTriggers();
        try {
            DB::table('audit_logs')
                ->where('seq_no', $backup['seq_no'])
                ->update(['reason' => $backup['reason']]);
        } finally {
            $this->recreateTriggers();
        }

        Storage::disk('private')->delete(self::BACKUP_PATH);
        $this->info("Restored audit_logs seq_no={$backup['seq_no']} and re-enabled append-only MySQL triggers.");

        return self::SUCCESS;
    }

    private function dropTriggers(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::unprepared('DROP TRIGGER IF EXISTS trg_audit_logs_prevent_update');
            DB::unprepared('DROP TRIGGER IF EXISTS trg_audit_logs_prevent_delete');
        }
    }

    private function recreateTriggers(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::unprepared(<<<'SQL'
                CREATE TRIGGER trg_audit_logs_prevent_update
                BEFORE UPDATE ON audit_logs
                FOR EACH ROW
                BEGIN
                    SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'INTRALink Security Violation: audit_logs is append-only; UPDATE is prohibited.';
                END
            SQL);

            DB::unprepared(<<<'SQL'
                CREATE TRIGGER trg_audit_logs_prevent_delete
                BEFORE DELETE ON audit_logs
                FOR EACH ROW
                BEGIN
                    SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'INTRALink Security Violation: audit_logs is append-only; DELETE is prohibited.';
                END
            SQL);
        }
    }
}
