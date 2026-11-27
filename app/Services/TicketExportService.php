<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\PdfDocument;
use App\Support\Spreadsheet;

/**
 * TRETS_05 A-1: download one ticket record as Excel or PDF.
 */
final class TicketExportService
{
    /**
     * @param  array<string, mixed>  $ticket
     * @param  list<array<string, mixed>>  $attachments
     */
    public static function send(array $ticket, array $attachments, string $format): never
    {
        $rows = self::rows($ticket, $attachments);

        if ($format === 'pdf') {
            $pdf = new PdfDocument(595.0, 842.0);
            $pdf->writeAt(36, $pdf->getY(), 14, 'TRETS - Ticket ' . $ticket['ticket_id']);
            $pdf->setY($pdf->getY() - 24);

            foreach ($rows as [$label, $value]) {
                if ($label === 'Description' || $label === 'Resolution') {
                    $pdf->writeAt(36, $pdf->getY(), 10, $label);
                    $pdf->space(14);
                    $pdf->paragraph((string) $value, 9);
                    $pdf->space(8);
                    continue;
                }

                $pdf->row([$label, (string) $value], [120.0, 400.0], 9);
            }

            header('Content-Type: application/pdf');
            header('Content-Disposition: attachment; filename="' . $ticket['ticket_id'] . '.pdf"');

            echo $pdf->output();

            exit;
        }

        Spreadsheet::download(
            $ticket['ticket_id'] . '.xls',
            ['Field', 'Value'],
            $rows
        );
    }

    /**
     * @param  array<string, mixed>  $ticket
     * @param  list<array<string, mixed>>  $attachments
     * @return list<array{0: string, 1: string}>
     */
    private static function rows(array $ticket, array $attachments): array
    {
        $files = [];

        foreach ($attachments as $attachment) {
            $files[] = $attachment['file_name']
                . ' (' . $attachment['file_type'] . ', ' . format_bytes((int) $attachment['file_size_bytes']) . ')';
        }

        return [
            ['Ticket', (string) $ticket['ticket_id']],
            ['Status', (string) $ticket['ticket_status']],
            ['Title', (string) $ticket['ticket_title']],
            ['System', (string) $ticket['system_name']],
            ['Issue type', (string) $ticket['issue_name']],
            ['Priority', $ticket['priority_name'] . ' (' . $ticket['sla_hours'] . ' h SLA)'],
            ['Created by', (string) $ticket['created_by_name']],
            ['Created at', format_datetime($ticket['ticket_create_date'], 'Y-m-d H:i:s')],
            ['Assigned technician', (string) ($ticket['assigned_tech_name'] ?? 'Unassigned')],
            ['Resolved at', format_datetime($ticket['ticket_resolve_date'] ?? null, 'Y-m-d H:i:s')],
            ['Closed at', format_datetime($ticket['ticket_close_date'] ?? null, 'Y-m-d H:i:s')],
            ['Attachments', $files === [] ? 'None' : implode('; ', $files)],
            ['Description', (string) $ticket['description']],
            ['Resolution', (string) ($ticket['resolved_notes'] ?? '-')],
        ];
    }
}
