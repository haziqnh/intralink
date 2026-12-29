<?php

declare(strict_types=1);

namespace App\Actions\Appeals;

use App\Enums\AppealStatus;
use App\Enums\AppealType;
use App\Enums\DocumentCategory;
use App\Models\Appeal;
use App\Models\StudentProfile;
use App\Services\Audit\HashChainedAuditService;
use App\Services\Documents\EncryptedDocumentService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class SubmitAppealAction
{
    public function __construct(
        private readonly EncryptedDocumentService $documents,
        private readonly HashChainedAuditService $audit,
    ) {}

    public function execute(
        StudentProfile $student,
        AppealType $type,
        string $reason,
        ?int $placementId = null,
        ?UploadedFile $supportingDoc = null,
    ): Appeal {
        $trimmed = trim($reason);
        if (mb_strlen($trimmed) < 15) {
            throw new InvalidArgumentException('Appeal reason must be at least 15 characters.');
        }

        return DB::transaction(function () use ($student, $type, $trimmed, $placementId, $supportingDoc): Appeal {
            $appeal = Appeal::query()->create([
                'semester_id' => $student->semester_id,
                'student_profile_id' => $student->id,
                'placement_id' => $placementId,
                'appeal_type' => $type,
                'reason' => $trimmed,
                'status' => AppealStatus::Pending,
            ]);

            if ($supportingDoc !== null) {
                $doc = $this->documents->storeUploadedFile(
                    file: $supportingDoc,
                    ownerUserId: $student->user_id,
                    documentableType: Appeal::class,
                    documentableId: $appeal->id,
                    category: DocumentCategory::AppealSupporting,
                );
                $appeal->forceFill(['supporting_document_id' => $doc->id])->save();
            }

            $this->audit->record(
                eventType: 'appeal.submitted',
                subjectType: 'Appeal',
                subjectId: $appeal->id,
                after: ['appeal_type' => $type->value, 'status' => AppealStatus::Pending->value],
                reason: $trimmed,
                actor: $student->user,
            );

            return $appeal->refresh();
        });
    }
}
