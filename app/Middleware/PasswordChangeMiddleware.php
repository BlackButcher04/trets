<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\Middleware;
use App\Core\Request;

/**
 * A temporary password must be replaced before any other screen is reachable.
 */
final class PasswordChangeMiddleware implements Middleware
{
    public function handle(Request $request): void
    {
        if (Auth::mustChangePassword() && $request->path() !== '/password/set') {
            redirect(url('password/set'));
        }
    }
}
