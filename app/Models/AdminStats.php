<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class AdminStats
{
    /**
     * @return array{users: int, technicians: int, systems: int, servers: int, open_tickets: int, resolved_tickets: int}
     */
    public static function counts(): array
    {
        $pdo = Database::connection();

        $scalar = static function (string $sql) use ($pdo): int {
            return (int) $pdo->query($sql)->fetchColumn();
        };

        return [
            'users' => $scalar("SELECT COUNT(*) FROM `user` WHERE `role` = 'USER'"),
            'technicians' => $scalar("SELECT COUNT(*) FROM `user` WHERE `role` = 'TECHNICIAN'"),
            'systems' => $scalar('SELECT COUNT(*) FROM `system`'),
            'servers' => $scalar('SELECT COUNT(*) FROM `production_server`'),
            'open_tickets' => $scalar("SELECT COUNT(*) FROM `ticket` WHERE `ticket_status` IN ('OPEN','IN_PROGRESS')"),
            'resolved_tickets' => $scalar("SELECT COUNT(*) FROM `ticket` WHERE `ticket_status` = 'RESOLVED'"),
        ];
    }
}
