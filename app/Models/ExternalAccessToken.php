<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ExternalTokenStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExternalAccessToken extends Model
{
    use HasFactory;

    protected $fillable = [
        'uuid',
        'user_id',
        'company_id',
        'contact_id',
        'role_scope',
        'placement_scope_ids',
        'action_scope',
        'token_hash',
        'status',
        'expires_at',
        'clicked_at',
        'consumed_at',
        'revoked_at',
        'revoked_by',
        'revoke_reason',
        'issued_by',
        'issued_ip',
        'consumed_ip',
        'consumed_ua_hash',
    ];

    protected $hidden = ['token_hash'];

    protected function casts(): array
    {
        return [
            'placement_scope_ids' => 'array',
            'status' => ExternalTokenStatus::class,
            'expires_at' => 'datetime',
            'clicked_at' => 'datetime',
            'consumed_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public function isUsable(): bool
    {
        return in_array($this->status, [ExternalTokenStatus::Issued, ExternalTokenStatus::Clicked, ExternalTokenStatus::OtpPending], true)
            && $this->revoked_at === null
            && $this->expires_at->isFuture();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(CompanyContact::class, 'contact_id');
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(ExternalSession::class);
    }

    public function otpChallenges(): HasMany
    {
        return $this->hasMany(OtpChallenge::class);
    }

    public function revoker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'revoked_by');
    }

    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }
}
