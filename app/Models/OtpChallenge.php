<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\MfaDriver;
use App\Enums\OtpPurpose;
use App\Enums\OtpStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OtpChallenge extends Model
{
    use HasFactory;

    protected $fillable = [
        'uuid',
        'user_id',
        'external_access_token_id',
        'external_session_id',
        'purpose',
        'channel',
        'code_hash',
        'attempts',
        'max_attempts',
        'status',
        'expires_at',
        'verified_at',
        'ip_address',
        'ua_hash',
    ];

    protected $hidden = ['code_hash'];

    protected function casts(): array
    {
        return [
            'purpose' => OtpPurpose::class,
            'channel' => MfaDriver::class,
            'status' => OtpStatus::class,
            'attempts' => 'integer',
            'max_attempts' => 'integer',
            'expires_at' => 'datetime',
            'verified_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function accessToken(): BelongsTo
    {
        return $this->belongsTo(ExternalAccessToken::class, 'external_access_token_id');
    }

    public function externalSession(): BelongsTo
    {
        return $this->belongsTo(ExternalSession::class, 'external_session_id');
    }
}
