<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('presentations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('placement_id')->unique()->constrained('placements')->restrictOnDelete();
            $table->foreignId('usv_user_id')->constrained('users')->restrictOnDelete();
            $table->dateTime('scheduled_at');
            $table->string('venue_or_link', 255);
            $table->string('panel_members', 255)->nullable();
            $table->text('notes')->nullable();
            $table->enum('status', ['SCHEDULED', 'RESCHEDULED', 'COMPLETED'])->default('SCHEDULED');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('presentations');
    }
};
