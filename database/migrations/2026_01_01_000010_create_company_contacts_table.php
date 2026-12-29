<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('company_contacts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->enum('category', ['GENERAL', 'HR', 'TRAINING', 'OTHERS'])->default('HR');
            $table->string('name', 150);
            $table->string('job_title', 120);
            $table->string('phone', 30);
            $table->string('fax', 30)->nullable();
            $table->string('email', 191);
            $table->boolean('is_active')->default(false);
            $table->enum('verification_status', ['PENDING', 'VERIFIED', 'REJECTED'])->default('PENDING');
            $table->text('verification_remark')->nullable();
            $table->foreignId('requested_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['company_id', 'email'], 'uq_company_contact_email');
            $table->index(['company_id', 'is_active', 'verification_status'], 'idx_contacts_company_active_verify');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('company_contacts');
    }
};
