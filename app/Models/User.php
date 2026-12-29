<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Enums\VerificationStatus;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory;
    use HasRoles;
    use Notifiable;
    use SoftDeletes;

    protected $fillable = [
        'name',
        'email',
        'password',
        'is_external',
        'status',
        'email_verified_at',
        'last_login_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'is_external' => 'boolean',
            'status' => UserStatus::class,
        ];
    }

    /**
     * Spatie dual-guard resolution (Confirmed Decision #1):
     * Internal roles ([S], [INTRA], [USV]) use 'web';
     * External zero-trust roles ([CHR], [CSV]) use 'external'.
     * Safe in CLI/queued contexts where no HTTP guard session exists.
     */
    public function getDefaultGuardName(): string
    {
        return $this->is_external ? 'external' : 'web';
    }

    public function canAccessPanel(Panel $panel): bool
    {
        if ($this->status !== UserStatus::Active || $this->trashed()) {
            return false;
        }

        return match ($panel->getId()) {
            'admin' => ! $this->is_external && $this->hasRole(UserRole::IntraAdmin->value, 'web'),
            'usv' => ! $this->is_external && $this->hasRole(UserRole::UniversitySupervisor->value, 'web'),
            'hr' => $this->is_external
                && $this->hasRole(UserRole::CompanyHr->value, 'external')
                && $this->hasActiveVerifiedContact(),
            'supervisor' => $this->is_external
                && $this->hasRole(UserRole::CompanySupervisor->value, 'external')
                && $this->hasActiveVerifiedContact(),
            default => false,
        };
    }

    public function hasActiveVerifiedContact(): bool
    {
        return $this->companyContacts()
            ->where('is_active', true)
            ->where('verification_status', VerificationStatus::Verified->value)
            ->exists();
    }

    public function studentProfile(): HasOne
    {
        return $this->hasOne(StudentProfile::class);
    }

    public function companyContacts(): HasMany
    {
        return $this->hasMany(CompanyContact::class);
    }

    public function supervisedPlacements(): HasMany
    {
        return $this->hasMany(Placement::class, 'usv_user_id');
    }

    public function externalAccessTokens(): HasMany
    {
        return $this->hasMany(ExternalAccessToken::class);
    }

    public function externalSessions(): HasMany
    {
        return $this->hasMany(ExternalSession::class);
    }

    public function otpChallenges(): HasMany
    {
        return $this->hasMany(OtpChallenge::class);
    }

    public function mfaDevices(): HasMany
    {
        return $this->hasMany(MfaDevice::class);
    }
}
