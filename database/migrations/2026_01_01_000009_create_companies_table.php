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
        Schema::create('companies', function (Blueprint $table): void {
            $table->id();
            $table->string('parent_company_name', 180)->nullable();
            $table->string('name', 180);
            $table->string('ssm_number', 40)->unique();
            $table->string('nature_of_business', 180);
            $table->string('address_line_1', 200);
            $table->string('address_line_2', 200)->nullable();
            $table->string('city', 100);
            $table->string('state', 60);
            $table->string('postcode', 10);
            $table->string('office_tel', 30);
            $table->string('fax', 30)->nullable();
            $table->string('email', 191);
            $table->string('website', 255)->nullable();
            $table->enum('default_work_mode', ['ON_SITE', 'HYBRID', 'WFH'])->default('ON_SITE');
            $table->decimal('default_min_cgpa', 3, 2)->nullable();
            $table->text('profile_summary')->nullable();
            $table->json('profile_embedding')->nullable();
            $table->string('embedding_model', 100)->nullable();
            $table->timestamp('embedding_updated_at')->nullable();
            $table->enum('verification_status', ['PENDING', 'VERIFIED', 'REJECTED'])->default('PENDING');
            $table->text('verification_remark')->nullable();
            $table->foreignId('requested_by_student_id')->nullable()->constrained('student_profiles')->nullOnDelete();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['verification_status', 'state', 'city'], 'idx_companies_verify_state');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE companies ADD FULLTEXT INDEX ft_companies_search (name, nature_of_business, profile_summary)');
        }

        Schema::create('company_programme', function (Blueprint $table): void {
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('programme_id')->constrained('programmes')->cascadeOnDelete();

            $table->primary(['company_id', 'programme_id']);
        });

        Schema::create('company_skill', function (Blueprint $table): void {
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('skill_id')->constrained('skills')->cascadeOnDelete();

            $table->primary(['company_id', 'skill_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('company_skill');
        Schema::dropIfExists('company_programme');
        Schema::dropIfExists('companies');
    }
};
