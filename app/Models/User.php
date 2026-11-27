<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;
use Throwable;

/**
 * Table gateway for `user` (all three roles share this table).
 */
final class User
{
    /**
     * @return array<string, mixed>|null
     */
    public static function findById(int $id): ?array
    {
        return self::fetchOne(
            'SELECT * FROM `user` WHERE `user_id` = ? LIMIT 1',
            [$id]
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function findByUsername(string $username): ?array
    {
        return self::fetchOne(
            'SELECT * FROM `user` WHERE `username` = ? LIMIT 1',
            [$username]
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function findByEmail(string $email): ?array
    {
        return self::fetchOne(
            'SELECT * FROM `user` WHERE `email` = ? LIMIT 1',
            [$email]
        );
    }

    public static function updatePassword(int $id, string $hash, bool $mustChange): bool
    {        $statement = Database::connection()->prepare(
            'UPDATE `user`
                SET `password_hash` = ?, `must_change_password` = ?
              WHERE `user_id` = ?'
        );

        return $statement->execute([$hash, $mustChange ? 1 : 0, $id]);
    }

    public static function updateProfile(int $id, string $email, string $phone): void
    {
        Database::connection()
            ->prepare('UPDATE `user` SET `email` = ?, `phone` = ? WHERE `user_id` = ?')
            ->execute([$email, $phone !== '' ? $phone : null, $id]);
    }

    /**
     * Increment the failure counter and return the new value.
     */
    public static function recordFailedAttempt(int $id): int
    {
        $pdo = Database::connection();

        $pdo->prepare(
            'UPDATE `user` SET `failed_login_attempts` = `failed_login_attempts` + 1 WHERE `user_id` = ?'
        )->execute([$id]);

        $statement = $pdo->prepare(
            'SELECT `failed_login_attempts` FROM `user` WHERE `user_id` = ?'
        );
        $statement->execute([$id]);

        return (int) $statement->fetchColumn();
    }

    public static function lockUntil(int $id, string $until): void
    {
        Database::connection()
            ->prepare(
                'UPDATE `user`
                    SET `lockout_until` = ?, `failed_login_attempts` = 0
                  WHERE `user_id` = ?'
            )
            ->execute([$until, $id]);
    }

    public static function resetFailures(int $id): void
    {
        Database::connection()
            ->prepare(
                'UPDATE `user`
                    SET `failed_login_attempts` = 0, `lockout_until` = NULL
                  WHERE `user_id` = ?'
            )
            ->execute([$id]);
    }

    /**
     * @param  list<int|string>  $parameters
     * @return array<string, mixed>|null
     */
    private static function fetchOne(string $sql, array $parameters): ?array
    {
        $statement = Database::connection()->prepare($sql);
        $statement->execute($parameters);
        $row = $statement->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : $row;
    }

    /**
     * Customer accounts only - technicians and administrators have their own screens.
     *
     * @return list<array<string, mixed>>
     */
    public static function usersForAdmin(): array
    {
        $statement = Database::connection()->query(
            "SELECT u.*, nu.`company_or_dept`
               FROM `user` u
               LEFT JOIN `normal_user` nu ON nu.`user_id` = u.`user_id`
              WHERE u.`role` = 'USER'
              ORDER BY u.`name`"
        );

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Administrator accounts with their admin profile.
     *
     * @return list<array<string, mixed>>
     */
    public static function adminsForAdmin(): array
    {
        $statement = Database::connection()->query(
            "SELECT u.*, a.`admin_level`
               FROM `user` u
               JOIN `admin` a ON a.`user_id` = u.`user_id`
              WHERE u.`role` = 'ADMIN'
              ORDER BY u.`name`"
        );

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function techniciansForAdmin(): array
    {
        $statement = Database::connection()->query(
            'SELECT u.*, t.`specialization`, t.`team`, t.`telegram_chat_id`,
                    t.`allowed_notify`, t.`availability_status`, t.`managed_by_admin_id`
               FROM `user` u
               JOIN `technician` t ON t.`user_id` = u.`user_id`
              ORDER BY u.`name`'
        );

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function findAccount(int $id): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT u.*, nu.`company_or_dept`, a.`admin_level`,
                    t.`specialization`, t.`team`, t.`telegram_chat_id`,
                    t.`allowed_notify`, t.`availability_status`
               FROM `user` u
               LEFT JOIN `normal_user` nu ON nu.`user_id` = u.`user_id`
               LEFT JOIN `admin` a       ON a.`user_id`  = u.`user_id`
               LEFT JOIN `technician` t   ON t.`user_id`  = u.`user_id`
              WHERE u.`user_id` = ?
              LIMIT 1'
        );

        $statement->execute([$id]);
        $row = $statement->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : $row;
    }

    public static function usernameTaken(string $username, ?int $ignoreId = null): bool
    {
        return self::valueTaken('username', $username, $ignoreId);
    }

    public static function emailTaken(string $email, ?int $ignoreId = null): bool
    {
        return self::valueTaken('email', $email, $ignoreId);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function createAccount(array $data): int
    {
        $pdo = Database::connection();
        $pdo->beginTransaction();

        try {
            $statement = $pdo->prepare(
                'INSERT INTO `user`
                    (`name`, `username`, `password_hash`, `must_change_password`,
                     `email`, `phone`, `role`, `account_status`, `created_at`)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );

            $statement->execute([
                $data['name'],
                $data['username'],
                $data['password_hash'],
                ! empty($data['must_change_password']) ? 1 : 0,
                $data['email'],
                ($data['phone'] ?? '') !== '' ? $data['phone'] : null,
                $data['role'],
                $data['account_status'] ?? 'ACTIVE',
                date('Y-m-d H:i:s'),
            ]);

            $id = (int) $pdo->lastInsertId();

            switch ($data['role']) {
                case 'USER':
                    $pdo->prepare('INSERT INTO `normal_user` (`user_id`, `company_or_dept`) VALUES (?, ?)')
                        ->execute([$id, $data['company_or_dept'] ?? null]);
                    break;

                case 'ADMIN':
                    $pdo->prepare('INSERT INTO `admin` (`user_id`, `admin_level`) VALUES (?, ?)')
                        ->execute([$id, $data['admin_level'] ?? 'ADMIN']);
                    break;

                case 'TECHNICIAN':
                    $pdo->prepare(
                        'INSERT INTO `technician`
                            (`user_id`, `specialization`, `team`, `telegram_chat_id`,
                             `allowed_notify`, `availability_status`, `managed_by_admin_id`)
                         VALUES (?, ?, ?, ?, ?, ?, ?)'
                    )->execute([
                        $id,
                        $data['specialization'] ?? null,
                        $data['team'] ?? null,
                        ($data['telegram_chat_id'] ?? '') !== '' ? $data['telegram_chat_id'] : null,
                        ! empty($data['allowed_notify']) ? 1 : 0,
                        $data['availability_status'] ?? 'AVAILABLE',
                        $data['managed_by_admin_id'] ?? null,
                    ]);
                    break;
            }

            $pdo->commit();

            return $id;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            throw $e;
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function updateAccount(int $id, array $data): void
    {
        $pdo = Database::connection();
        $pdo->beginTransaction();

        try {
            $pdo->prepare(
                'UPDATE `user`
                    SET `name` = ?, `username` = ?, `email` = ?, `phone` = ?, `account_status` = ?
                  WHERE `user_id` = ?'
            )->execute([
                $data['name'],
                $data['username'],
                $data['email'],
                ($data['phone'] ?? '') !== '' ? $data['phone'] : null,
                $data['account_status'],
                $id,
            ]);

            switch ($data['role']) {
                case 'USER':
                    $pdo->prepare('UPDATE `normal_user` SET `company_or_dept` = ? WHERE `user_id` = ?')
                        ->execute([$data['company_or_dept'] ?? null, $id]);
                    break;

                case 'ADMIN':
                    $pdo->prepare('UPDATE `admin` SET `admin_level` = ? WHERE `user_id` = ?')
                        ->execute([$data['admin_level'] ?? 'ADMIN', $id]);
                    break;

                case 'TECHNICIAN':
                    $pdo->prepare(
                        'UPDATE `technician`
                            SET `specialization` = ?, `team` = ?, `telegram_chat_id` = ?,
                                `allowed_notify` = ?, `availability_status` = ?
                          WHERE `user_id` = ?'
                    )->execute([
                        $data['specialization'] ?? null,
                        $data['team'] ?? null,
                        ($data['telegram_chat_id'] ?? '') !== '' ? $data['telegram_chat_id'] : null,
                        ! empty($data['allowed_notify']) ? 1 : 0,
                        $data['availability_status'] ?? 'AVAILABLE',
                        $id,
                    ]);
                    break;
            }

            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            throw $e;
        }
    }

    private static function valueTaken(string $column, string $value, ?int $ignoreId): bool
    {
        $allowed = ['username', 'email'];

        if (! in_array($column, $allowed, true)) {
            return false;
        }

        $sql = 'SELECT 1 FROM `user` WHERE `' . $column . '` = ?';
        $parameters = [$value];

        if ($ignoreId !== null) {
            $sql .= ' AND `user_id` <> ?';
            $parameters[] = $ignoreId;
        }

        $sql .= ' LIMIT 1';

        $statement = Database::connection()->prepare($sql);
        $statement->execute($parameters);

        return $statement->fetchColumn() !== false;
    }
}
