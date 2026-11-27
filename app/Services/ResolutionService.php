<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Support\BusinessException;
use App\Support\ValidationException;
use Throwable;

final class ResolutionService
{
    public const MAX_NOTES = 2000;

    /**
     * @param  list<array{name: string, type: string, tmp_name: string, error: int, size: int}>  $files
     *
     * @throws ValidationException
     * @throws BusinessException
     */
    public static function resolve(int $technicianId, string $ticketId, string $notes, array $files): void
    {
        $notes = trim($notes);
        $errors = [];

        if ($notes === '') {
            $errors[] = 'Describe the solution before resolving the ticket.';
        } elseif (mb_strlen($notes) > self::MAX_NOTES) {
            $errors[] = sprintf('The solution must not exceed %d characters.', self::MAX_NOTES);
        }

        $validFiles = AttachmentService::validate($files, $errors);

        if ($errors !== []) {
            throw new ValidationException($errors);
        }

        $pdo = Database::connection();
        $now = date('Y-m-d H:i:s');
        $moved = [];

        $pdo->beginTransaction();

        try {
            $statement = $pdo->prepare(
                "UPDATE `ticket`
                    SET `ticket_status` = 'RESOLVED',
                        `resolved_notes` = ?,
                        `ticket_resolve_date` = ?
                  WHERE `ticket_id` = ?
                    AND `assigned_tech_id` = ?
                    AND `ticket_status` = 'IN_PROGRESS'"
            );

            $statement->execute([$notes, $now, $ticketId, $technicianId]);

            if ($statement->rowCount() !== 1) {
                throw new BusinessException(
                    'This ticket is no longer in progress or is not assigned to you.'
                );
            }

            $moved = AttachmentService::store(
                $ticketId,
                $technicianId,
                $validFiles,
                AttachmentService::STAGE_RESOLUTION,
                $now
            );

            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            foreach ($moved as $path) {
                @unlink($path);
            }

            throw $e;
        }

        ActionLogger::record(
            $technicianId,
            'TECHNICIAN',
            'TICKET_RESOLVE',
            'TICKET',
            'Resolved ticket ' . $ticketId . '.'
        );

        $ticket = \App\Models\Ticket::findWithDetails($ticketId);

        if ($ticket !== null) {
            NotificationService::ticketResolved($ticket);
        }
    }
}
