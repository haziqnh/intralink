<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('placements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('application_id')->unique()->constrained('applications')->restrictOnDelete();
            $table->foreignId('semester_id')->constrained('semesters')->restrictOnDelete();
            $table->foreignId('student_profile_id')->constrained('student_profiles')->restrictOnDelete();
            $table->foreignId('company_id')->constrained('companies')->restrictOnDelete();
            $table->foreignId('hr_contact_id')->constrained('company_contacts')->restrictOnDelete();
            $table->foreignId('csv_contact_id')->nullable()->constrained('company_contacts')->restrictOnDelete();
            $table->foreignId('usv_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->enum('status', [
                'CONFIRMED',
                'USV_ASSIGNED',
                'REPORT_DUTY_PARTIAL',
                'INTRA_ACTIVE',
                'COMPLETED',
                'GRADED',
                'TERMINATED',
            ])->default('CONFIRMED');
            $table->foreignId('confirmed_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('confirmed_at');
            $table->foreignId('usv_assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('usv_assigned_at')->nullable();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->decimal('usv_report_mark', 5, 2)->nullable();
            $table->decimal('usv_logbook_mark', 5, 2)->nullable();
            $table->decimal('usv_presentation_mark', 5, 2)->nullable();
            $table->text('usv_remarks')->nullable();
            $table->decimal('final_mark', 5, 2)->nullable();
            $table->string('final_grade', 4)->nullable();
            $table->timestamp('graded_at')->nullable();
            $table->timestamps();

            $table->index(['usv_user_id', 'status'], 'idx_placements_usv_status');
            $table->index(['csv_contact_id', 'status'], 'idx_placements_csv_status');
            $table->index(['student_profile_id', 'semester_id'], 'idx_placements_student_sem');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('placements');
    }
};
