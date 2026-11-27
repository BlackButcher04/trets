<?php

declare(strict_types=1);

return [
    'driver' => (string) env('MAIL_DRIVER', 'log'),
    'from' => (string) env('MAIL_FROM_ADDRESS', 'no-reply@trets.local'),
    'from_name' => (string) env('MAIL_FROM_NAME', 'TRETS'),
];
