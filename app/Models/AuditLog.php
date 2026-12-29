<?php

declare(strict_types=1);

namespace App\Models;

use App\Exceptions\ImmutableAuditLogException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Append-only SHA-256 hash-chained security audit ledger.
 * Dual-enforced by Eloquent guards here AND MySQL 8 BEFORE UPDATE / DELETE triggers.
 */
class AuditLog extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'audit_logs';

    protected $primaryKey = 'seq_no';

    public $incrementing = true;

    protected $fillable = [
        'event_uuid',
        'event_type',
        'actor_id',
        'actor_role',
        'actor_ip',
        'user_agent_hash',
        'subject_type',
        'subject_id',
        'before_values',
        'after_values',
        'reason',
        'metadata',
        'prev_hash',
        'hash',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'before_values' => 'array',
            'after_values' => 'array',
            'metadata' => 'array',
            'created_at' => 'immutable_datetime:Y-m-d\TH:i:s.u\Z',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new ImmutableAuditLogException('INTRALink Security Violation: audit_logs cannot be updated.');
        });

        static::deleting(function (): void {
            throw new ImmutableAuditLogException('INTRALink Security Violation: audit_logs cannot be deleted.');
        });
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
