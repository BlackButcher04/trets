<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

final class Router
{
    /**
     * @param  list<array{0: string|list<string>, 1: string, 2: array{0: class-string, 1: string}, 3?: list<class-string|array{0: class-string, 1?: mixed}>}>  $routes
     */
    public function __construct(private readonly array $routes)
    {
    }

    public function dispatch(Request $request): void
    {
        $method = $request->method();
        $allowed = [];

        foreach ($this->routes as $route) {
            $methods = array_map('strtoupper', (array) ($route[0] ?? 'GET'));
            $path = (string) ($route[1] ?? '/');
            $handler = $route[2] ?? null;
            $middleware = $route[3] ?? [];

            if (! preg_match($this->compile($path), $request->path(), $matches)) {
                continue;
            }

            $allowed = array_merge($allowed, $methods);

            if (! in_array($method, $methods, true)) {
                continue;
            }

            array_shift($matches);
            $request->setRouteParams($matches);

            foreach ($middleware as $entry) {
                $class = is_array($entry) ? ($entry[0] ?? null) : $entry;
                $args = is_array($entry) ? array_slice($entry, 1) : [];

                if (! is_string($class) || ! class_exists($class)) {
                    throw new RuntimeException('Invalid middleware for ' . $path);
                }

                /** @var Middleware $instance */
                $instance = new $class(...$args);
                $instance->handle($request);
            }

            if (! is_array($handler) || count($handler) !== 2) {
                throw new RuntimeException('Invalid route handler for ' . $path);
            }

            [$controller, $action] = $handler;
            (new $controller())->{$action}($request, ...$matches);

            return;
        }

        if ($allowed !== []) {
            throw new HttpException(405, 'Method not allowed');
        }

        throw new HttpException(404, 'Page not found');
    }

    private function compile(string $path): string
    {
        $pattern = '';

        foreach (explode('/', trim($path, '/')) as $segment) {
            if ($segment === '') {
                continue;
            }

            $pattern .= preg_match('/^\{[a-zA-Z_][a-zA-Z0-9_]*\}$/', $segment) === 1
                ? '/([^/]+)'
                : '/' . preg_quote($segment, '#');
        }

        return '#^' . ($pattern === '' ? '/' : $pattern) . '$#';
    }
}
