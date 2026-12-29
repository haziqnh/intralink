<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExternalSession extends Model
{
    use HasFactory;

    protected $fillable = [
        'uuid',
        'user_id',
        'company_id',
        'contact_id',
        'external_access_token_id',
        'laravel_session_id',
        'device_cookie_hash',
        'ua_hash',
        'last_ip',
        'idle_expires_at',
        'absolute_expires_at',
        'last_activity_at',
        'step_up_verified_at',
        'step_up_purpose',
        'step_up_expires_at',
        'revoked_at',
        'revoked_by',
        'revoke_reason',
    ];

    protected $hidden = ['device_cookie_hash', 'ua_hash'];

    protected function casts(): array
    {
        return [
            'idle_expires_at' => 'datetime',
            'absolute_expires_at' => 'datetime',
            'last_activity_at' => 'datetime',
            'step_up_verified_at' => 'datetime',
            'step_up_expires_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public function isActive(): bool
    {
        return $this->revoked_at === null
            && $this->idle_expires_at->isFuture()
            && $this->absolute_expires_at->isFuture();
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

    public function token(): BelongsTo
    {
        return $this->belongsTo(ExternalAccessToken::class, 'external_access_token_id');
    }

    public function otpChallenges(): HasMany
    {
        return $this->hasMany(OtpChallenge::class);
    }
}
