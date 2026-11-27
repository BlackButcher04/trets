#!/usr/bin/env php
<?php

declare(strict_types=1);

/**
 * TRETS_04 step j - close resolved tickets after the configured period.
 *
 *   php bin/auto-close-tickets.php
 *
 * Schedule hourly with Windows Task Scheduler (or Laragon cronical):
 *   "C:\laragon\bin\php\php-8.4.27-Win32-vs17-x64\php.exe" bin\auto-close-tickets.php
 */

require dirname(__DIR__) . '/app/bootstrap.php';

$days = (int) App\Models\Configuration::get('ticket.auto_close_days', '7');
$closed = App\Services\TicketCloser::closeExpired($days);

printf(
    "Auto-close: %d ticket(s) closed (resolved more than %d day(s) ago).%s",
    $closed,
    max(1, $days),
    PHP_EOL
);

exit(0);
