<?php

declare(strict_types=1);

namespace App\Controllers\Auth;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Request;
use App\Core\Session;
use App\Core\View;
use App\Services\PasswordResetService;
use App\Support\Validator;

final class SetPasswordController
{
    public function show(Request $request): void
    {
        if (! Auth::mustChangePassword()) {
            redirect(url(Auth::home()));
        }

        echo View::render('auth/set-password', ['title' => 'Set a new password'], 'auth');
    }

    public function update(Request $request): void
    {
        if (! Csrf::check($request->input(Csrf::FIELD))) {
            abort(419, 'Your session expired. Please try again.');
        }

        if (! Auth::mustChangePassword()) {
            redirect(url(Auth::home()));
        }

        $password = (string) $request->input('password', '');
        $confirmation = (string) $request->input('password_confirmation', '');

        $validator = Validator::make([
            'password' => $password,
            'password_confirmation' => $confirmation,
        ])
            ->required('password', 'New password')
            ->confirmed('password', 'New password');

        if ($validator->fails()) {
            Session::flash('error', $validator->all()[0] ?? 'Please complete the form.');
            redirect(url('password/set'));
        }

        $errors = PasswordResetService::change((int) Auth::id(), $password);

        if ($errors !== []) {
            Session::flash('error', $errors[0]);
            redirect(url('password/set'));
        }

        Session::flash('status', 'Your password has been updated.');
        redirect(url(Auth::home()));
    }
}
