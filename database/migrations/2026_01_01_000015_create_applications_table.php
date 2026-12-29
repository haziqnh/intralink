<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('applications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('semester_id')->constrained('semesters')->restrictOnDelete();
            $table->foreignId('student_profile_id')->constrained('student_profiles')->restrictOnDelete();
            $table->foreignId('company_id')->constrained('companies')->restrictOnDelete();
            $table->foreignId('internship_opening_id')->nullable()->constrained('internship_openings')->restrictOnDelete();
            $table->foreignId('contact_id')->constrained('company_contacts')->restrictOnDelete();
            $table->string('reference_no', 40)->unique();
            $table->unsignedSmallInteger('duration_weeks');
            $table->enum('status', [
                'SUBMITTED',
                'OFFERED',
                'REJECTED_BY_COMPANY',
                'ACCEPTED_BY_STUDENT',
                'DECLINED_BY_STUDENT',
                'LOCKED_OUT',
                'WITHDRAWN',
            ])->default('SUBMITTED');
            $table->foreignId('cover_letter_document_id')->nullable()->constrained('documents')->nullOnDelete();
            $table->boolean('hr_facilities_provided')->nullable();
            $table->boolean('hr_accommodation_provided')->nullable();
            $table->decimal('hr_allowance_amount', 8, 2)->nullable();
            $table->enum('hr_allowance_frequency', ['DAILY', 'WEEKLY', 'MONTHLY'])->nullable();
            $table->boolean('hr_report_same_address')->nullable();
            $table->text('hr_remarks')->nullable();
            $table->dateTime('student_response_deadline')->nullable();
            $table->foreignId('hr_responded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('hr_responded_at')->nullable();
            $table->timestamp('student_responded_at')->nullable();
            $table->timestamps();

            $table->index(['student_profile_id', 'semester_id', 'status'], 'idx_apps_student_sem_status');
            $table->index(['company_id', 'status'], 'idx_apps_company_status');
            $table->unique(
                ['student_profile_id', 'company_id', 'semester_id', 'internship_opening_id'],
                'uq_app_student_company_opening_sem'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('applications');
    }
};
