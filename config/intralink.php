<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Generic University Branding (Strictly Non-UniKL)
    |--------------------------------------------------------------------------
    */
    'university_name' => env('APP_UNIVERSITY_NAME', 'Universiti Teknologi Nusantara'),
    'university_short_code' => env('APP_UNIVERSITY_SHORT_CODE', 'UTN'),
    'unit_name' => env('APP_UNIVERSITY_UNIT_NAME', 'Unit INTRA'),
    'display_timezone' => env('APP_DISPLAY_TIMEZONE', 'Asia/Kuala_Lumpur'),

    /*
    |--------------------------------------------------------------------------
    | Quick Demo Switcher (Local Demo Only — Never Enabled in Production)
    |--------------------------------------------------------------------------
    */
    'demo_switcher' => (bool) env('DEMO_SWITCHER_ENABLED', false),

    /*
    |--------------------------------------------------------------------------
    | Cryptographic Blind Indexing Key (NRIC Duplicate Checks)
    |--------------------------------------------------------------------------
    | Defaults to a domain-separated key derived from APP_KEY if unset.
    */
    'blind_index_key' => env('INTRALINK_BLIND_INDEX_KEY'),

    /*
    |--------------------------------------------------------------------------
    | Zero-Trust External Access Policy Defaults
    |--------------------------------------------------------------------------
    */
    'security' => [
        'external_token_ttl_minutes' => (int) env('EXTERNAL_TOKEN_TTL_MINUTES', 15),
        'external_idle_timeout_minutes' => (int) env('EXTERNAL_IDLE_TIMEOUT_MINUTES', 30),
        'external_absolute_timeout_minutes' => (int) env('EXTERNAL_ABSOLUTE_TIMEOUT_MINUTES', 240),
        'otp_ttl_minutes' => (int) env('EXTERNAL_OTP_TTL_MINUTES', 5),
        'otp_max_attempts' => (int) env('EXTERNAL_OTP_MAX_ATTEMPTS', 5),
        'step_up_window_minutes' => (int) env('EXTERNAL_STEP_UP_WINDOW_MINUTES', 5),
        'strict_ip_binding' => (bool) env('EXTERNAL_STRICT_IP_BINDING', false),
        'device_cookie_name' => env('EXTERNAL_DEVICE_COOKIE_NAME', 'intralink_ext_device'),
        'unlock_window_hours' => (int) env('EVALUATION_UNLOCK_WINDOW_HOURS', 24),
        'blocked_external_email_domains' => [
            'utn.test',
            'student.utn.test',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Confirmed Default Weights (Seeded into system_settings)
    |--------------------------------------------------------------------------
    */
    'defaults' => [
        'recommender_weights' => [
            'programme' => 25,
            'skills_exact' => 20,
            'cgpa' => 15,
            'semantic' => 15,
            'alumni' => 15,
            'location_mode' => 10,
        ],
        'grading_final_weights' => [
            'csv_eval1' => 20,
            'csv_eval2' => 30,
            'usv_report' => 25,
            'usv_logbook' => 15,
            'usv_presentation' => 10,
        ],
        'logbook_rolling_days' => 28,
        'max_active_applications' => 3,
        'min_cgpa' => 2.50,
        'pic_notify_policy' => [
            'cooldown_hours' => 24,
            'max_reminders' => 3,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Evaluation Visibility Policy (Confirmed Decision #3)
    |--------------------------------------------------------------------------
    | Hide both raw CSV scores and qualitative remarks from Students until
    | placements.status = GRADED (show Submitted/Pending status only).
    */
    'hide_csv_evaluations_until_graded' => true,

    /*
    |--------------------------------------------------------------------------
    | Private Upload Allowlist & Size Caps (bytes)
    |--------------------------------------------------------------------------
    */
    'uploads' => [
        'REPORT_DUTY_PROOF' => ['mimes' => ['application/pdf'], 'extensions' => ['pdf'], 'max_bytes' => 5 * 1024 * 1024],
        'INDUSTRIAL_REPORT' => ['mimes' => ['application/pdf'], 'extensions' => ['pdf'], 'max_bytes' => 15 * 1024 * 1024],
        'LOGBOOK_ATTACHMENT' => ['mimes' => ['application/pdf', 'image/png', 'image/jpeg'], 'extensions' => ['pdf', 'png', 'jpg', 'jpeg'], 'max_bytes' => 5 * 1024 * 1024],
        'APPEAL_SUPPORTING' => ['mimes' => ['application/pdf', 'image/png', 'image/jpeg'], 'extensions' => ['pdf', 'png', 'jpg', 'jpeg'], 'max_bytes' => 5 * 1024 * 1024],
        'COVER_LETTER' => ['mimes' => ['application/pdf'], 'extensions' => ['pdf'], 'max_bytes' => 2 * 1024 * 1024],
        'POLICY_SOURCE' => ['mimes' => ['application/pdf', 'text/plain', 'text/markdown'], 'extensions' => ['pdf', 'txt', 'md'], 'max_bytes' => 10 * 1024 * 1024],
    ],

    /*
    |--------------------------------------------------------------------------
    | RAG Retrieval & Confidence Refusal Thresholds
    |--------------------------------------------------------------------------
    */
    'rag' => [
        'chunk_target_tokens' => 400,
        'chunk_overlap_tokens' => 60,
        'lexical_top_k' => 20,
        'semantic_top_k' => 20,
        'final_top_k' => 5,
        'context_max_tokens' => 2200,
        'rrf_k' => 60,
        'rrf_alpha_semantic' => 0.65,
        'rrf_alpha_lexical' => 0.35,
        'min_cosine_confidence' => 0.42,
        'min_fulltext_confidence' => 1.50,
        'refusal_message' => 'I cannot find this in the official INTRA policy documents — please contact Unit INTRA.',
    ],

];
