<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appeals', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('semester_id')->constrained('semesters')->restrictOnDelete();
            $table->foreignId('student_profile_id')->constrained('student_profiles')->restrictOnDelete();
            $table->foreignId('placement_id')->nullable()->constrained('placements')->restrictOnDelete();
            $table->enum('appeal_type', [
                'INELIGIBILITY_OVERRIDE',
                'LATE_APPLICATION',
                'COMPANY_CHANGE',
                'PLACEMENT_ISSUE',
                'OTHER',
            ]);
            $table->text('reason');
            $table->foreignId('supporting_document_id')->nullable()->constrained('documents')->nullOnDelete();
            $table->enum('status', ['PENDING', 'APPROVED', 'REJECTED'])->default('PENDING');
            $table->boolean('auto_override_applied')->default(false);
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->text('review_remark')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index(['semester_id', 'status'], 'idx_appeals_sem_status');
            $table->index(['student_profile_id', 'status'], 'idx_appeals_student');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appeals');
    }
};
