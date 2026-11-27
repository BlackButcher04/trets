<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Request;
use App\Core\View;
use App\Models\AdminStats;

final class DashboardController
{
    public function index(Request $request): void
    {
        echo View::render('admin/dashboard', [
            'title' => 'Administration',
            'counts' => AdminStats::counts(),
        ]);
    }
}
