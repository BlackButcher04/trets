<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\Middleware;
use App\Core\Request;

/**
 * Keeps signed-in users away from the login and forgot-password screens.
 */
final class GuestMiddleware implements Middleware
{
    public function handle(Request $request): void
    {
        if (! Auth::check()) {
            return;
        }

        if (Auth::mustChangePassword()) {
            redirect(url('password/set'));
        }

        redirect(url(Auth::home()));
    }
}
