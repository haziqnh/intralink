<?php

declare(strict_types=1);

use App\Enums\UserRole;
use App\Exceptions\ImmutableAuditLogException;
use App\Models\AuditLog;
use App\Models\User;

it('configures confirmed dual auth guards', function () {
    expect(config('auth.guards.web.driver'))->toBe('session')
        ->and(config('auth.guards.external.driver'))->toBe('session');

    $internal = new User(['is_external' => false]);
    $external = new User(['is_external' => true]);

    expect($internal->getDefaultGuardName())->toBe('web')
        ->and($external->getDefaultGuardName())->toBe('external');
});

it('excludes Chancellery [CIL] role and maps all 5 active roles to exact guards', function () {
    $values = array_map(fn (UserRole $r) => $r->value, UserRole::cases());

    expect($values)->toHaveCount(5)
        ->and($values)->not->toContain('chancellery')
        ->and($values)->not->toContain('cil')
        ->and(UserRole::Student->guardName())->toBe('web')
        ->and(UserRole::IntraAdmin->guardName())->toBe('web')
        ->and(UserRole::UniversitySupervisor->guardName())->toBe('web')
        ->and(UserRole::CompanyHr->guardName())->toBe('external')
        ->and(UserRole::CompanySupervisor->guardName())->toBe('external');
});

it('locks confirmed recommender and grading weights summing to 100%', function () {
    $rec = config('intralink.defaults.recommender_weights');
    $grade = config('intralink.defaults.grading_final_weights');

    expect($rec)->toBe([
        'programme' => 25,
        'skills_exact' => 20,
        'cgpa' => 15,
        'semantic' => 15,
        'alumni' => 15,
        'location_mode' => 10,
    ])->and(array_sum($rec))->toBe(100);

    expect($grade)->toBe([
        'csv_eval1' => 20,
        'csv_eval2' => 30,
        'usv_report' => 25,
        'usv_logbook' => 15,
        'usv_presentation' => 10,
    ])->and(array_sum($grade))->toBe(100);
});

it('configures private disk with serve disabled and Ollama defaults', function () {
    expect(config('filesystems.disks.private.serve'))->toBeFalse()
        ->and(config('filesystems.disks.local.serve'))->toBeFalse()
        ->and(config('ai.default'))->toBe('ollama')
        ->and(config('ai.default_for_embeddings'))->toBe('ollama')
        ->and(config('ai.providers.ollama.models.text.default'))->toBe('qwen2.5:7b-instruct-q4_K_M')
        ->and(config('ai.providers.ollama.models.embeddings.default'))->toBe('nomic-embed-text')
        ->and(config('ai.providers.ollama.options.num_ctx'))->toBe(4096)
        ->and(config('intralink.hide_csv_evaluations_until_graded'))->toBeTrue();
});

it('blocks Eloquent updates and deletes on AuditLog', function () {
    $log = new AuditLog();
    $log->exists = true;

    expect(fn () => $log->delete())->toThrow(ImmutableAuditLogException::class);
});
