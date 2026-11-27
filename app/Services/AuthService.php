<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\User;

/**
 * TRETS_01 sign-in rules: five consecutive failures lock the account for one
 * hour; a successful sign-in clears the counter.
 */
final class AuthService
{
    public const MAX_ATTEMPTS = 5;
    public const LOCKOUT_MINUTES = 60;

    /**
     * @return array{ok: bool, error?: string, user?: array<string, mixed>}
     */
    public static function attempt(string $username, string $password): array
    {
        $user = User::findByUsername($username);

        if ($user === null) {
            ActionLogger::record(
                null,
                'GUEST',
                'LOGIN_FAILED',
                'AUTH',
                'Unknown username "' . $username . '".'
            );

            return ['ok' => false, 'error' => 'Invalid username or password.'];
        }

        if ($user['account_status'] !== 'ACTIVE') {
            ActionLogger::record(
                (int) $user['user_id'],
                (string) $user['role'],
                'LOGIN_FAILED',
                'AUTH',
                'Account status is ' . $user['account_status'] . '.'
            );

            return ['ok' => false, 'error' => 'This account is not active. Contact the administrator.'];
        }

        if (self::isLocked($user)) {
            ActionLogger::record(
                (int) $user['user_id'],
                (string) $user['role'],
                'LOGIN_FAILED',
                'AUTH',
                'Account locked until ' . $user['lockout_until'] . '.'
            );

            return [
                'ok' => false,
                'error' => 'Too many failed attempts. Try again after '
                    . self::formatLockout((string) $user['lockout_until']) . '.',
            ];
        }

        // The lockout window has expired; start with a clean counter.
        if ($user['lockout_until'] !== null) {
            User::resetFailures((int) $user['user_id']);
            $user['lockout_until'] = null;
            $user['failed_login_attempts'] = 0;
        }

        if (! password_verify($password, (string) $user['password_hash'])) {
            $attempts = User::recordFailedAttempt((int) $user['user_id']);

            if ($attempts >= self::MAX_ATTEMPTS) {
                $until = date('Y-m-d H:i:s', time() + self::LOCKOUT_MINUTES * 60);
                User::lockUntil((int) $user['user_id'], $until);

                ActionLogger::record(
                    (int) $user['user_id'],
                    (string) $user['role'],
                    'ACCOUNT_LOCKED',
                    'AUTH',
                    'Locked until ' . $until . ' after ' . self::MAX_ATTEMPTS . ' failed attempts.'
                );

                return [
                    'ok' => false,
                    'error' => 'Too many failed attempts. The account is locked for '
                        . self::LOCKOUT_MINUTES . ' minutes.',
                ];
            }

            ActionLogger::record(
                (int) $user['user_id'],
                (string) $user['role'],
                'LOGIN_FAILED',
                'AUTH',
                'Wrong password (' . $attempts . '/' . self::MAX_ATTEMPTS . ').'
            );

            return ['ok' => false, 'error' => 'Invalid username or password.'];
        }

        User::resetFailures((int) $user['user_id']);

        ActionLogger::record(
            (int) $user['user_id'],
            (string) $user['role'],
            'LOGIN',
            'AUTH',
            'User ' . $user['username'] . ' signed in.'
        );

        return ['ok' => true, 'user' => $user];
    }

    /**
     * @param  array<string, mixed>  $user
     */
    private static function isLocked(array $user): bool
    {
        return $user['lockout_until'] !== null
            && strtotime((string) $user['lockout_until']) > time();
    }

    private static function formatLockout(string $until): string
    {
        $timestamp = strtotime($until);

        return $timestamp === false ? $until : date('H:i', $timestamp);
    }
}
