<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ContactCategory;
use App\Enums\VerificationStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class CompanyContact extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'company_id',
        'user_id',
        'category',
        'pic_role',
        'name',
        'job_title',
        'phone',
        'fax',
        'email',
        'is_active',
        'verification_status',
        'source',
        'requires_intra_review',
        'verification_remark',
        'requested_by_user_id',
        'verified_by',
        'verified_at',
    ];

    protected function casts(): array
    {
        return [
            'category' => ContactCategory::class,
            'is_active' => 'boolean',
            'verification_status' => VerificationStatus::class,
            'requires_intra_review' => 'boolean',
            'verified_at' => 'datetime',
        ];
    }

    public function isVerifiedAndActive(): bool
    {
        return $this->is_active && $this->verification_status === VerificationStatus::Verified;
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by_user_id');
    }

    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
