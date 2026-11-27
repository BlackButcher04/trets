<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use Throwable;

/**
 * Writes the append-only audit trail (TRETS_11).
 *
 * A logging failure must never break the action the user requested, so errors
 * are swallowed into the application log.
 */
final class ActionLogger
{
    public static function record(
        ?int $userId,
        string $roleSnapshot,
        string $action,
        string $module,
        string $description
    ): void {
        try {
            $statement = Database::connection()->prepare(
                'INSERT INTO `action_log`
                    (`user_id`, `user_role_snapshot`, `action_type`, `module`, `description`, `created_at`)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );

            $statement->execute([
                $userId,
                $roleSnapshot,
                $action,
                $module,
                $description,
                date('Y-m-d H:i:s'),
            ]);
        } catch (Throwable $e) {
            logger('ACTION LOG FAILED: ' . $e->getMessage());
        }
    }
}
