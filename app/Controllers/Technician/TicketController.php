<?php

declare(strict_types=1);

namespace App\Controllers\Technician;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Request;
use App\Core\Session;
use App\Core\View;
use App\Models\Ticket;
use App\Models\TicketAttachment;
use App\Services\ActionLogger;
use App\Services\ResolutionService;
use App\Services\TicketAccess;
use App\Support\AttachmentFile;
use App\Support\BusinessException;
use App\Support\UploadedFiles;
use App\Support\ValidationException;

final class TicketController
{
    public function show(Request $request, string $ticketId): void
    {
        $ticket = Ticket::findWithDetails($ticketId);

        if ($ticket === null || ! TicketAccess::canView($ticket)) {
            abort(404);
        }

        $assignedToMe = (int) ($ticket['assigned_tech_id'] ?? 0) === (int) Auth::id();

        echo View::render('technician/tickets/show', [
            'title' => $ticket['ticket_id'],
            'ticket' => $ticket,
            'attachments' => TicketAttachment::forTicket($ticketId),
            'canAccept' => $ticket['ticket_status'] === 'OPEN' && $ticket['assigned_tech_id'] === null,
            'canResolve' => $assignedToMe && $ticket['ticket_status'] === 'IN_PROGRESS',
        ]);
    }

    public function accept(Request $request, string $ticketId): void
    {
        if (! Csrf::check($request->input(Csrf::FIELD))) {
            abort(419, 'Your session expired. Please try again.');
        }

        $ticket = Ticket::findWithDetails($ticketId);

        if ($ticket === null || ! TicketAccess::canView($ticket)) {
            abort(404);
        }

        if (! Ticket::accept($ticketId, (int) Auth::id())) {
            Session::flash('error', 'That ticket has already been accepted by another technician.');
            redirect(url('technician/queue'));
        }

        ActionLogger::record(
            (int) Auth::id(),
            'TECHNICIAN',
            'TICKET_ACCEPT',
            'TICKET',
            'Accepted ticket ' . $ticketId . '.'
        );

        Session::flash('status', 'Ticket ' . $ticketId . ' is now assigned to you.');

        redirect(url('technician/tickets/' . $ticketId));
    }

    public function resolve(Request $request, string $ticketId): void
    {
        if (! Csrf::check($request->input(Csrf::FIELD))) {
            abort(419, 'Your session expired. Please try again.');
        }

        try {
            ResolutionService::resolve(
                (int) Auth::id(),
                $ticketId,
                $request->string('resolved_notes'),
                UploadedFiles::normalize($_FILES['attachments'] ?? [])
            );
        } catch (ValidationException $e) {
            Session::flash('error', implode(' ', $e->errors()));
            redirect(url('technician/tickets/' . $ticketId));
        } catch (BusinessException $e) {
            Session::flash('error', $e->getMessage());
            redirect(url('technician/tickets/' . $ticketId));
        }

        Session::flash('status', 'Ticket ' . $ticketId . ' resolved.');

        redirect(url('technician/queue'));
    }

    public function downloadAttachment(Request $request, string $ticketId, string $attachmentId): void
    {
        $ticket = Ticket::findWithDetails($ticketId);

        if ($ticket === null || ! TicketAccess::canView($ticket)) {
            abort(404);
        }

        $attachment = TicketAttachment::findForTicket((int) $attachmentId, $ticketId);

        if ($attachment === null) {
            abort(404);
        }

        AttachmentFile::send($attachment);
    }
}
