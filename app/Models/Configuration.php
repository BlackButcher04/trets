<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

final class Configuration
{
    public static function get(string $key, ?string $default = null): ?string
    {
        $statement = Database::connection()->prepare(
            'SELECT `config_value` FROM `configuration` WHERE `config_key` = ? LIMIT 1'
        );

        $statement->execute([$key]);
        $value = $statement->fetchColumn();

        if ($value === false || $value === null) {
            return $default;
        }

        return (string) $value;
    }

    /**
     * @return array<string, string|null>
     */
    public static function all(): array
    {
        $rows = Database::connection()
            ->query('SELECT `config_key`, `config_value` FROM `configuration`')
            ->fetchAll(PDO::FETCH_ASSOC);

        $values = [];

        foreach ($rows as $row) {
            $values[(string) $row['config_key']] = $row['config_value'];
        }

        return $values;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function priorities(): array
    {
        return Database::connection()
            ->query('SELECT * FROM `priority_sla` ORDER BY `priority_id`')
            ->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @param  array<int, int>  $hours priority_id => hours
     */
    public static function updateSla(array $hours): void
    {
        $statement = Database::connection()->prepare(
            'UPDATE `priority_sla` SET `sla_hours` = ? WHERE `priority_id` = ?'
        );

        foreach ($hours as $priorityId => $slaHours) {
            $statement->execute([(int) $slaHours, (int) $priorityId]);
        }
    }

    /**
     * @param  array<string, string|null>  $values
     */
    public static function setMany(array $values, int $adminId): void
    {
        $statement = Database::connection()->prepare(
            "INSERT INTO `configuration`
                (`config_key`, `config_type`, `config_value`, `updated_by_admin_id`, `updated_at`)
             VALUES (?, 'TEXT', ?, ?, ?)
             ON DUPLICATE KEY UPDATE
                `config_value` = VALUES(`config_value`),
                `updated_by_admin_id` = VALUES(`updated_by_admin_id`),
                `updated_at` = VALUES(`updated_at`)"
        );

        $now = date('Y-m-d H:i:s');

        foreach ($values as $key => $value) {
            $statement->execute([$key, $value, $adminId, $now]);
        }
    }
}
