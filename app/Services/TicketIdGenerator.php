<?php

declare(strict_types=1);

namespace App\Services;

use PDO;
use RuntimeException;

/**
 * TRT-YYYYMMDD-XXXX.
 *
 * A MariaDB named lock serialises allocation per day; the caller keeps the lock
 * until the ticket row is committed, so two requests cannot take the same number.
 */
final class TicketIdGenerator
{
    public static function acquire(PDO $pdo): string
    {
        $lock = 'trets.ticket.' . date('Ymd');
        $statement = $pdo->prepare('SELECT GET_LOCK(?, 5)');
        $statement->execute([$lock]);

        if ((int) $statement->fetchColumn() !== 1) {
            throw new RuntimeException('Could not allocate a ticket ID. Please try again.');
        }

        return $lock;
    }

    public static function next(PDO $pdo): string
    {
        $prefix = 'TRT-' . date('Ymd') . '-';

        $statement = $pdo->prepare(
            'SELECT `ticket_id`
               FROM `ticket`
              WHERE `ticket_id` LIKE ?
              ORDER BY `ticket_id` DESC
              LIMIT 1
              FOR UPDATE'
        );
        $statement->execute([$prefix . '%']);
        $last = $statement->fetchColumn();

        $number = $last === false ? 1 : ((int) substr((string) $last, -4)) + 1;

        if ($number > 9999) {
            throw new RuntimeException('The daily ticket limit has been reached.');
        }

        return $prefix . str_pad((string) $number, 4, '0', STR_PAD_LEFT);
    }

    public static function release(PDO $pdo, string $lock): void
    {
        $statement = $pdo->prepare('SELECT RELEASE_LOCK(?)');
        $statement->execute([$lock]);
    }
}
