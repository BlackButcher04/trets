<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

final class Ticket
{
    /**
     * @param  array<string, mixed>  $data
     */
    public static function create(array $data): void
    {
        $statement = Database::connection()->prepare(
            'INSERT INTO `ticket`
                (`ticket_id`, `register_id`, `created_by_user_id`, `system_id`, `issue_id`,
                 `ticket_title`, `description`, `ticket_status`, `ticket_create_date`)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );

        $statement->execute([
            $data['ticket_id'],
            $data['register_id'],
            $data['created_by_user_id'],
            $data['system_id'],
            $data['issue_id'],
            $data['ticket_title'],
            $data['description'],
            $data['ticket_status'],
            $data['ticket_create_date'],
        ]);
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function findWithDetails(string $ticketId): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT t.*,
                    s.`system_name`,
                    it.`issue_name`,
                    p.`priority_name`,
                    p.`sla_hours`,
                    cu.`name` AS `created_by_name`,
                    cu.`email` AS `created_by_email`,
                    tu.`name` AS `assigned_tech_name`
               FROM `ticket` t
               JOIN `system` s          ON s.`system_id`   = t.`system_id`
               JOIN `issue_type` it     ON it.`issue_id`   = t.`issue_id`
               JOIN `priority_sla` p    ON p.`priority_id` = it.`priority_id`
               JOIN `user` cu           ON cu.`user_id`    = t.`created_by_user_id`
               LEFT JOIN `user` tu      ON tu.`user_id`    = t.`assigned_tech_id`
              WHERE t.`ticket_id` = ?
              LIMIT 1'
        );

        $statement->execute([$ticketId]);
        $row = $statement->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : $row;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function paginateForUser(int $userId, ?string $status, int $limit, int $offset): array
    {
        $sql = 'SELECT `ticket_id`, `ticket_title`, `ticket_status`, `ticket_create_date`,
                       `system_name`, `issue_name`, `priority_name`
                  FROM `v_ticket_overview`
                 WHERE `created_by_user_id` = ?';
        $parameters = [$userId];

        if ($status !== null) {
            $sql .= ' AND `ticket_status` = ?';
            $parameters[] = $status;
        }

        $sql .= ' ORDER BY `ticket_create_date` DESC, `ticket_id` DESC LIMIT ? OFFSET ?';

        $statement = Database::connection()->prepare($sql);
        $index = 1;

        foreach ($parameters as $value) {
            $statement->bindValue($index++, $value);
        }

        $statement->bindValue($index++, $limit, PDO::PARAM_INT);
        $statement->bindValue($index, $offset, PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function countForUser(int $userId, ?string $status): int
    {
        $sql = 'SELECT COUNT(*) FROM `ticket` WHERE `created_by_user_id` = ?';
        $parameters = [$userId];

        if ($status !== null) {
            $sql .= ' AND `ticket_status` = ?';
            $parameters[] = $status;
        }

        $statement = Database::connection()->prepare($sql);
        $statement->execute($parameters);

        return (int) $statement->fetchColumn();
    }

    /**
     * @return array{open: int, in_progress: int, resolved: int, closed: int, total: int}
     */
    public static function countsForUser(int $userId): array
    {
        $statement = Database::connection()->prepare(
            "SELECT
                COALESCE(SUM(`ticket_status` = 'OPEN'), 0)        AS `open_count`,
                COALESCE(SUM(`ticket_status` = 'IN_PROGRESS'), 0) AS `in_progress_count`,
                COALESCE(SUM(`ticket_status` = 'RESOLVED'), 0)    AS `resolved_count`,
                COALESCE(SUM(`ticket_status` = 'CLOSED'), 0)      AS `closed_count`,
                COUNT(*)                                          AS `total_count`
               FROM `ticket`
              WHERE `created_by_user_id` = ?"
        );

        $statement->execute([$userId]);
        $row = $statement->fetch(PDO::FETCH_ASSOC) ?: [];

        return [
            'open' => (int) ($row['open_count'] ?? 0),
            'in_progress' => (int) ($row['in_progress_count'] ?? 0),
            'resolved' => (int) ($row['resolved_count'] ?? 0),
            'closed' => (int) ($row['closed_count'] ?? 0),
            'total' => (int) ($row['total_count'] ?? 0),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function recentForUser(int $userId, int $limit): array
    {
        $statement = Database::connection()->prepare(
            'SELECT `ticket_id`, `ticket_title`, `ticket_status`, `ticket_create_date`,
                    `system_name`, `issue_name`
               FROM `v_ticket_overview`
              WHERE `created_by_user_id` = ?
              ORDER BY `ticket_create_date` DESC, `ticket_id` DESC
              LIMIT ?'
        );

        $statement->bindValue(1, $userId, PDO::PARAM_INT);
        $statement->bindValue(2, $limit, PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Open tickets nobody has accepted yet, oldest first.
     *
     * @return list<array<string, mixed>>
     */
    public static function availableQueue(int $limit = 200): array
    {
        $statement = Database::connection()->prepare(
            "SELECT `ticket_id`, `ticket_title`, `ticket_status`, `ticket_create_date`,
                    `system_name`, `issue_name`, `priority_name`
               FROM `v_ticket_overview`
              WHERE `ticket_status` = 'OPEN' AND `assigned_tech_id` IS NULL
              ORDER BY `ticket_create_date` ASC, `ticket_id` ASC
              LIMIT ?"
        );

        $statement->bindValue(1, $limit, PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Tickets assigned to the technician and still active (not closed).
     *
     * @return list<array<string, mixed>>
     */
    public static function assignedQueue(int $technicianId, int $limit = 200): array
    {
        $statement = Database::connection()->prepare(
            "SELECT `ticket_id`, `ticket_title`, `ticket_status`, `ticket_create_date`,
                    `system_name`, `issue_name`, `priority_name`
               FROM `v_ticket_overview`
              WHERE `assigned_tech_id` = ?
                AND `ticket_status` IN ('OPEN', 'IN_PROGRESS', 'RESOLVED')
              ORDER BY `ticket_create_date` DESC, `ticket_id` DESC
              LIMIT ?"
        );

        $statement->bindValue(1, $technicianId, PDO::PARAM_INT);
        $statement->bindValue(2, $limit, PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Claim an open, unassigned ticket. Returns false when another technician
     * won the race.
     */
    public static function accept(string $ticketId, int $technicianId): bool
    {
        $statement = Database::connection()->prepare(
            "UPDATE `ticket`
                SET `assigned_tech_id` = ?, `ticket_status` = 'IN_PROGRESS'
              WHERE `ticket_id` = ?
                AND `assigned_tech_id` IS NULL
                AND `ticket_status` = 'OPEN'"
        );

        $statement->execute([$technicianId, $ticketId]);

        return $statement->rowCount() === 1;
    }
}
