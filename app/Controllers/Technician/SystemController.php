<?php

declare(strict_types=1);

namespace App\Controllers\Technician;

use App\Core\Request;
use App\Core\View;
use App\Models\System;

/**
 * Read-only system catalogue for technicians (TRETS_08).
 *
 * Technicians may inspect the systems they raise and resolve tickets against;
 * creating and editing stays on the admin routes.
 */
final class SystemController
{
    public function index(Request $request): void
    {
        echo View::render('technician/systems/index', [
            'title' => 'System info',
            'systems' => System::all(),
        ]);
    }
}
