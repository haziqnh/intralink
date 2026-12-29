<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('briefing_sessions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('semester_id')->constrained('semesters')->restrictOnDelete();
            $table->string('event_name', 180);
            $table->dateTime('scheduled_at');
            $table->dateTime('end_at');
            $table->string('venue_or_link', 255);
            $table->string('coordinator_name', 150);
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('briefing_attendances', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('briefing_session_id')->constrained('briefing_sessions')->restrictOnDelete();
            $table->foreignId('student_profile_id')->constrained('student_profiles')->restrictOnDelete();
            $table->enum('status', ['ATTEND'])->default('ATTEND');
            $table->timestamp('timed_in_at')->useCurrent();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();

            $table->unique(['briefing_session_id', 'student_profile_id'], 'uq_briefing_student');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('briefing_attendances');
        Schema::dropIfExists('briefing_sessions');
    }
};
