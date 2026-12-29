<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_profiles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->restrictOnDelete();
            $table->foreignId('programme_id')->constrained('programmes')->restrictOnDelete();
            $table->foreignId('semester_id')->constrained('semesters')->restrictOnDelete();
            $table->string('student_id_no', 30)->unique();
            $table->text('nric_encrypted');
            $table->char('nric_last4', 4);
            $table->char('nric_blind_index', 64)->unique();
            $table->decimal('cgpa', 3, 2);
            $table->string('phone', 25);
            $table->json('preferred_states')->nullable();
            $table->json('preferred_cities')->nullable();
            $table->json('preferred_work_modes')->nullable();
            $table->text('career_interests')->nullable();
            $table->json('profile_embedding')->nullable();
            $table->string('embedding_model', 100)->nullable();
            $table->timestamp('embedding_updated_at')->nullable();
            $table->boolean('briefing_attended')->default(false);
            $table->boolean('eligibility_override')->default(false);
            $table->text('eligibility_override_remark')->nullable();
            $table->foreignId('eligibility_overridden_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('eligibility_overridden_at')->nullable();
            $table->timestamps();

            $table->index(['programme_id', 'semester_id'], 'idx_student_prog_sem');
            $table->index(['semester_id', 'briefing_attended', 'eligibility_override', 'cgpa'], 'idx_student_eligibility');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE student_profiles ADD CONSTRAINT chk_student_cgpa_range CHECK (cgpa >= 0.00 AND cgpa <= 4.00)');
        }

        Schema::create('student_skill', function (Blueprint $table): void {
            $table->foreignId('student_profile_id')->constrained('student_profiles')->cascadeOnDelete();
            $table->foreignId('skill_id')->constrained('skills')->cascadeOnDelete();
            $table->enum('proficiency_level', ['BEGINNER', 'INTERMEDIATE', 'ADVANCED'])->default('INTERMEDIATE');

            $table->primary(['student_profile_id', 'skill_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_skill');
        Schema::dropIfExists('student_profiles');
    }
};
