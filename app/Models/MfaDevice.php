<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\MfaDriver;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MfaDevice extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'driver',
        'label',
        'secret_encrypted',
        'recovery_codes_encrypted',
        'is_primary',
        'confirmed_at',
        'last_used_at',
    ];

    protected $hidden = [
        'secret_encrypted',
        'recovery_codes_encrypted',
    ];

    protected function casts(): array
    {
        return [
            'driver' => MfaDriver::class,
            'secret_encrypted' => 'encrypted',
            'recovery_codes_encrypted' => 'encrypted',
            'is_primary' => 'boolean',
            'confirmed_at' => 'datetime',
            'last_used_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
