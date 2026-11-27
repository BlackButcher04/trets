<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\IssueType;
use App\Models\SystemRegister;
use App\Models\Ticket;
use App\Support\ValidationException;
use Throwable;

final class TicketService
{
    private const MAX_TITLE = 150;
    private const MAX_DESCRIPTION = 10000;

    /**
     * @param  array<string, mixed>  $input
     * @param  list<array{name: string, type: string, tmp_name: string, error: int, size: int}>  $files
     * @return string the new ticket ID
     *
     * @throws ValidationException
     */
    public static function create(int $userId, array $input, array $files): string
    {
        $systemId = (int) ($input['system_id'] ?? 0);
        $issueId = (int) ($input['issue_id'] ?? 0);
        $title = trim((string) ($input['ticket_title'] ?? ''));
        $description = trim((string) ($input['description'] ?? ''));

        $errors = [];

        if ($systemId <= 0) {
            $errors[] = 'Choose the affected system.';
        }

        if ($issueId <= 0) {
            $errors[] = 'Choose the issue type.';
        }

        if ($title === '') {
            $errors[] = 'Enter a ticket title.';
        } elseif (mb_strlen($title) > self::MAX_TITLE) {
            $errors[] = sprintf('The title must not exceed %d characters.', self::MAX_TITLE);
        }

        if ($description === '') {
            $errors[] = 'Describe the problem you are facing.';
        } elseif (mb_strlen($description) > self::MAX_DESCRIPTION) {
            $errors[] = sprintf('The description must not exceed %d characters.', self::MAX_DESCRIPTION);
        }

        $registration = null;

        if ($systemId > 0) {
            $registration = SystemRegister::findActive($userId, $systemId);

            if ($registration === null) {
                $errors[] = 'The selected system is not registered to your account.';
            } elseif ($issueId > 0 && ! IssueType::isActiveForSystem($issueId, $systemId)) {
                $errors[] = 'The selected issue type is not available for that system.';
            }
        }

        $validFiles = AttachmentService::validate($files, $errors);

        if ($errors !== []) {
            throw new ValidationException($errors);
        }

        $pdo = Database::connection();
        $lock = TicketIdGenerator::acquire($pdo);
        $moved = [];
        $ticketId = '';

        try {
            $pdo->beginTransaction();

            $ticketId = TicketIdGenerator::next($pdo);
            $now = date('Y-m-d H:i:s');

            Ticket::create([
                'ticket_id' => $ticketId,
                'register_id' => (int) $registration['register_id'],
                'created_by_user_id' => $userId,
                'system_id' => $systemId,
                'issue_id' => $issueId,
                'ticket_title' => $title,
                'description' => $description,
                'ticket_status' => 'OPEN',
                'ticket_create_date' => $now,
            ]);

            $moved = AttachmentService::store(
                $ticketId,
                $userId,
                $validFiles,
                AttachmentService::STAGE_CREATION,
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

            if ($moved !== []) {
                @rmdir(dirname($moved[0]));
            }

            throw $e;
        } finally {
            TicketIdGenerator::release($pdo, $lock);
        }

        ActionLogger::record(
            $userId,
            'USER',
            'TICKET_CREATE',
            'TICKET',
            'Created ticket ' . $ticketId . '.'
        );

        $ticket = Ticket::findWithDetails($ticketId);

        if ($ticket !== null) {
            NotificationService::ticketCreated($ticket);
        }

        return $ticketId;
    }
}
