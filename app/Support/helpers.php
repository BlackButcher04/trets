<?php

declare(strict_types=1);

use App\Core\Csrf;
use App\Core\Env;
use App\Core\HttpException;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;

if (! function_exists('env')) {
    /**
     * Read an environment value. Real environment variables win over .env.
     */
    function env(string $key, mixed $default = null): mixed
    {
        $value = Env::get($key);

        if ($value === null) {
            return $default;
        }

        return match (strtolower(trim($value))) {
            'true', '(true)' => true,
            'false', '(false)' => false,
            'null', '(null)' => null,
            'empty', '(empty)' => '',
            default => $value,
        };
    }

    /**
     * Read a config value with dot notation: config('app.session.name').
     */
    function config(string $key, mixed $default = null): mixed
    {
        static $files = [];

        $segments = explode('.', $key);
        $file = array_shift($segments);

        if (! array_key_exists($file, $files)) {
            $path = BASE_PATH . '/config/' . $file . '.php';
            $files[$file] = is_file($path) ? require $path : [];
        }

        $value = $files[$file];

        foreach ($segments as $segment) {
            if (! is_array($value) || ! array_key_exists($segment, $value)) {
                return $default;
            }

            $value = $value[$segment];
        }

        return $value;
    }

    /**
     * Escape a value for HTML output.
     */
    function e(mixed $value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /**
     * Render a view (resources/views/<name>.php) inside a layout.
     */
    function view(string $view, array $data = [], string $layout = 'app'): string
    {
        return View::render($view, $data, $layout);
    }

    function redirect(string $location, int $status = 302): never
    {
        Response::redirect($location, $status);
    }

    /**
     * Split "host:port" into a lower-cased host and an optional port. Bracketed
     * IPv6 literals such as "[::1]:8080" are kept intact.
     *
     * @return array{0: string, 1: string|null}
     */
    function split_host_port(string $value): array
    {
        $value = strtolower(trim($value));

        if (str_starts_with($value, '[')) {
            $end = strpos($value, ']');

            if ($end !== false) {
                $rest = substr($value, $end + 1);

                return [substr($value, 0, $end + 1), str_starts_with($rest, ':') ? substr($rest, 1) : null];
            }
        }

        $parts = explode(':', $value, 2);

        return [$parts[0], $parts[1] ?? null];
    }

    /**
     * Whether the request host may be used to build absolute URLs.
     *
     * APP_ALLOWED_HOSTS is a comma separated list: "*.example.com" matches any
     * subdomain and an entry without a port matches any port. The list is what
     * keeps a spoofed Host header out of redirects and password-reset links.
     */
    function host_is_allowed(string $host): bool
    {
        if (trim($host) === '') {
            return false;
        }

        $allowed = config('app.allowed_hosts', []);

        if (! is_array($allowed) || $allowed === []) {
            return false;
        }

        [$name, $port] = split_host_port($host);

        if ($name === '') {
            return false;
        }

        foreach ($allowed as $entry) {
            [$entryName, $entryPort] = split_host_port((string) $entry);

            if ($entryName === '') {
                continue;
            }

            if ($entryPort !== null && $entryPort !== $port) {
                continue;
            }

            if ($entryName === $name) {
                return true;
            }

            if (str_starts_with($entryName, '*.')) {
                $suffix = substr($entryName, 1);

                if ($suffix !== '' && str_ends_with($name, $suffix)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Scheme of the current request. X-Forwarded-Proto is honoured only from a
     * loopback peer, which is how a local tunnel connects after terminating TLS.
     */
    function request_scheme(): string
    {
        $remote = (string) ($_SERVER['REMOTE_ADDR'] ?? '');

        if ($remote === '127.0.0.1' || $remote === '::1') {
            $forwarded = explode(',', (string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''))[0];
            $forwarded = strtolower(trim($forwarded));

            if ($forwarded === 'http' || $forwarded === 'https') {
                return $forwarded;
            }
        }

        $https = strtolower((string) ($_SERVER['HTTPS'] ?? ''));

        return ($https !== '' && $https !== 'off') ? 'https' : 'http';
    }

    /**
     * Absolute base URL: the request host when APP_ALLOWED_HOSTS permits it,
     * APP_URL otherwise, and always in CLI where there is no request.
     */
    function base_url(): string
    {
        $host = (string) ($_SERVER['HTTP_HOST'] ?? '');

        if (host_is_allowed($host)) {
            return request_scheme() . '://' . $host;
        }

        return rtrim((string) config('app.url', ''), '/');
    }

    function url(string $path = ''): string
    {
        $base = rtrim(base_url(), '/');
        $path = ltrim($path, '/');

        return $path === '' ? $base . '/' : $base . '/' . $path;
    }

    function asset(string $path): string
    {
        return url('assets/' . ltrim($path, '/'));
    }

    /**
     * Previous form input, repopulated by the controller after a failed validation.
     */
    function old(string $key, mixed $default = null): mixed
    {
        $old = Session::get('_old', []);

        return is_array($old) ? ($old[$key] ?? $default) : $default;
    }

    function csrf_token(): string
    {
        return Csrf::token();
    }

    function csrf_field(): string
    {
        return Csrf::field();
    }

    function abort(int $status = 404, string $message = ''): never
    {
        throw new HttpException($status, $message);
    }

    function logger(string $message): void
    {
        $line = sprintf("[%s] %s\n", date('Y-m-d H:i:s'), $message);
        @file_put_contents(BASE_PATH . '/storage/logs/app.log', $line, FILE_APPEND | LOCK_EX);
    }

    function format_bytes(int $bytes): string
    {
        if ($bytes < 1024) {
            return $bytes . ' B';
        }

        if ($bytes < 1024 * 1024) {
            return round($bytes / 1024, 1) . ' KB';
        }

        return round($bytes / (1024 * 1024), 1) . ' MB';
    }

    function format_datetime(?string $value, string $format = 'd M Y, H:i'): string
    {
        if ($value === null || $value === '') {
            return '-';
        }

        $timestamp = strtotime($value);

        return $timestamp === false ? $value : date($format, $timestamp);
    }
}
