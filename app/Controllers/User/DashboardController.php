<?php

declare(strict_types=1);

namespace App\Controllers\User;

use App\Core\Auth;
use App\Core\Request;
use App\Core\View;
use App\Models\Ticket;

final class DashboardController
{
    public function index(Request $request): void
    {
        $userId = (int) Auth::id();

        echo View::render('user/dashboard', [
            'title' => 'Dashboard',
            'counts' => Ticket::countsForUser($userId),
            'recent' => Ticket::recentForUser($userId, 5),
        ]);
    }
}
