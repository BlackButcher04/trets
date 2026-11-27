<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

final class System
{
    /**
     * Systems the user is actively registered for and that are still active.
     *
     * @return list<array{system_id: int, system_name: string}>
     */
    public static function activeForUser(int $userId): array
    {
        $statement = Database::connection()->prepare(
            "SELECT s.`system_id`, s.`system_name`
               FROM `system_register` sr
               JOIN `system` s ON s.`system_id` = sr.`system_id`
              WHERE sr.`user_id` = ?
                AND sr.`register_status` = 'ACTIVE'
                AND s.`system_status` = 'ACTIVE'
              ORDER BY s.`system_name`"
        );

        $statement->execute([$userId]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function all(): array
    {
        $statement = Database::connection()->query(
            "SELECT s.*,
                    (SELECT COUNT(*) FROM `ticket` t
                      WHERE t.`system_id` = s.`system_id`
                        AND t.`ticket_status` <> 'CLOSED') AS `open_tickets`
               FROM `system` s
              ORDER BY s.`system_name`"
        );

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function find(int $id): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT * FROM `system` WHERE `system_id` = ? LIMIT 1'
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
            'INSERT INTO `system`
                (`system_name`, `system_description`, `owner_department`,
                 `system_github_link`, `system_status`)
             VALUES (?, ?, ?, ?, ?)'
        );

        $statement->execute([
            $data['system_name'],
            $data['system_description'] ?: null,
            $data['owner_department'] ?: null,
            $data['system_github_link'] ?: null,
            $data['system_status'],
        ]);

        return (int) Database::connection()->lastInsertId();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function update(int $id, array $data): void
    {
        $statement = Database::connection()->prepare(
            'UPDATE `system`
                SET `system_name` = ?, `system_description` = ?, `owner_department` = ?,
                    `system_github_link` = ?, `system_status` = ?
              WHERE `system_id` = ?'
        );

        $statement->execute([
            $data['system_name'],
            $data['system_description'] ?: null,
            $data['owner_department'] ?: null,
            $data['system_github_link'] ?: null,
            $data['system_status'],
            $id,
        ]);
    }

    public static function nameTaken(string $name, ?int $ignoreId = null): bool
    {
        $sql = 'SELECT 1 FROM `system` WHERE `system_name` = ?';
        $parameters = [$name];

        if ($ignoreId !== null) {
            $sql .= ' AND `system_id` <> ?';
            $parameters[] = $ignoreId;
        }

        $statement = Database::connection()->prepare($sql . ' LIMIT 1');
        $statement->execute($parameters);

        return $statement->fetchColumn() !== false;
    }

    public static function openTicketCount(int $id): int
    {
        $statement = Database::connection()->prepare(
            "SELECT COUNT(*) FROM `ticket`
              WHERE `system_id` = ? AND `ticket_status` <> 'CLOSED'"
        );

        $statement->execute([$id]);

        return (int) $statement->fetchColumn();
    }
}
