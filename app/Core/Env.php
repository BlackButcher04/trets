<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Minimal .env reader.
 *
 * Values already present in the real environment take precedence, so the
 * same code can be configured by the shell in CI without editing .env.
 */
final class Env
{
    /** @var array<string, string> */
    private static array $values = [];

    public static function load(string $path): void
    {
        if (! is_file($path)) {
            return;
        }

        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];

        foreach ($lines as $line) {
            $line = trim($line);

            if ($line === '' || str_starts_with($line, '#') || ! str_contains($line, '=')) {
                continue;
            }

            [$key, $value] = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value);

            if (strlen($value) >= 2) {
                $quote = $value[0];

                if (($quote === '"' || $quote === "'") && $value[-1] === $quote) {
                    $value = substr($value, 1, -1);
                }
            }

            self::$values[$key] = $value;
        }
    }

    public static function get(string $key): ?string
    {
        $fromEnvironment = getenv($key);

        if ($fromEnvironment !== false) {
            return $fromEnvironment;
        }

        return self::$values[$key] ?? null;
    }
}
