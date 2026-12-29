<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('report_duties', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('placement_id')->unique()->constrained('placements')->restrictOnDelete();
            $table->string('student_practical_address', 255)->nullable();
            $table->string('student_state', 60)->nullable();
            $table->string('student_city', 100)->nullable();
            $table->string('student_postcode', 10)->nullable();
            $table->string('student_contact_no', 30)->nullable();
            $table->date('student_report_duty_date')->nullable();
            $table->foreignId('proof_document_id')->nullable()->constrained('documents')->restrictOnDelete();
            $table->timestamp('student_submitted_at')->nullable();
            $table->boolean('chr_main_office_confirmed')->nullable();
            $table->boolean('chr_site_address_different')->default(false);
            $table->string('chr_actual_location_address', 255)->nullable();
            $table->string('chr_actual_state', 60)->nullable();
            $table->string('chr_actual_city', 100)->nullable();
            $table->string('chr_actual_postcode', 10)->nullable();
            $table->string('chr_company_branch', 150)->nullable();
            $table->foreignId('chr_assigned_csv_contact_id')->nullable()->constrained('company_contacts')->restrictOnDelete();
            $table->foreignId('chr_submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('chr_submitted_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('report_duties');
    }
};
