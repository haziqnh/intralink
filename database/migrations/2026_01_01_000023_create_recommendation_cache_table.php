<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recommendation_cache', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('student_profile_id')->constrained('student_profiles')->cascadeOnDelete();
            $table->enum('target_type', ['OPENING', 'COMPANY_FALLBACK']);
            $table->unsignedBigInteger('target_id');
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->decimal('fit_score', 5, 2);
            $table->json('sub_scores');
            $table->json('hard_constraints');
            $table->json('explanations');
            $table->char('profile_fingerprint', 64);
            $table->char('target_fingerprint', 64);
            $table->timestamp('computed_at');
            $table->dateTime('expires_at');
            $table->timestamps();

            $table->unique(['student_profile_id', 'target_type', 'target_id'], 'uq_rec_student_target');
            $table->index(['student_profile_id', 'fit_score'], 'idx_rec_student_score');
            $table->index('company_id', 'idx_rec_company');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recommendation_cache');
    }
};
