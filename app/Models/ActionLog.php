<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

final class ActionLog
{
    /**
     * @param  array{user_id?: int|string, action_type?: string, date_from?: string, date_to?: string}  $filters
     * @return list<array<string, mixed>>
     */
    public static function paginate(array $filters, int $limit, int $offset): array
    {
        [$where, $parameters] = self::where($filters);

        $sql = 'SELECT al.*, u.`name` AS `user_name`
                  FROM `action_log` al
                  LEFT JOIN `user` u ON u.`user_id` = al.`user_id`'
            . $where
            . ' ORDER BY al.`created_at` DESC, al.`log_id` DESC LIMIT ? OFFSET ?';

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

    /**
     * @param  array{user_id?: int|string, action_type?: string, date_from?: string, date_to?: string}  $filters
     */
    public static function count(array $filters): int
    {
        [$where, $parameters] = self::where($filters);

        $statement = Database::connection()->prepare(
            'SELECT COUNT(*) FROM `action_log` al' . $where
        );
        $statement->execute($parameters);

        return (int) $statement->fetchColumn();
    }

    /**
     * @param  array{user_id?: int|string, action_type?: string, date_from?: string, date_to?: string}  $filters
     * @return list<array<string, mixed>>
     */
    public static function exportRows(array $filters, int $limit = 5000): array
    {
        [$where, $parameters] = self::where($filters);

        $sql = 'SELECT al.*, u.`name` AS `user_name`
                  FROM `action_log` al
                  LEFT JOIN `user` u ON u.`user_id` = al.`user_id`'
            . $where
            . ' ORDER BY al.`created_at` DESC, al.`log_id` DESC LIMIT ?';

        $statement = Database::connection()->prepare($sql);
        $index = 1;

        foreach ($parameters as $value) {
            $statement->bindValue($index++, $value);
        }

        $statement->bindValue($index, $limit, PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @return list<string>
     */
    public static function actionTypes(): array
    {
        return Database::connection()
            ->query('SELECT DISTINCT `action_type` FROM `action_log` ORDER BY `action_type`')
            ->fetchAll(PDO::FETCH_COLUMN);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function users(): array
    {
        return Database::connection()->query(
            'SELECT DISTINCT u.`user_id`, u.`name`, u.`username`
               FROM `action_log` al
               JOIN `user` u ON u.`user_id` = al.`user_id`
              ORDER BY u.`name`'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{0: string, 1: list<mixed>}
     */
    private static function where(array $filters): array
    {
        $clauses = [];
        $parameters = [];

        if (! empty($filters['user_id'])) {
            $clauses[] = 'al.`user_id` = ?';
            $parameters[] = (int) $filters['user_id'];
        }

        if (! empty($filters['action_type'])) {
            $clauses[] = 'al.`action_type` = ?';
            $parameters[] = (string) $filters['action_type'];
        }

        if (! empty($filters['date_from'])) {
            $clauses[] = 'al.`created_at` >= ?';
            $parameters[] = (string) $filters['date_from'] . ' 00:00:00';
        }

        if (! empty($filters['date_to'])) {
            $clauses[] = 'al.`created_at` <= ?';
            $parameters[] = (string) $filters['date_to'] . ' 23:59:59';
        }

        return [
            $clauses === [] ? '' : ' WHERE ' . implode(' AND ', $clauses),
            $parameters,
        ];
    }
}
