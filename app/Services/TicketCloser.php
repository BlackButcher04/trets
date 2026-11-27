<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use PDO;

/**
 * TRETS_04 step j: resolved tickets become closed after the period configured
 * in TRETS_10 (`ticket.auto_close_days`).
 */
final class TicketCloser
{
    public static function closeExpired(int $days): int
    {
        $days = max(1, $days);
        $cutoff = date('Y-m-d H:i:s', time() - $days * 86400);

        $statement = Database::connection()->prepare(
            "SELECT `ticket_id`
               FROM `ticket`
              WHERE `ticket_status` = 'RESOLVED'
                AND `ticket_resolve_date` IS NOT NULL
                AND `ticket_resolve_date` <= ?"
        );

        $statement->execute([$cutoff]);
        $ticketIds = $statement->fetchAll(PDO::FETCH_COLUMN);

        if ($ticketIds === []) {
            return 0;
        }

        $update = Database::connection()->prepare(
            "UPDATE `ticket`
                SET `ticket_status` = 'CLOSED', `ticket_close_date` = ?
              WHERE `ticket_id` = ? AND `ticket_status` = 'RESOLVED'"
        );

        $now = date('Y-m-d H:i:s');
        $closed = 0;

        foreach ($ticketIds as $ticketId) {
            $update->execute([$now, $ticketId]);

            if ($update->rowCount() === 1) {
                $closed++;

                ActionLogger::record(
                    null,
                    'SYSTEM',
                    'TICKET_CLOSE',
                    'TICKET',
                    'Auto-closed ticket ' . $ticketId . ' after ' . $days . ' day(s).'
                );
            }
        }

        return $closed;
    }
}
