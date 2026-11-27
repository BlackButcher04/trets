<?php

declare(strict_types=1);

namespace App\Controllers\Auth;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Request;
use App\Core\Session;
use App\Core\View;
use App\Services\ActionLogger;
use App\Services\AuthService;
use App\Support\Validator;

final class LoginController
{
    public function show(Request $request): void
    {
        echo View::render('auth/login', ['title' => 'Sign in'], 'auth');
    }

    public function store(Request $request): void
    {
        if (! Csrf::check($request->input(Csrf::FIELD))) {
            abort(419, 'Your session expired. Please try again.');
        }

        $username = $request->string('username');
        $password = (string) $request->input('password', '');

        $validator = Validator::make(['username' => $username, 'password' => $password])
            ->required('username', 'Username')
            ->max('username', 50, 'Username')
            ->required('password', 'Password');

        if ($validator->fails()) {
            Session::put('_old', ['username' => $username]);
            Session::flash('error', $validator->all()[0] ?? 'Please complete the form.');
            redirect(url('login'));
        }

        $result = AuthService::attempt($username, $password);

        if ($result['ok'] !== true) {
            Session::put('_old', ['username' => $username]);
            Session::flash('error', $result['error'] ?? 'Unable to sign in.');
            redirect(url('login'));
        }

        /** @var array<string, mixed> $user */
        $user = $result['user'];
        Auth::login($user);

        if ((bool) $user['must_change_password']) {
            redirect(url('password/set'));
        }

        redirect(url(Auth::pullIntended() ?? Auth::home()));
    }

    public function destroy(Request $request): void
    {
        if (! Csrf::check($request->input(Csrf::FIELD))) {
            abort(419, 'Your session expired. Please try again.');
        }

        $user = Auth::user();

        if ($user !== null) {
            ActionLogger::record(
                (int) $user['user_id'],
                (string) $user['role'],
                'LOGOUT',
                'AUTH',
                'User ' . $user['username'] . ' signed out.'
            );
        }

        Auth::logout();
        Session::flash('status', 'You have been signed out.');
        redirect(url('login'));
    }
}
