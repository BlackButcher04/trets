<?php

declare(strict_types=1);

namespace App\Controllers\Technician;

use App\Core\Request;
use App\Models\Ticket;
use App\Models\TicketAttachment;
use App\Services\TicketAccess;
use App\Services\TicketExportService;

final class TicketExportController
{
    public function download(Request $request, string $ticketId): void
    {
        $ticket = Ticket::findWithDetails($ticketId);

        if ($ticket === null || ! TicketAccess::canView($ticket)) {
            abort(404);
        }

        TicketExportService::send(
            $ticket,
            TicketAttachment::forTicket($ticketId),
            $request->string('format', 'xls')
        );
    }
}
