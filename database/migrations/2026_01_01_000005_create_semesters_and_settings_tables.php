<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('semesters', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 24)->unique();
            $table->string('name', 100);
            $table->date('start_date');
            $table->date('end_date');
            $table->dateTime('application_open_at');
            $table->dateTime('application_close_at');
            $table->dateTime('industrial_report_due_at');
            $table->dateTime('eval1_open_at');
            $table->dateTime('eval1_due_at');
            $table->dateTime('eval2_open_at');
            $table->dateTime('eval2_due_at');
            $table->unsignedTinyInteger('max_active_applications')->default(3);
            $table->decimal('min_cgpa', 3, 2)->default(2.50);
            $table->unsignedSmallInteger('default_duration_weeks')->default(24);
            $table->boolean('is_active')->default(false);
            $table->timestamps();

            $table->index('is_active', 'idx_semesters_active');
            $table->index(['application_open_at', 'application_close_at'], 'idx_semesters_app_window');
        });

        Schema::create('system_settings', function (Blueprint $table): void {
            $table->id();
            $table->string('setting_group', 50);
            $table->string('setting_key', 100)->unique();
            $table->json('value');
            $table->string('description', 255)->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('system_settings');
        Schema::dropIfExists('semesters');
    }
};
