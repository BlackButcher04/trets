<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

final class IssueType
{
    /**
     * Issue types enabled for any system the user is actively registered for.
     * One row per (issue type, system) so the form can filter by system.
     *
     * @return list<array{issue_id: int, issue_name: string, system_id: int}>
     */
    public static function activeForUser(int $userId): array
    {
        $statement = Database::connection()->prepare(
            "SELECT DISTINCT it.`issue_id`, it.`issue_name`, sit.`system_id`
               FROM `system_register` sr
               JOIN `system` s            ON s.`system_id` = sr.`system_id`
               JOIN `system_issue_type` sit ON sit.`system_id` = sr.`system_id` AND sit.`is_active` = 1
               JOIN `issue_type` it        ON it.`issue_id` = sit.`issue_id`
              WHERE sr.`user_id` = ?
                AND sr.`register_status` = 'ACTIVE'
                AND s.`system_status` = 'ACTIVE'
              ORDER BY it.`issue_name`"
        );

        $statement->execute([$userId]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function isActiveForSystem(int $issueId, int $systemId): bool
    {
        $statement = Database::connection()->prepare(
            'SELECT 1
               FROM `system_issue_type`
              WHERE `system_id` = ? AND `issue_id` = ? AND `is_active` = 1
              LIMIT 1'
        );

        $statement->execute([$systemId, $issueId]);

        return $statement->fetchColumn() !== false;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function allWithPriority(): array
    {
        $statement = Database::connection()->query(
            "SELECT it.*, p.`priority_name`,
                    (SELECT COUNT(*) FROM `system_issue_type` sit
                      WHERE sit.`issue_id` = it.`issue_id` AND sit.`is_active` = 1) AS `active_systems`
               FROM `issue_type` it
               JOIN `priority_sla` p ON p.`priority_id` = it.`priority_id`
              ORDER BY it.`issue_name`"
        );

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function find(int $id): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT * FROM `issue_type` WHERE `issue_id` = ? LIMIT 1'
        );

        $statement->execute([$id]);
        $row = $statement->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : $row;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function priorities(): array
    {
        $statement = Database::connection()->query(
            'SELECT * FROM `priority_sla` ORDER BY `sla_hours` ASC'
        );

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function nameTaken(string $name, ?int $ignoreId = null): bool
    {
        $sql = 'SELECT 1 FROM `issue_type` WHERE `issue_name` = ?';
        $parameters = [$name];

        if ($ignoreId !== null) {
            $sql .= ' AND `issue_id` <> ?';
            $parameters[] = $ignoreId;
        }

        $statement = Database::connection()->prepare($sql . ' LIMIT 1');
        $statement->execute($parameters);

        return $statement->fetchColumn() !== false;
    }

    public static function countAll(): int
    {
        return (int) Database::connection()->query('SELECT COUNT(*) FROM `issue_type`')->fetchColumn();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function create(array $data): int
    {
        $statement = Database::connection()->prepare(
            'INSERT INTO `issue_type` (`issue_name`, `issue_description`, `priority_id`)
             VALUES (?, ?, ?)'
        );

        $statement->execute([
            $data['issue_name'],
            $data['issue_description'] ?: null,
            $data['priority_id'],
        ]);

        return (int) Database::connection()->lastInsertId();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function update(int $id, array $data): void
    {
        $statement = Database::connection()->prepare(
            'UPDATE `issue_type`
                SET `issue_name` = ?, `issue_description` = ?, `priority_id` = ?
              WHERE `issue_id` = ?'
        );

        $statement->execute([
            $data['issue_name'],
            $data['issue_description'] ?: null,
            $data['priority_id'],
            $id,
        ]);
    }

    /**
     * @return list<int>
     */
    public static function activeSystemIds(int $issueId): array
    {
        $statement = Database::connection()->prepare(
            'SELECT `system_id` FROM `system_issue_type`
              WHERE `issue_id` = ? AND `is_active` = 1'
        );

        $statement->execute([$issueId]);

        return array_map('intval', $statement->fetchAll(PDO::FETCH_COLUMN));
    }

    /**
     * Replace the issue type's system map.
     *
     * @param  list<int>  $systemIds
     */
    public static function syncSystems(int $issueId, array $systemIds): void
    {
        $pdo = Database::connection();
        $pdo->beginTransaction();

        try {
            $pdo->prepare('DELETE FROM `system_issue_type` WHERE `issue_id` = ?')
                ->execute([$issueId]);

            $insert = $pdo->prepare(
                'INSERT INTO `system_issue_type` (`system_id`, `issue_id`, `is_active`)
                 VALUES (?, ?, 1)'
            );

            foreach ($systemIds as $systemId) {
                $insert->execute([$systemId, $issueId]);
            }

            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            throw $e;
        }
    }
}
