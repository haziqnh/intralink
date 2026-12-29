<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('external_access_tokens', function (Blueprint $table): void {
            $table->id();
            $table->char('uuid', 36)->unique();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('company_id')->constrained('companies')->restrictOnDelete();
            $table->foreignId('contact_id')->constrained('company_contacts')->restrictOnDelete();
            $table->enum('role_scope', ['company_hr', 'company_supervisor']);
            $table->json('placement_scope_ids')->nullable();
            $table->string('action_scope', 64)->default('PORTAL_ACCESS');
            $table->char('token_hash', 64)->unique();
            $table->enum('status', ['ISSUED', 'CLICKED', 'OTP_PENDING', 'CONSUMED', 'EXPIRED', 'REVOKED'])->default('ISSUED');
            $table->dateTime('expires_at');
            $table->timestamp('clicked_at')->nullable();
            $table->timestamp('consumed_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->foreignId('revoked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('revoke_reason', 255)->nullable();
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('issued_ip', 45)->nullable();
            $table->string('consumed_ip', 45)->nullable();
            $table->char('consumed_ua_hash', 64)->nullable();
            $table->timestamps();

            $table->index(['company_id', 'status', 'expires_at'], 'idx_ext_tokens_company_status');
            $table->index(['user_id', 'status'], 'idx_ext_tokens_user_status');
        });

        Schema::create('external_sessions', function (Blueprint $table): void {
            $table->id();
            $table->char('uuid', 36)->unique();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('company_id')->constrained('companies')->restrictOnDelete();
            $table->foreignId('contact_id')->constrained('company_contacts')->restrictOnDelete();
            $table->foreignId('external_access_token_id')->constrained('external_access_tokens')->restrictOnDelete();
            $table->string('laravel_session_id', 128);
            $table->char('device_cookie_hash', 64);
            $table->char('ua_hash', 64);
            $table->string('last_ip', 45);
            $table->dateTime('idle_expires_at');
            $table->dateTime('absolute_expires_at');
            $table->timestamp('last_activity_at')->useCurrent();
            $table->timestamp('step_up_verified_at')->nullable();
            $table->string('step_up_purpose', 40)->nullable();
            $table->dateTime('step_up_expires_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->foreignId('revoked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('revoke_reason', 255)->nullable();
            $table->timestamps();

            $table->index('laravel_session_id', 'idx_ext_sess_laravel');
            $table->index(['company_id', 'revoked_at', 'absolute_expires_at'], 'idx_ext_sess_company_active');
        });

        Schema::create('otp_challenges', function (Blueprint $table): void {
            $table->id();
            $table->char('uuid', 36)->unique();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('external_access_token_id')->nullable()->constrained('external_access_tokens')->restrictOnDelete();
            $table->foreignId('external_session_id')->nullable()->constrained('external_sessions')->restrictOnDelete();
            $table->enum('purpose', ['LOGIN_MFA', 'STEP_UP_ACCEPTANCE', 'STEP_UP_EVALUATION', 'STEP_UP_AMENDMENT']);
            $table->enum('channel', ['email_otp', 'totp'])->default('email_otp');
            $table->char('code_hash', 64);
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->unsignedTinyInteger('max_attempts')->default(5);
            $table->enum('status', ['PENDING', 'VERIFIED', 'EXPIRED', 'LOCKED', 'CONSUMED'])->default('PENDING');
            $table->dateTime('expires_at');
            $table->timestamp('verified_at')->nullable();
            $table->string('ip_address', 45);
            $table->char('ua_hash', 64);
            $table->timestamps();

            $table->index(['user_id', 'purpose', 'status', 'expires_at'], 'idx_otp_user_purpose_status');
        });

        Schema::create('mfa_devices', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->enum('driver', ['email_otp', 'totp'])->default('email_otp');
            $table->string('label', 100);
            $table->text('secret_encrypted')->nullable();
            $table->text('recovery_codes_encrypted')->nullable();
            $table->boolean('is_primary')->default(true);
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'driver', 'is_primary'], 'idx_mfa_user_driver');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mfa_devices');
        Schema::dropIfExists('otp_challenges');
        Schema::dropIfExists('external_sessions');
        Schema::dropIfExists('external_access_tokens');
    }
};
