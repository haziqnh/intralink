<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('evaluation_rubrics', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('semester_id')->nullable()->constrained('semesters')->restrictOnDelete();
            $table->enum('eval_type', ['EVAL_1', 'EVAL_2']);
            $table->enum('section_code', ['A', 'B', 'C']);
            $table->string('section_title', 120);
            $table->string('criterion_code', 30);
            $table->string('criterion_label', 160);
            $table->text('description')->nullable();
            $table->decimal('max_score', 5, 2)->default(5.00);
            $table->decimal('weight_percent', 5, 2);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['semester_id', 'eval_type', 'criterion_code'], 'uq_rubric_sem_type_code');
            $table->index(['eval_type', 'is_active', 'sort_order'], 'idx_rubric_active');
        });

        Schema::create('evaluations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('placement_id')->constrained('placements')->restrictOnDelete();
            $table->enum('eval_type', ['EVAL_1', 'EVAL_2']);
            $table->foreignId('evaluator_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->enum('status', [
                'NOT_STARTED',
                'DRAFT',
                'SUBMITTED_LOCKED',
                'AMENDMENT_REQUESTED',
                'UNLOCKED_FOR_REVISION',
                'RESUBMITTED_LOCKED',
            ])->default('NOT_STARTED');
            $table->decimal('total_score', 5, 2)->nullable();
            $table->text('supervisor_remark')->nullable();
            $table->text('recommendation_improvement')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('locked_at')->nullable();
            $table->dateTime('unlocked_until')->nullable();
            $table->unsignedTinyInteger('revision_count')->default(0);
            $table->foreignId('last_step_up_challenge_id')->nullable()->constrained('otp_challenges')->nullOnDelete();
            $table->foreignId('usv_reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('usv_reviewed_at')->nullable();
            $table->timestamps();

            $table->unique(['placement_id', 'eval_type'], 'uq_eval_placement_type');
            $table->index(['status', 'unlocked_until'], 'idx_eval_status_unlock');
        });

        Schema::create('evaluation_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('evaluation_id')->constrained('evaluations')->restrictOnDelete();
            $table->foreignId('rubric_id')->constrained('evaluation_rubrics')->restrictOnDelete();
            $table->decimal('score', 5, 2);
            $table->decimal('weighted_score', 5, 2);
            $table->string('comment', 500)->nullable();
            $table->timestamps();

            $table->unique(['evaluation_id', 'rubric_id'], 'uq_eval_item_rubric');
        });

        Schema::create('evaluation_amendment_requests', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('evaluation_id')->constrained('evaluations')->restrictOnDelete();
            $table->foreignId('requested_by_user_id')->constrained('users')->restrictOnDelete();
            $table->text('justification_reason');
            $table->enum('status', ['PENDING', 'APPROVED', 'REJECTED', 'COMPLETED', 'EXPIRED'])->default('PENDING');
            $table->foreignId('reviewed_by_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->text('review_remark')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->unsignedTinyInteger('unlock_window_hours')->default(24);
            $table->dateTime('unlock_expires_at')->nullable();
            $table->json('snapshot_before');
            $table->json('snapshot_after')->nullable();
            $table->foreignId('step_up_challenge_id')->constrained('otp_challenges')->restrictOnDelete();
            $table->timestamps();

            $table->index(['evaluation_id', 'status'], 'idx_amend_eval_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('evaluation_amendment_requests');
        Schema::dropIfExists('evaluation_items');
        Schema::dropIfExists('evaluations');
        Schema::dropIfExists('evaluation_rubrics');
    }
};
