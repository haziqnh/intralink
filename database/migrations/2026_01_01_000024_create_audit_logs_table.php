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
        Schema::create('audit_logs', function (Blueprint $table): void {
            $table->bigIncrements('seq_no');
            $table->char('event_uuid', 36)->unique();
            $table->string('event_type', 80);
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('actor_role', 40);
            $table->string('actor_ip', 45)->nullable();
            $table->char('user_agent_hash', 64)->nullable();
            $table->string('subject_type', 120);
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->json('before_values')->nullable();
            $table->json('after_values')->nullable();
            $table->string('reason', 500)->nullable();
            $table->json('metadata')->nullable();
            $table->char('prev_hash', 64);
            $table->char('hash', 64);
            $table->timestamp('created_at', 6);

            $table->index(['event_type', 'created_at'], 'idx_audit_event_time');
            $table->index(['subject_type', 'subject_id'], 'idx_audit_subject');
            $table->index(['actor_id', 'created_at'], 'idx_audit_actor');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::unprepared(<<<'SQL'
                CREATE TRIGGER trg_audit_logs_prevent_update
                BEFORE UPDATE ON audit_logs
                FOR EACH ROW
                BEGIN
                    SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'INTRALink Security Violation: audit_logs is append-only; UPDATE is prohibited.';
                END
            SQL);

            DB::unprepared(<<<'SQL'
                CREATE TRIGGER trg_audit_logs_prevent_delete
                BEFORE DELETE ON audit_logs
                FOR EACH ROW
                BEGIN
                    SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'INTRALink Security Violation: audit_logs is append-only; DELETE is prohibited.';
                END
            SQL);
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::unprepared('DROP TRIGGER IF EXISTS trg_audit_logs_prevent_update');
            DB::unprepared('DROP TRIGGER IF EXISTS trg_audit_logs_prevent_delete');
        }

        Schema::dropIfExists('audit_logs');
    }
};
