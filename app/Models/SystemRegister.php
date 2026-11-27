<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

final class SystemRegister
{
    /**
     * @return array<string, mixed>|null
     */
    public static function findActive(int $userId, int $systemId): ?array
    {
        $statement = Database::connection()->prepare(
            "SELECT *
               FROM `system_register`
              WHERE `user_id` = ? AND `system_id` = ? AND `register_status` = 'ACTIVE'
              LIMIT 1"
        );

        $statement->execute([$userId, $systemId]);
        $row = $statement->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : $row;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function allWithNames(): array
    {
        $statement = Database::connection()->query(
            'SELECT sr.*, u.`name` AS `user_name`, u.`username`, s.`system_name`
               FROM `system_register` sr
               JOIN `user` u   ON u.`user_id`   = sr.`user_id`
               JOIN `system` s ON s.`system_id` = sr.`system_id`
              ORDER BY s.`system_name`, u.`name`'
        );

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function find(int $id): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT * FROM `system_register` WHERE `register_id` = ? LIMIT 1'
        );

        $statement->execute([$id]);
        $row = $statement->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : $row;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function create(array $data): int
    {
        $statement = Database::connection()->prepare(
            'INSERT INTO `system_register`
                (`user_id`, `system_id`, `register_status`, `registered_at`)
             VALUES (?, ?, ?, ?)'
        );

        $statement->execute([
            $data['user_id'],
            $data['system_id'],
            $data['register_status'],
            date('Y-m-d H:i:s'),
        ]);

        return (int) Database::connection()->lastInsertId();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function update(int $id, array $data): void
    {
        $statement = Database::connection()->prepare(
            'UPDATE `system_register`
                SET `user_id` = ?, `system_id` = ?, `register_status` = ?
              WHERE `register_id` = ?'
        );

        $statement->execute([
            $data['user_id'],
            $data['system_id'],
            $data['register_status'],
            $id,
        ]);
    }

    public static function pairTaken(int $userId, int $systemId, ?int $ignoreId = null): bool
    {
        $sql = 'SELECT 1 FROM `system_register` WHERE `user_id` = ? AND `system_id` = ?';
        $parameters = [$userId, $systemId];

        if ($ignoreId !== null) {
            $sql .= ' AND `register_id` <> ?';
            $parameters[] = $ignoreId;
        }

        $statement = Database::connection()->prepare($sql . ' LIMIT 1');
        $statement->execute($parameters);

        return $statement->fetchColumn() !== false;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function customers(): array
    {
        return Database::connection()
            ->query("SELECT `user_id`, `name`, `username` FROM `user` WHERE `role` = 'USER' ORDER BY `name`")
            ->fetchAll(PDO::FETCH_ASSOC);
    }
}
