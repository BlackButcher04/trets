<?php

declare(strict_types=1);

namespace App\Controllers\Auth;

use App\Core\Csrf;
use App\Core\Request;
use App\Core\Session;
use App\Core\View;
use App\Services\PasswordResetService;
use App\Support\Validator;

final class ForgotPasswordController
{
    public function show(Request $request): void
    {
        echo View::render('auth/forgot-password', ['title' => 'Forgot password'], 'auth');
    }

    public function send(Request $request): void
    {
        if (! Csrf::check($request->input(Csrf::FIELD))) {
            abort(419, 'Your session expired. Please try again.');
        }

        $email = $request->string('email');

        $validator = Validator::make(['email' => $email])
            ->required('email', 'Email address')
            ->email('email', 'Email address')
            ->max('email', 150, 'Email address');

        if ($validator->fails()) {
            Session::put('_old', ['email' => $email]);
            Session::flash('error', $validator->all()[0] ?? 'Please enter a valid email address.');
            redirect(url('forgot-password'));
        }

        PasswordResetService::request($email);

        Session::flash(
            'status',
            'If that email address is registered, a temporary password has been sent to it.'
        );

        redirect(url('forgot-password'));
    }
}
