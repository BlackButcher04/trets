<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Request;
use App\Core\Session;
use App\Core\View;
use App\Models\User;
use App\Services\ActionLogger;
use App\Support\PasswordPolicy;

final class ProfileController
{
    public function edit(Request $request): void
    {
        $account = User::findById((int) Auth::id());

        if ($account === null) {
            abort(404);
        }

        echo View::render('profile/edit', [
            'title' => 'My profile',
            'account' => $account,
        ]);
    }

    public function update(Request $request): void
    {
        $this->guardCsrf($request);

        $account = User::findById((int) Auth::id());

        if ($account === null) {
            abort(404);
        }

        $email = $request->string('email');
        $phone = $request->string('phone');
        $errors = [];

        if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors[] = 'Enter a valid email address.';
        }

        if (mb_strlen($email) > 150) {
            $errors[] = 'The email address must not exceed 150 characters.';
        }

        if ($email !== $account['email'] && User::emailTaken($email, (int) Auth::id())) {
            $errors[] = 'That email address is already in use by another account.';
        }

        if ($phone !== '' && preg_match('/^[0-9]{9,12}$/', $phone) !== 1) {
            $errors[] = 'The contact number must contain 9 to 12 digits.';
        }

        if ($errors !== []) {
            Session::put('_old', ['email' => $email, 'phone' => $phone]);
            Session::flash('error', implode(' ', $errors));
            redirect(url('profile'));
        }

        User::updateProfile((int) Auth::id(), $email, $phone);

        ActionLogger::record(
            (int) Auth::id(),
            (string) $account['role'],
            'PROFILE_UPDATE',
            'AUTH',
            'Updated own contact details.'
        );

        Session::flash('status', 'Profile updated.');
        redirect(url('profile'));
    }

    public function password(Request $request): void
    {
        $this->guardCsrf($request);

        $account = User::findById((int) Auth::id());

        if ($account === null) {
            abort(404);
        }

        $current = (string) $request->input('current_password', '');
        $new = (string) $request->input('password', '');
        $confirmation = (string) $request->input('password_confirmation', '');

        $errors = [];

        if (! password_verify($current, (string) $account['password_hash'])) {
            $errors[] = 'The current password is incorrect.';
        }

        $errors = [...$errors, ...PasswordPolicy::errors($new)];

        if ($new !== $confirmation) {
            $errors[] = 'The new password confirmation does not match.';
        }

        if (password_verify($new, (string) $account['password_hash'])) {
            $errors[] = 'Choose a password different from the current one.';
        }

        if ($errors !== []) {
            Session::flash('error', implode(' ', $errors));
            redirect(url('profile'));
        }

        User::updatePassword((int) Auth::id(), password_hash($new, PASSWORD_BCRYPT), false);
        Auth::clearMustChangePassword();

        ActionLogger::record(
            (int) Auth::id(),
            (string) $account['role'],
            'PASSWORD_CHANGED',
            'AUTH',
            'Changed own password from the profile screen.'
        );

        Session::flash('status', 'Password updated.');
        redirect(url('profile'));
    }

    private function guardCsrf(Request $request): void
    {
        if (! Csrf::check($request->input(Csrf::FIELD))) {
            abort(419, 'Your session expired. Please try again.');
        }
    }
}
