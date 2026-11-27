<?php

declare(strict_types=1);

namespace App\Support;

use Throwable;

/**
 * Minimal mail transport.
 *
 * driver = "log"  writes the message to storage/logs/mail.log (development);
 * driver = "mail" hands it to PHP's mail() (needs a configured sendmail/SMTP).
 *
 * The notification step (TRETS_13) will add a real SMTP transport.
 */
final class Mailer
{
    public static function send(string $to, string $subject, string $body): bool
    {
        try {
            return match ((string) config('mail.driver', 'log')) {
                'mail' => self::sendWithMailFunction($to, $subject, $body),
                default => self::sendToLog($to, $subject, $body),
            };
        } catch (Throwable $e) {
            logger('MAIL FAILED: ' . $e->getMessage());

            return false;
        }
    }

    private static function sendToLog(string $to, string $subject, string $body): bool
    {
        $entry = sprintf(
            "[%s]\nTo: %s\nFrom: %s\nSubject: %s\n\n%s\n%s\n",
            date('Y-m-d H:i:s'),
            $to,
            self::from(),
            $subject,
            $body,
            str_repeat('-', 72)
        );

        return file_put_contents(
            BASE_PATH . '/storage/logs/mail.log',
            $entry,
            FILE_APPEND | LOCK_EX
        ) !== false;
    }

    private static function sendWithMailFunction(string $to, string $subject, string $body): bool
    {
        $headers = implode("\r\n", [
            'From: ' . self::from(),
            'Content-Type: text/plain; charset=UTF-8',
            'X-Mailer: TRETS',
        ]);

        return mail($to, $subject, $body, $headers);
    }

    private static function from(): string
    {
        return sprintf(
            '%s <%s>',
            (string) config('mail.from_name', 'TRETS'),
            (string) config('mail.from', 'no-reply@trets.local')
        );
    }
}
