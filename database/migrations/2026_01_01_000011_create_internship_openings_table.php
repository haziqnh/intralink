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
        Schema::create('internship_openings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->restrictOnDelete();
            $table->foreignId('semester_id')->constrained('semesters')->restrictOnDelete();
            $table->string('title', 180);
            $table->text('description');
            $table->decimal('min_cgpa', 3, 2)->default(2.50);
            $table->decimal('allowance_myr', 8, 2)->nullable();
            $table->enum('allowance_frequency', ['MONTHLY', 'WEEKLY', 'DAILY'])->default('MONTHLY');
            $table->boolean('accommodation_provided')->default(false);
            $table->boolean('facilities_provided')->default(true);
            $table->enum('work_mode', ['ON_SITE', 'HYBRID', 'WFH'])->default('ON_SITE');
            $table->string('city', 100);
            $table->string('state', 60);
            $table->string('postcode', 10);
            $table->unsignedSmallInteger('quota_total')->default(2);
            $table->unsignedSmallInteger('quota_filled')->default(0);
            $table->enum('status', ['OPEN', 'CLOSED', 'FILLED'])->default('OPEN');
            $table->json('requirements_embedding')->nullable();
            $table->string('embedding_model', 100)->nullable();
            $table->timestamp('embedding_updated_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['semester_id', 'status', 'state'], 'idx_openings_sem_status');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE internship_openings ADD FULLTEXT INDEX ft_openings_search (title, description)');
            DB::statement('ALTER TABLE internship_openings ADD CONSTRAINT chk_openings_quota CHECK (quota_filled <= quota_total)');
        }

        Schema::create('opening_programme', function (Blueprint $table): void {
            $table->foreignId('internship_opening_id')->constrained('internship_openings')->cascadeOnDelete();
            $table->foreignId('programme_id')->constrained('programmes')->cascadeOnDelete();

            $table->primary(['internship_opening_id', 'programme_id']);
        });

        Schema::create('opening_skill', function (Blueprint $table): void {
            $table->foreignId('internship_opening_id')->constrained('internship_openings')->cascadeOnDelete();
            $table->foreignId('skill_id')->constrained('skills')->cascadeOnDelete();
            $table->boolean('is_required')->default(true);

            $table->primary(['internship_opening_id', 'skill_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('opening_skill');
        Schema::dropIfExists('opening_programme');
        Schema::dropIfExists('internship_openings');
    }
};
