<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\Middleware;
use App\Core\Request;
use App\Core\Session;

final class AuthMiddleware implements Middleware
{
    public function handle(Request $request): void
    {
        if (Auth::check()) {
            return;
        }

        Auth::intended($request->path());
        Session::flash('error', 'Please sign in to continue.');
        redirect(url('login'));
    }
}
