<?php

declare(strict_types=1);

namespace App\Controllers\Technician;

use App\Core\Request;
use App\Core\View;
use App\Models\ProductionServer;

/**
 * Read-only server inventory for technicians (TRETS_09).
 *
 * Technicians may inspect where the supported systems run; creating and
 * editing stays on the admin routes.
 */
final class ServerController
{
    public function index(Request $request): void
    {
        echo View::render('technician/servers/index', [
            'title' => 'Server info',
            'servers' => ProductionServer::all(),
        ]);
    }
}
