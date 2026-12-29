<?php

declare(strict_types=1);

use App\Actions\Audit\VerifyAuditChainAction;
use App\Exceptions\ImmutableAuditLogException;
use App\Models\AuditLog;
use App\Services\Audit\AuditRedactor;
use App\Services\Audit\CanonicalJson;
use App\Services\Audit\HashChainedAuditService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(DatabaseSeeder::class);
});

it('canonicalizes JSON keys deterministically and redacts secrets and NRICs', function () {
    $a = CanonicalJson::encode(['z' => 1, 'a' => ['y' => 2, 'b' => 3]]);
    $b = CanonicalJson::encode(['a' => ['b' => 3, 'y' => 2], 'z' => 1]);
    expect($a)->toBe($b);

    $redacted = AuditRedactor::redact([
        'status' => 'VERIFIED',
        'nric' => '030415-10-5123',
        'password' => 'secret123',
        'nested' => ['otp' => '123456', 'raw_token' => 'abc', 'keep' => 'ok'],
    ]);

    expect($redacted['nric'])->toBe('[REDACTED]')
        ->and($redacted['password'])->toBe('[REDACTED]')
        ->and($redacted['nested']['otp'])->toBe('[REDACTED]')
        ->and($redacted['nested']['raw_token'])->toBe('[REDACTED]')
        ->and($redacted['nested']['keep'])->toBe('ok');
});

it('verifies intact seeded SHA-256 chain and detects simulated DB tampering at exact seq_no', function () {
    $verifier = app(VerifyAuditChainAction::class);

    $pass = $verifier->execute();
    expect($pass->intact)->toBeTrue()
        ->and($pass->checkedCount)->toBeGreaterThanOrEqual(9);

    // Append new redacted row via service
    $row = app(HashChainedAuditService::class)->record(
        eventType: 'security.test_event',
        subjectType: 'System',
        subjectId: 42,
        after: ['ok' => true, 'nric' => '999999-99-9999'],
        reason: 'Clean verification event',
    );
    expect($row->after_values['nric'])->toBe('[REDACTED]');
    expect($verifier->execute()->intact)->toBeTrue();

    // Eloquent blocks mutation
    expect(fn () => $row->update(['reason' => 'hack']))->toThrow(ImmutableAuditLogException::class);

    // MySQL 8 triggers block raw SQL UPDATE/DELETE
    expect(fn () => DB::table('audit_logs')->where('seq_no', $row->seq_no)->update(['reason' => 'hack']))
        ->toThrow(Illuminate\Database\QueryException::class, 'append-only');
    expect(fn () => DB::table('audit_logs')->where('seq_no', $row->seq_no)->delete())
        ->toThrow(Illuminate\Database\QueryException::class, 'append-only');

    // Simulate rogue DBA tamper & verify exact seq_no detected
    Artisan::call('intralink:demo-tamper-audit', ['--simulate' => true]);
    $tampered = $verifier->execute();
    expect($tampered->intact)->toBeFalse()
        ->and($tampered->brokenSeqNo)->toBe($row->seq_no)
        ->and($tampered->failureReason)->toBe('ROW_HASH_TAMPERED');

    // Restore cleanly and verify green again
    Artisan::call('intralink:demo-tamper-audit', ['--restore' => true]);
    expect($verifier->execute()->intact)->toBeTrue();
});
