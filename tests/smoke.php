<?php

declare(strict_types=1);

/**
 * CLI smoke test: boots the application, checks configuration and (when the
 * database is reachable) the PDO connection.
 *
 *   php tests/smoke.php
 */

$routes = require dirname(__DIR__) . '/app/bootstrap.php';

$failures = 0;

$check = static function (string $label, bool $ok, string $detail = '') use (&$failures): void {
    printf("[%s] %s%s\n", $ok ? ' OK ' : 'FAIL', $label, $detail !== '' ? ' (' . $detail . ')' : '');

    if (! $ok) {
        $failures++;
    }
};

$check('BASE_PATH defined', defined('BASE_PATH'));
$check('routes loaded', is_array($routes) && count($routes) >= 2, count((array) $routes) . ' routes');
$check('app name', config('app.name') === 'TRETS', (string) config('app.name', ''));
$check('timezone', date_default_timezone_get() === 'Asia/Kuala_Lumpur', date_default_timezone_get());
$check('url() in CLI uses APP_URL', str_starts_with(url('login'), (string) config('app.url')), url('login'));
$check('unlisted host refused for base URL', host_is_allowed('evil.example') === false);

try {
    $pdo = App\Core\Database::connection();
    $pdo->query('SELECT 1');
    $check('database connection', true, (string) $pdo->getAttribute(PDO::ATTR_SERVER_VERSION));
} catch (Throwable $e) {
    $check('database connection', false, $e->getMessage());
}

exit($failures === 0 ? 0 : 1);
