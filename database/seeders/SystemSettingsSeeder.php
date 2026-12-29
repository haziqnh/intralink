<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\SystemSetting;
use Illuminate\Database\Seeder;

class SystemSettingsSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            [
                'setting_group' => 'recommender',
                'setting_key' => 'recommender.weights',
                'value' => config('intralink.defaults.recommender_weights'),
                'description' => 'Smart Internship Recommender Fit Score factor weights (must sum to 100).',
            ],
            [
                'setting_group' => 'grading',
                'setting_key' => 'grading.final_weights',
                'value' => config('intralink.defaults.grading_final_weights'),
                'description' => 'Weighted Final Mark formula across CSV Eval 1/2 and USV assessments (must sum to 100).',
            ],
            [
                'setting_group' => 'logbook',
                'setting_key' => 'logbook.rolling_days',
                'value' => config('intralink.defaults.logbook_rolling_days'),
                'description' => 'Days per rolling E-Logbook monthly cycle (4-week = 28 days).',
            ],
            [
                'setting_group' => 'security',
                'setting_key' => 'security.external_token_ttl_minutes',
                'value' => config('intralink.security.external_token_ttl_minutes'),
                'description' => 'Single-use external signed magic link TTL in minutes.',
            ],
            [
                'setting_group' => 'security',
                'setting_key' => 'security.external_idle_timeout_minutes',
                'value' => config('intralink.security.external_idle_timeout_minutes'),
                'description' => 'External Zero-Trust session idle timeout in minutes.',
            ],
            [
                'setting_group' => 'security',
                'setting_key' => 'security.external_absolute_timeout_minutes',
                'value' => config('intralink.security.external_absolute_timeout_minutes'),
                'description' => 'External Zero-Trust session absolute maximum lifetime in minutes.',
            ],
            [
                'setting_group' => 'security',
                'setting_key' => 'security.otp_ttl_minutes',
                'value' => config('intralink.security.otp_ttl_minutes'),
                'description' => '6-digit Email OTP TTL in minutes.',
            ],
            [
                'setting_group' => 'security',
                'setting_key' => 'security.otp_max_attempts',
                'value' => config('intralink.security.otp_max_attempts'),
                'description' => 'Maximum failed attempts before OTP challenge locks.',
            ],
            [
                'setting_group' => 'security',
                'setting_key' => 'security.unlock_window_hours',
                'value' => config('intralink.security.unlock_window_hours'),
                'description' => 'Bounded unlock window (hours) after INTRA approves an Evaluation Amendment Request.',
            ],
            [
                'setting_group' => 'security',
                'setting_key' => 'security.hide_csv_evaluations_until_graded',
                'value' => config('intralink.hide_csv_evaluations_until_graded'),
                'description' => 'Hide raw CSV evaluation scores and remarks from students until placement is GRADED.',
            ],
            [
                'setting_group' => 'branding',
                'setting_key' => 'branding.university_name',
                'value' => config('intralink.university_name'),
                'description' => 'Configurable generic university name.',
            ],
            [
                'setting_group' => 'branding',
                'setting_key' => 'branding.university_short_code',
                'value' => config('intralink.university_short_code'),
                'description' => 'Configurable generic university short code.',
            ],
        ];

        foreach ($settings as $setting) {
            SystemSetting::query()->updateOrCreate(
                ['setting_key' => $setting['setting_key']],
                $setting
            );
        }
    }
}
