<?php

declare(strict_types=1);

use App\Core\Env;
use App\Core\HttpException;
use App\Core\Session;
use App\Core\View;

define('BASE_PATH', dirname(__DIR__));

$autoload = BASE_PATH . '/vendor/autoload.php';

if (is_file($autoload)) {
    require $autoload;
} else {
    // Works without Composer: same PSR-4 mapping as composer.json.
    spl_autoload_register(static function (string $class): void {
        $prefix = 'App\\';

        if (! str_starts_with($class, $prefix)) {
            return;
        }

        $relative = substr($class, strlen($prefix));
        $file = BASE_PATH . '/app/' . str_replace('\\', '/', $relative) . '.php';

        if (is_file($file)) {
            require $file;
        }
    });

    require BASE_PATH . '/app/Support/helpers.php';
}

Env::load(BASE_PATH . '/.env');

date_default_timezone_set((string) config('app.timezone', 'Asia/Kuala_Lumpur'));

error_reporting(E_ALL);
ini_set('display_errors', config('app.debug') ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', BASE_PATH . '/storage/logs/php-error.log');

set_exception_handler(static function (Throwable $e): void {
    $status = $e instanceof HttpException ? $e->statusCode() : 500;

    if ($status >= 500) {
        logger(sprintf(
            '%s: %s in %s:%d',
            $e::class,
            $e->getMessage(),
            $e->getFile(),
            $e->getLine()
        ));
    }

    http_response_code($status);
    header('Content-Type: text/html; charset=utf-8');

    $view = match (true) {
        $status === 403 => 'errors/403',
        $status === 404 => 'errors/404',
        $status === 419 => 'errors/419',
        default => 'errors/500',
    };

    try {
        echo View::render($view, [
            'title' => match ($status) {
                403 => 'Access denied',
                404 => 'Page not found',
                419 => 'Page expired',
                default => 'Something went wrong',
            },
            'status' => $status,
            'message' => $e->getMessage(),
            'exception' => $e,
            'debug' => (bool) config('app.debug', false),
        ], 'app');
    } catch (Throwable) {
        echo match ($status) {
            403 => '403 - Access denied',
            404 => '404 - Page not found',
            419 => '419 - Page expired',
            default => '500 - Internal Server Error',
        };
    }
});

if (PHP_SAPI !== 'cli') {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: same-origin');

    Session::start();
}

return require BASE_PATH . '/routes/web.php';
