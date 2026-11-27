<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

final class SystemDeployment
{
    /**
     * @return list<array<string, mixed>>
     */
    public static function all(): array
    {
        $statement = Database::connection()->query(
            'SELECT d.*, s.`system_name`, p.`hostname`, p.`server_ip`
               FROM `system_deployment` d
               JOIN `system` s            ON s.`system_id` = d.`system_id`
               JOIN `production_server` p ON p.`server_id` = d.`server_id`
              ORDER BY s.`system_name`, p.`hostname`'
        );

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function find(int $id): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT * FROM `system_deployment` WHERE `deployment_id` = ? LIMIT 1'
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
            'INSERT INTO `system_deployment`
                (`system_id`, `server_id`, `deploy_type`, `deploy_date`, `system_service_port`)
             VALUES (?, ?, ?, ?, ?)'
        );

        $statement->execute([
            $data['system_id'],
            $data['server_id'],
            $data['deploy_type'] ?: null,
            $data['deploy_date'] ?: null,
            $data['system_service_port'] !== '' ? $data['system_service_port'] : null,
        ]);

        return (int) Database::connection()->lastInsertId();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function update(int $id, array $data): void
    {
        $statement = Database::connection()->prepare(
            'UPDATE `system_deployment`
                SET `system_id` = ?, `server_id` = ?, `deploy_type` = ?,
                    `deploy_date` = ?, `system_service_port` = ?
              WHERE `deployment_id` = ?'
        );

        $statement->execute([
            $data['system_id'],
            $data['server_id'],
            $data['deploy_type'] ?: null,
            $data['deploy_date'] ?: null,
            $data['system_service_port'] !== '' ? $data['system_service_port'] : null,
            $id,
        ]);
    }

    public static function pairTaken(int $systemId, int $serverId, ?int $ignoreId = null): bool
    {
        $sql = 'SELECT 1 FROM `system_deployment` WHERE `system_id` = ? AND `server_id` = ?';
        $parameters = [$systemId, $serverId];

        if ($ignoreId !== null) {
            $sql .= ' AND `deployment_id` <> ?';
            $parameters[] = $ignoreId;
        }

        $statement = Database::connection()->prepare($sql . ' LIMIT 1');
        $statement->execute($parameters);

        return $statement->fetchColumn() !== false;
    }
}
