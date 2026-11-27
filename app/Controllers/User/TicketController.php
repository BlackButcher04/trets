<?php

declare(strict_types=1);

namespace App\Controllers\User;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Request;
use App\Core\Session;
use App\Core\View;
use App\Enums\TicketStatus;
use App\Models\IssueType;
use App\Models\System;
use App\Models\Ticket;
use App\Models\TicketAttachment;
use App\Services\TicketAccess;
use App\Services\TicketService;
use App\Support\AttachmentFile;
use App\Support\UploadedFiles;
use App\Support\ValidationException;

final class TicketController
{
    private const PER_PAGE = 20;

    public function index(Request $request): void
    {
        $userId = (int) Auth::id();
        $statusFilter = TicketStatus::tryFrom($request->string('status'))?->value;

        $total = Ticket::countForUser($userId, $statusFilter);
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min($pages, max(1, (int) $request->input('page', 1)));

        $tickets = Ticket::paginateForUser(
            $userId,
            $statusFilter,
            self::PER_PAGE,
            ($page - 1) * self::PER_PAGE
        );

        echo View::render('user/tickets/index', [
            'title' => 'My tickets',
            'tickets' => $tickets,
            'statusFilter' => $statusFilter,
            'page' => $page,
            'pages' => $pages,
            'total' => $total,
            'counts' => Ticket::countsForUser($userId),
        ]);
    }

    public function create(Request $request): void
    {
        $userId = (int) Auth::id();

        echo View::render('user/tickets/create', [
            'title' => 'Create ticket',
            'systems' => System::activeForUser($userId),
            'issueTypes' => IssueType::activeForUser($userId),
        ]);
    }

    public function store(Request $request): void
    {
        if (! Csrf::check($request->input(Csrf::FIELD))) {
            abort(419, 'Your session expired. Please try again.');
        }

        $userId = (int) Auth::id();

        try {
            $ticketId = TicketService::create(
                $userId,
                $request->all(),
                UploadedFiles::normalize($_FILES['attachments'] ?? [])
            );
        } catch (ValidationException $e) {
            Session::put('_old', [
                'system_id' => $request->input('system_id'),
                'issue_id' => $request->input('issue_id'),
                'ticket_title' => $request->string('ticket_title'),
                'description' => $request->string('description'),
            ]);
            Session::flash('error', implode(' ', $e->errors()));
            redirect(url('tickets/create'));
        }

        Session::flash('status', 'Ticket ' . $ticketId . ' created.');
        redirect(url('tickets/' . $ticketId));
    }

    public function show(Request $request, string $ticketId): void
    {
        $ticket = Ticket::findWithDetails($ticketId);

        if ($ticket === null || ! TicketAccess::canView($ticket)) {
            abort(404);
        }

        echo View::render('user/tickets/show', [
            'title' => $ticket['ticket_id'],
            'ticket' => $ticket,
            'attachments' => TicketAttachment::forTicket($ticketId),
        ]);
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
