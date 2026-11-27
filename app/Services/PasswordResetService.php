<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Models\User;
use App\Support\Mailer;
use App\Support\PasswordPolicy;

/**
 * TRETS_01 A-1: a temporary password is emailed, and the account must replace
 * it after the first sign-in.
 */
final class PasswordResetService
{
    /**
     * Issue a temporary password. Always silent about whether the address
     * exists, so the endpoint cannot be used to enumerate accounts.
     */
    public static function request(string $email): void
    {
        $user = User::findByEmail($email);

        if ($user === null || $user['account_status'] !== 'ACTIVE') {
            return;
        }

        $temporary = PasswordPolicy::temporary();

        User::updatePassword(
            (int) $user['user_id'],
            password_hash($temporary, PASSWORD_BCRYPT),
            true
        );
        User::resetFailures((int) $user['user_id']);

        ActionLogger::record(
            (int) $user['user_id'],
            (string) $user['role'],
            'PASSWORD_RESET_REQUEST',
            'AUTH',
            'Temporary password issued.'
        );

        Mailer::send(
            (string) $user['email'],
            'TRETS temporary password',
            self::emailBody($user, $temporary)
        );
    }

    /**
     * @return list<string> validation errors; empty when the password was changed
     */
    public static function change(int $userId, string $newPassword): array
    {
        $user = User::findById($userId);

        if ($user === null) {
            return ['Account not found.'];
        }

        $errors = PasswordPolicy::errors($newPassword);

        if (password_verify($newPassword, (string) $user['password_hash'])) {
            $errors[] = 'The new password must differ from the temporary password.';
        }

        if ($errors !== []) {
            return $errors;
        }

        User::updatePassword($userId, password_hash($newPassword, PASSWORD_BCRYPT), false);

        ActionLogger::record(
            $userId,
            (string) $user['role'],
            'PASSWORD_CHANGED',
            'AUTH',
            'Password replaced after temporary reset.'
        );

        Auth::clearMustChangePassword();

        return [];
    }

    /**
     * @param  array<string, mixed>  $user
     */
    private static function emailBody(array $user, string $temporary): string
    {
        return 'Hello ' . $user['name'] . ",\n\n"
            . 'A temporary password was requested for your TRETS account ('
            . $user['username'] . ").\n\n"
            . 'Temporary password: ' . $temporary . "\n\n"
            . 'Sign in at ' . url('login') . ' - you will be asked to set a new password immediately.' . "\n\n"
            . "If you did not request this, contact the administrator.\n";
    }
}
