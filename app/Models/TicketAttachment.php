<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

final class TicketAttachment
{
    /**
     * @return list<array<string, mixed>>
     */
    public static function forTicket(string $ticketId): array
    {
        $statement = Database::connection()->prepare(
            'SELECT *
               FROM `ticket_attachment`
              WHERE `ticket_id` = ?
              ORDER BY `uploaded_at`, `attachment_id`'
        );

        $statement->execute([$ticketId]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function findForTicket(int $attachmentId, string $ticketId): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT *
               FROM `ticket_attachment`
              WHERE `attachment_id` = ? AND `ticket_id` = ?
              LIMIT 1'
        );

        $statement->execute([$attachmentId, $ticketId]);
        $row = $statement->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : $row;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function create(array $data): void
    {
        $statement = Database::connection()->prepare(
            "INSERT INTO `ticket_attachment`
                (`ticket_id`, `uploaded_by_user_id`, `file_name`, `file_path`,
                 `file_type`, `file_size_bytes`, `upload_stage`, `uploaded_at`)
             VALUES (?, ?, ?, ?, ?, ?, 'CREATION', ?)"
        );

        $statement->execute([
            $data['ticket_id'],
            $data['uploaded_by_user_id'],
            $data['file_name'],
            $data['file_path'],
            $data['file_type'],
            $data['file_size_bytes'],
            $data['uploaded_at'],
        ]);
    }
}
