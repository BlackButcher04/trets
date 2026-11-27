<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Session-backed authentication state.
 *
 * The database lookup and password verification live in
 * App\Services\AuthService; this class only remembers who is signed in.
 */
final class Auth
{
    private const SESSION_KEY = '_auth';
    private const INTENDED_KEY = '_intended';

    /** @return array<string, mixed>|null */
    public static function user(): ?array
    {
        $user = $_SESSION[self::SESSION_KEY] ?? null;

        return is_array($user) ? $user : null;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function id(): ?int
    {
        $user = self::user();

        return $user === null ? null : (int) $user['user_id'];
    }

    public static function role(): ?string
    {
        $user = self::user();

        return $user === null ? null : (string) $user['role'];
    }

    /**
     * @param  array<string, mixed>  $user
     */
    public static function login(array $user): void
    {
        Session::regenerate();

        $_SESSION[self::SESSION_KEY] = [
            'user_id' => (int) $user['user_id'],
            'name' => (string) $user['name'],
            'username' => (string) $user['username'],
            'role' => (string) $user['role'],
            'must_change_password' => (bool) $user['must_change_password'],
        ];
    }

    public static function logout(): void
    {
        unset($_SESSION[self::SESSION_KEY], $_SESSION[self::INTENDED_KEY]);
        Session::regenerate();
    }

    public static function mustChangePassword(): bool
    {
        $user = self::user();

        return $user !== null && (bool) ($user['must_change_password'] ?? false);
    }

    public static function clearMustChangePassword(): void
    {
        if (isset($_SESSION[self::SESSION_KEY])) {
            $_SESSION[self::SESSION_KEY]['must_change_password'] = false;
        }
    }

    /**
     * Landing page for the signed-in role.
     */
    public static function home(): string
    {
        return match (self::role()) {
            'USER' => '/dashboard',
            'TECHNICIAN' => '/technician/queue',
            'ADMIN' => '/admin',
            default => '/login',
        };
    }

    public static function intended(string $path): void
    {
        if (in_array($path, ['/login', '/forgot-password', '/password/set'], true)) {
            return;
        }

        $_SESSION[self::INTENDED_KEY] = $path;
    }

    public static function pullIntended(): ?string
    {
        $path = $_SESSION[self::INTENDED_KEY] ?? null;
        unset($_SESSION[self::INTENDED_KEY]);

        return is_string($path) && $path !== '' ? $path : null;
    }
}
