<?php

declare(strict_types=1);

namespace App\Support;

/**
 * TRETS_01 password rule: at least 8 characters with one uppercase letter,
 * one lowercase letter and one digit (bcrypt stops at 72 bytes).
 */
final class PasswordPolicy
{
    public const MIN_LENGTH = 8;
    public const MAX_BYTES = 72;
    public const TEMP_LENGTH = 12;

    /**
     * @return list<string>
     */
    public static function errors(string $password): array
    {
        $errors = [];

        if (mb_strlen($password) < self::MIN_LENGTH) {
            $errors[] = sprintf('Password must be at least %d characters.', self::MIN_LENGTH);
        }

        if (strlen($password) > self::MAX_BYTES) {
            $errors[] = sprintf('Password must not exceed %d characters.', self::MAX_BYTES);
        }

        if (preg_match('/[A-Z]/', $password) !== 1) {
            $errors[] = 'Password must contain at least one uppercase letter.';
        }

        if (preg_match('/[a-z]/', $password) !== 1) {
            $errors[] = 'Password must contain at least one lowercase letter.';
        }

        if (preg_match('/[0-9]/', $password) !== 1) {
            $errors[] = 'Password must contain at least one digit.';
        }

        return $errors;
    }

    /**
     * Generate a temporary password that satisfies the policy and avoids
     * characters that are easy to misread (I, O, l, 0, 1).
     */
    public static function temporary(): string
    {
        $upper = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
        $lower = 'abcdefghijkmnopqrstuvwxyz';
        $digits = '23456789';
        $all = $upper . $lower . $digits;

        $characters = [
            $upper[random_int(0, strlen($upper) - 1)],
            $lower[random_int(0, strlen($lower) - 1)],
            $digits[random_int(0, strlen($digits) - 1)],
        ];

        while (count($characters) < self::TEMP_LENGTH) {
            $characters[] = $all[random_int(0, strlen($all) - 1)];
        }

        shuffle($characters);

        return implode('', $characters);
    }
}
