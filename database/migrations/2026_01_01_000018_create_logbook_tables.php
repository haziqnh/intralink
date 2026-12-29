<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('logbook_months', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('placement_id')->constrained('placements')->restrictOnDelete();
            $table->unsignedTinyInteger('month_number');
            $table->date('start_date');
            $table->date('end_date');
            $table->string('title', 180)->nullable();
            $table->text('student_remarks')->nullable();
            $table->boolean('ai_summary_assisted')->default(false);
            $table->enum('status', ['DRAFT', 'READY_TO_SUBMIT', 'PENDING_REVIEW', 'ACKNOWLEDGED_LOCKED'])->default('DRAFT');
            $table->timestamp('submitted_at')->nullable();
            $table->foreignId('csv_acknowledged_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('csv_acknowledged_at')->nullable();
            $table->text('csv_remarks')->nullable();
            $table->foreignId('usv_reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('usv_reviewed_at')->nullable();
            $table->text('usv_remarks')->nullable();
            $table->timestamps();

            $table->unique(['placement_id', 'month_number'], 'uq_logbook_month_placement');
            $table->index(['placement_id', 'status'], 'idx_logbook_months_status');
        });

        Schema::create('logbook_entries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('placement_id')->constrained('placements')->restrictOnDelete();
            $table->foreignId('logbook_month_id')->constrained('logbook_months')->restrictOnDelete();
            $table->date('entry_date');
            $table->string('title', 180);
            $table->text('task_description');
            $table->text('activities_produced');
            $table->text('comments_conclusion');
            $table->foreignId('attachment_document_id')->nullable()->constrained('documents')->nullOnDelete();
            $table->boolean('ai_assisted')->default(false);
            $table->json('ai_metadata')->nullable();
            $table->boolean('is_locked')->default(false);
            $table->timestamps();

            $table->unique(['placement_id', 'entry_date'], 'uq_logbook_entry_date');
            $table->index(['logbook_month_id', 'is_locked'], 'idx_logbook_month_locked');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('logbook_entries');
        Schema::dropIfExists('logbook_months');
    }
};
