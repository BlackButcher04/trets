<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;

final class HomeController
{
    public function index(Request $request): void
    {
        if (Auth::check()) {
            redirect(url(Auth::mustChangePassword() ? 'password/set' : Auth::home()));
        }

        redirect(url('login'));
    }
}
