<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('company_contacts', function (Blueprint $table): void {
            $table->enum('pic_role', ['CHR', 'CSV', 'BOTH'])->default('CHR')->after('category');
            $table->enum('source', ['ADMIN', 'HR', 'STUDENT_COMPANY_REQUEST', 'STUDENT_APPLICATION'])
                ->default('ADMIN')
                ->after('verification_status');
            $table->boolean('requires_intra_review')->default(false)->after('source');

            $table->index(['requires_intra_review', 'verification_status'], 'idx_contacts_intra_review');
        });

        Schema::table('applications', function (Blueprint $table): void {
            $table->timestamp('last_pic_notified_at')->nullable()->after('student_responded_at');
            $table->unsignedSmallInteger('pic_notify_count')->default(0)->after('last_pic_notified_at');
        });
    }

    public function down(): void
    {
        Schema::table('applications', function (Blueprint $table): void {
            $table->dropColumn(['last_pic_notified_at', 'pic_notify_count']);
        });

        Schema::table('company_contacts', function (Blueprint $table): void {
            $table->dropIndex('idx_contacts_intra_review');
            $table->dropColumn(['pic_role', 'source', 'requires_intra_review']);
        });
    }
};
