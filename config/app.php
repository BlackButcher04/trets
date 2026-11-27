<?php

declare(strict_types=1);

return [
    'name' => (string) env('APP_NAME', 'TRETS'),
    'env' => (string) env('APP_ENV', 'local'),
    'debug' => (bool) env('APP_DEBUG', true),
    'url' => rtrim((string) env('APP_URL', 'http://127.0.0.1:8000'), '/'),
    'timezone' => (string) env('APP_TIMEZONE', 'Asia/Kuala_Lumpur'),

    'session' => [
        'name' => (string) env('SESSION_NAME', 'trets_session'),
        'lifetime' => (int) env('SESSION_LIFETIME', 7200),
    ],

    'uploads' => [
        'max_mb' => (int) env('UPLOAD_MAX_MB', 10),
        'path' => BASE_PATH . '/storage/uploads/attachments',
    ],
];
