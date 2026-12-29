<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('alumni_placements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->restrictOnDelete();
            $table->foreignId('programme_id')->constrained('programmes')->restrictOnDelete();
            $table->string('cohort_code', 24);
            $table->string('anonymised_ref', 40)->unique();
            $table->enum('completion_status', ['COMPLETED', 'TERMINATED'])->default('COMPLETED');
            $table->decimal('final_mark', 5, 2);
            $table->decimal('alumni_rating', 2, 1);
            $table->boolean('converted_to_fulltime')->default(false);
            $table->text('remarks_summary')->nullable();
            $table->timestamps();

            $table->index(['company_id', 'programme_id', 'completion_status'], 'idx_alumni_company_prog');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('alumni_placements');
    }
};
