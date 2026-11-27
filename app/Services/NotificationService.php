<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\Configuration;
use App\Support\Mailer;
use PDO;
use Throwable;

/**
 * TRETS_12 / TRETS_13 dispatch. Failures are recorded and never bubble up:
 * a notification problem must not roll back the ticket or resolution.
 */
final class NotificationService
{
    public static function ticketCreated(array $ticket): void
    {
        try {
            $telegram = Configuration::get('notification.telegram.enabled') === '1';
            $mail = Configuration::get('notification.mail.enabled') === '1';

            if (! $telegram && ! $mail) {
                return;
            }

            $technicians = self::notifiableTechnicians();

            if ($technicians === []) {
                return;
            }

            $body = self::ticketSummary($ticket);

            foreach ($technicians as $technician) {
                if ($telegram) {
                    self::telegram(
                        (string) ($technician['telegram_chat_id'] ?? ''),
                        $body,
                        (string) $ticket['ticket_id'],
                        (string) $technician['username']
                    );
                }

                if ($mail) {
                    self::mail(
                        (string) $technician['email'],
                        'New ticket ' . $ticket['ticket_id'],
                        $body,
                        (string) $ticket['ticket_id'],
                        (string) $technician['username']
                    );
                }
            }
        } catch (Throwable $e) {
            logger('NOTIFY TICKET FAILED: ' . $e->getMessage());
        }
    }

    public static function ticketResolved(array $ticket): void
    {
        try {
            if (Configuration::get('notification.mail.enabled') !== '1') {
                return;
            }

            $to = (string) ($ticket['created_by_email'] ?? '');

            if ($to === '') {
                return;
            }

            $body = 'Hello ' . $ticket['created_by_name'] . ",\n\n"
                . 'Your ticket ' . $ticket['ticket_id'] . ' (' . $ticket['ticket_title'] . ") has been resolved.\n\n"
                . "Resolution:\n" . ($ticket['resolved_notes'] ?? '') . "\n\n"
                . 'You can view the ticket at ' . url('tickets/' . $ticket['ticket_id']) . ".\n";

            self::mail(
                $to,
                'Ticket resolved: ' . $ticket['ticket_id'],
                $body,
                (string) $ticket['ticket_id'],
                (string) $ticket['created_by_name']
            );
        } catch (Throwable $e) {
            logger('NOTIFY RESOLVE FAILED: ' . $e->getMessage());
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function notifiableTechnicians(): array
    {
        $statement = Database::connection()->query(
            "SELECT u.`user_id`, u.`name`, u.`username`, u.`email`, t.`telegram_chat_id`
               FROM `user` u
               JOIN `technician` t ON t.`user_id` = u.`user_id`
              WHERE u.`role` = 'TECHNICIAN'
                AND u.`account_status` = 'ACTIVE'
                AND t.`allowed_notify` = 1
              ORDER BY u.`name`"
        );

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @param  array<string, mixed>  $ticket
     */
    private static function ticketSummary(array $ticket): string
    {
        return 'New ticket ' . $ticket['ticket_id'] . "\n"
            . $ticket['ticket_title'] . "\n\n"
            . 'System: ' . ($ticket['system_name'] ?? '-') . "\n"
            . 'Issue type: ' . ($ticket['issue_name'] ?? '-') . "\n"
            . 'Priority: ' . ($ticket['priority_name'] ?? '-') . "\n"
            . 'Created: ' . ($ticket['ticket_create_date'] ?? '-') . "\n\n"
            . 'Open the queue: ' . url('technician/queue');
    }

    private static function telegram(string $chatId, string $text, string $ticketId, string $recipient): void
    {
        $token = (string) Configuration::get('notification.telegram.bot_token', '');
        $sent = false;

        if ($chatId !== '' && $token !== '') {
            $context = stream_context_create([
                'http' => [
                    'method' => 'POST',
                    'header' => "Content-Type: application/x-www-form-urlencoded\r\n",
                    'content' => http_build_query(['chat_id' => $chatId, 'text' => $text]),
                    'timeout' => 5,
                ],
            ]);

            $sent = @file_get_contents(
                'https://api.telegram.org/bot' . $token . '/sendMessage',
                false,
                $context
            ) !== false;
        }

        ActionLogger::record(
            null,
            'SYSTEM',
            'NOTIFY_TELEGRAM',
            'NOTIFICATION',
            ($sent ? 'Sent' : 'Failed') . ' Telegram alert for ' . $ticketId . ' to ' . $recipient . '.'
        );
    }

    private static function mail(string $to, string $subject, string $body, string $ticketId, string $recipient): void
    {
        $sent = $to !== '' && Mailer::send($to, $subject, $body);

        ActionLogger::record(
            null,
            'SYSTEM',
            'NOTIFY_MAIL',
            'NOTIFICATION',
            ($sent ? 'Sent' : 'Failed') . ' email for ' . $ticketId . ' to ' . $recipient . '.'
        );
    }
}
