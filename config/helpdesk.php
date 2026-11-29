<?php

return [
    /*
    | Security / behaviour settings for HelpDesk. Override via .env where noted.
    */
    'otp' => [
        'length' => 6,
        'ttl_minutes' => (int) env('HELPDESK_OTP_TTL', 10),
        'max_attempts' => (int) env('HELPDESK_OTP_MAX_ATTEMPTS', 5),
        'resend_cooldown_seconds' => (int) env('HELPDESK_OTP_RESEND_COOLDOWN', 60),
    ],

    'invitation_ttl_hours' => (int) env('HELPDESK_INVITATION_TTL_HOURS', 72),

    'uploads' => [
        'disk' => 'local', // private disk (storage/app/private) - never web accessible
        'max_kb' => (int) env('HELPDESK_UPLOAD_MAX_KB', 5120),
        'max_files' => 5,
        // extension => allowed MIME types (checked against the REAL content, not the client header)
        'allowed' => [
            'jpg' => ['image/jpeg'],
            'jpeg' => ['image/jpeg'],
            'png' => ['image/png'],
            'webp' => ['image/webp'],
            'pdf' => ['application/pdf'],
            'txt' => ['text/plain'],
            'log' => ['text/plain'],
            'csv' => ['text/csv', 'text/plain', 'application/csv'],
            'doc' => ['application/msword', 'application/x-ole-storage', 'application/octet-stream'],
            'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip', 'application/octet-stream'],
            'xls' => ['application/vnd.ms-excel', 'application/x-ole-storage', 'application/octet-stream'],
            'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip', 'application/octet-stream'],
        ],
    ],

    'login' => [
        'max_attempts' => 5,
        'decay_seconds' => 60,
    ],

    'seed_admin' => [
        'name' => env('HELPDESK_ADMIN_NAME', 'System Administrator'),
        'email' => env('HELPDESK_ADMIN_EMAIL', 'admin@helpdesk.test'),
        'password' => env('HELPDESK_ADMIN_PASSWORD'),
    ],
];
