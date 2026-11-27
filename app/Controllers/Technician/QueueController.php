<?php

declare(strict_types=1);

namespace App\Controllers\Technician;

use App\Core\Auth;
use App\Core\Request;
use App\Core\View;
use App\Models\Ticket;

final class QueueController
{
    public function index(Request $request): void
    {
        echo View::render('technician/queue', [
            'title' => 'Ticket queue',
            'available' => Ticket::availableQueue(),
            'mine' => Ticket::assignedQueue((int) Auth::id()),
        ]);
    }
}
