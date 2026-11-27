<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

final class ProductionServer
{
    /**
     * @return list<array<string, mixed>>
     */
    public static function all(): array
    {
        $statement = Database::connection()->query(
            'SELECT * FROM `production_server` ORDER BY `hostname`'
        );

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function find(int $id): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT * FROM `production_server` WHERE `server_id` = ? LIMIT 1'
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
            'INSERT INTO `production_server`
                (`hostname`, `server_ip`, `server_os`, `environment`, `server_status`,
                 `server_model`, `server_cpu`, `server_cpu_status`, `server_memory`,
                 `server_memory_status`, `server_storage`, `server_storage_status`,
                 `server_uptime`, `server_network_interface`, `server_remote_id`,
                 `server_remote_vault_ref`)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );

        $statement->execute(self::parameters($data));

        return (int) Database::connection()->lastInsertId();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function update(int $id, array $data): void
    {
        $statement = Database::connection()->prepare(
            'UPDATE `production_server`
                SET `hostname` = ?, `server_ip` = ?, `server_os` = ?, `environment` = ?,
                    `server_status` = ?, `server_model` = ?, `server_cpu` = ?,
                    `server_cpu_status` = ?, `server_memory` = ?, `server_memory_status` = ?,
                    `server_storage` = ?, `server_storage_status` = ?, `server_uptime` = ?,
                    `server_network_interface` = ?, `server_remote_id` = ?,
                    `server_remote_vault_ref` = ?
              WHERE `server_id` = ?'
        );

        $parameters = self::parameters($data);
        $parameters[] = $id;

        $statement->execute($parameters);
    }

    public static function hostnameTaken(string $hostname, ?int $ignoreId = null): bool
    {
        return self::valueTaken('hostname', $hostname, $ignoreId);
    }

    public static function ipTaken(string $ip, ?int $ignoreId = null): bool
    {
        return self::valueTaken('server_ip', $ip, $ignoreId);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return list<mixed>
     */
    private static function parameters(array $data): array
    {
        $fields = [
            'hostname', 'server_ip', 'server_os', 'environment', 'server_status',
            'server_model', 'server_cpu', 'server_cpu_status', 'server_memory',
            'server_memory_status', 'server_storage', 'server_storage_status',
            'server_uptime', 'server_network_interface', 'server_remote_id',
            'server_remote_vault_ref',
        ];

        $parameters = [];

        foreach ($fields as $field) {
            $value = $data[$field] ?? null;
            $parameters[] = $value === '' ? null : $value;
        }

        return $parameters;
    }

    private static function valueTaken(string $column, string $value, ?int $ignoreId): bool
    {
        $sql = 'SELECT 1 FROM `production_server` WHERE `' . $column . '` = ?';
        $parameters = [$value];

        if ($ignoreId !== null) {
            $sql .= ' AND `server_id` <> ?';
            $parameters[] = $ignoreId;
        }

        $statement = Database::connection()->prepare($sql . ' LIMIT 1');
        $statement->execute($parameters);

        return $statement->fetchColumn() !== false;
    }
}
