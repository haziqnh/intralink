<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('documents', function (Blueprint $table): void {
            $table->id();
            $table->char('uuid', 36)->unique();
            $table->foreignId('owner_user_id')->constrained('users')->restrictOnDelete();
            $table->string('documentable_type', 120);
            $table->unsignedBigInteger('documentable_id');
            $table->enum('category', [
                'COVER_LETTER',
                'REPORT_DUTY_PROOF',
                'LOGBOOK_ATTACHMENT',
                'INDUSTRIAL_REPORT',
                'APPEAL_SUPPORTING',
                'POLICY_SOURCE',
            ]);
            $table->unsignedSmallInteger('version')->default(1);
            $table->string('original_filename', 255);
            $table->string('storage_path', 255);
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('size_bytes');
            $table->char('sha256_plaintext', 64);
            $table->string('encryption_algo', 32)->default('AES-256-GCM');
            $table->string('encryption_iv', 64)->nullable();
            $table->string('encryption_tag', 64)->nullable();
            $table->text('wrapped_dek')->nullable();
            $table->boolean('is_encrypted')->default(true);
            $table->boolean('is_current')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['documentable_type', 'documentable_id', 'category', 'is_current'], 'idx_docs_morph');
            $table->index('owner_user_id', 'idx_docs_owner');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('documents');
    }
};
