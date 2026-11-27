<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Request;
use App\Core\Session;
use App\Core\View;
use App\Models\User;
use App\Services\ActionLogger;
use App\Support\Mailer;
use App\Support\PasswordPolicy;
use App\Support\Validator;

/**
 * Administrator accounts. Customers and technicians have their own screens;
 * this one owns the ADMIN role only.
 */
final class AdministratorController
{
    private const ROLE = 'ADMIN';
    private const STATUSES = ['ACTIVE', 'INACTIVE', 'LOCKED'];

    public function index(Request $request): void
    {
        echo View::render('admin/admins/index', [
            'title' => 'Admins',
            'admins' => User::adminsForAdmin(),
        ]);
    }

    public function create(Request $request): void
    {
        echo View::render('admin/admins/form', [
            'title' => 'Add admin',
            'account' => ['role' => self::ROLE, 'account_status' => 'ACTIVE', 'admin_level' => 'ADMIN'],
            'action' => url('admin/admins'),
            'isEdit' => false,
        ]);
    }

    public function store(Request $request): void
    {
        $this->guardCsrf($request);

        $data = $this->payload($request);
        $errors = $this->validate($data, null);

        if ($errors !== []) {
            $this->back($request, $errors, 'admin/admins/create');
        }

        $temporary = PasswordPolicy::temporary();

        User::createAccount([
            ...$data,
            'password_hash' => password_hash($temporary, PASSWORD_BCRYPT),
            'must_change_password' => true,
        ]);

        ActionLogger::record(
            (int) Auth::id(),
            'ADMIN',
            'ADMIN_CREATE',
            'ADMIN',
            'Created administrator ' . $data['username'] . '.'
        );

        Mailer::send(
            $data['email'],
            'Your TRETS administrator account',
            $this->credentialsBody($data, $temporary)
        );

        Session::flash('status', 'Administrator created and credentials sent to ' . $data['email'] . '.');
        redirect(url('admin/admins'));
    }

    public function edit(Request $request, string $id): void
    {
        $account = User::findAccount((int) $id);

        if ($account === null || $account['role'] !== self::ROLE) {
            abort(404);
        }

        echo View::render('admin/admins/form', [
            'title' => 'Edit ' . $account['name'],
            'account' => $account,
            'action' => url('admin/admins/' . $account['user_id']),
            'isEdit' => true,
        ]);
    }

    public function update(Request $request, string $id): void
    {
        $this->guardCsrf($request);

        $account = User::findAccount((int) $id);

        if ($account === null || $account['role'] !== self::ROLE) {
            abort(404);
        }

        $data = $this->payload($request);

        $errors = $this->validate($data, (int) $id);

        if ($errors !== []) {
            $this->back($request, $errors, 'admin/admins/' . $id . '/edit');
        }

        User::updateAccount((int) $id, $data);

        ActionLogger::record(
            (int) Auth::id(),
            'ADMIN',
            'ADMIN_UPDATE',
            'ADMIN',
            'Updated administrator ' . $data['username'] . '.'
        );

        Session::flash('status', 'Administrator updated.');
        redirect(url('admin/admins'));
    }

    /**
     * @return array<string, string>
     */
    private function payload(Request $request): array
    {
        return [
            'name' => $request->string('name'),
            'username' => $request->string('username'),
            'email' => $request->string('email'),
            'phone' => $request->string('phone'),
            'role' => self::ROLE,
            'account_status' => $request->string('account_status', 'ACTIVE'),
            'admin_level' => $request->string('admin_level', 'ADMIN'),
        ];
    }

    /**
     * @param  array<string, string>  $data
     * @return list<string>
     */
    private function validate(array $data, ?int $ignoreId): array
    {
        $validator = Validator::make($data)
            ->required('name', 'Name')
            ->max('name', 100, 'Name')
            ->required('username', 'Username')
            ->max('username', 50, 'Username')
            ->required('email', 'Email address')
            ->email('email', 'Email address')
            ->max('email', 150, 'Email address')
            ->required('admin_level', 'Admin level')
            ->max('admin_level', 50, 'Admin level');

        $errors = $validator->all();

        if (! in_array($data['account_status'], self::STATUSES, true)) {
            $errors[] = 'Choose a valid account status.';
        }

        if (User::usernameTaken($data['username'], $ignoreId)) {
            $errors[] = 'That username is already in use.';
        }

        if (User::emailTaken($data['email'], $ignoreId)) {
            $errors[] = 'That email address is already in use.';
        }

        if ($data['phone'] !== '' && preg_match('/^[0-9]{9,12}$/', $data['phone']) !== 1) {
            $errors[] = 'The contact number must contain 9 to 12 digits.';
        }

        return $errors;
    }

    /**
     * @param  array<string, string>  $data
     */
    private function credentialsBody(array $data, string $temporary): string
    {
        return 'Hello ' . $data['name'] . ",\n\n"
            . "An administrator account has been created for you on TRETS.\n\n"
            . 'Username: ' . $data['username'] . "\n"
            . 'Temporary password: ' . $temporary . "\n\n"
            . 'Sign in at ' . url('login') . " and you will be asked to set a new password.\n";
    }

    private function guardCsrf(Request $request): void
    {
        if (! Csrf::check($request->input(Csrf::FIELD))) {
            abort(419, 'Your session expired. Please try again.');
        }
    }

    /**
     * @param  list<string>  $errors
     */
    private function back(Request $request, array $errors, string $to): never
    {
        Session::put('_old', $request->all());
        Session::flash('error', implode(' ', $errors));
        redirect(url($to));
    }
}
