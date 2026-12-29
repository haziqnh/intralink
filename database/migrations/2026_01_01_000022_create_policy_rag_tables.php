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
        Schema::create('policy_documents', function (Blueprint $table): void {
            $table->id();
            $table->string('title', 200);
            $table->string('slug', 220)->unique();
            $table->string('category', 60);
            $table->enum('source_type', ['SEEDED_MD', 'UPLOADED_PDF', 'UPLOADED_TXT', 'UPLOADED_MD', 'FAQ_ENTRY']);
            $table->foreignId('document_id')->nullable()->constrained('documents')->nullOnDelete();
            $table->longText('raw_content');
            $table->string('version', 20)->default('1.0');
            $table->enum('status', ['ACTIVE', 'ARCHIVED', 'EMBEDDING_PENDING', 'EMBEDDING_FAILED'])->default('EMBEDDING_PENDING');
            $table->unsignedInteger('chunk_count')->default(0);
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('last_indexed_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'category'], 'idx_policy_docs_status_cat');
        });

        Schema::create('policy_chunks', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('policy_document_id')->constrained('policy_documents')->cascadeOnDelete();
            $table->unsignedInteger('chunk_index');
            $table->string('section_heading', 200);
            $table->text('content');
            $table->unsignedSmallInteger('token_estimate');
            $table->json('embedding')->nullable();
            $table->string('embedding_model', 100)->nullable();
            $table->char('content_hash', 64);
            $table->timestamps();

            $table->unique(['policy_document_id', 'chunk_index'], 'uq_policy_chunk_doc_idx');
            $table->index('embedding_model', 'idx_policy_chunk_model');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE policy_chunks ADD FULLTEXT INDEX ft_policy_chunks_search (section_heading, content)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('policy_chunks');
        Schema::dropIfExists('policy_documents');
    }
};
