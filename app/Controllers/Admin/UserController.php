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

final class UserController
{
    private const ROLES = ['USER', 'ADMIN'];
    private const STATUSES = ['ACTIVE', 'INACTIVE', 'LOCKED'];

    public function index(Request $request): void
    {
        echo View::render('admin/users/index', [
            'title' => 'Users',
            'users' => User::accountsForAdmin(),
        ]);
    }

    public function create(Request $request): void
    {
        echo View::render('admin/users/form', [
            'title' => 'Add user',
            'account' => ['role' => 'USER', 'account_status' => 'ACTIVE', 'admin_level' => 'ADMIN'],
            'action' => url('admin/users'),
            'isEdit' => false,
        ]);
    }

    public function store(Request $request): void
    {
        $this->guardCsrf($request);

        $data = $this->payload($request);
        $errors = $this->validate($data, null);

        if ($errors !== []) {
            $this->back($request, $errors, 'admin/users/create');
        }

        $temporary = PasswordPolicy::temporary();

        $id = User::createAccount([
            ...$data,
            'password_hash' => password_hash($temporary, PASSWORD_BCRYPT),
            'must_change_password' => true,
        ]);

        ActionLogger::record(
            (int) Auth::id(),
            'ADMIN',
            'USER_CREATE',
            'USER',
            'Created account ' . $data['username'] . ' (' . $data['role'] . ').'
        );

        Mailer::send(
            $data['email'],
            'Your TRETS account',
            $this->credentialsBody($data, $temporary)
        );

        Session::flash('status', 'Account created and credentials sent to ' . $data['email'] . '.');
        redirect(url('admin/users'));
    }

    public function edit(Request $request, string $id): void
    {
        $account = User::findAccount((int) $id);

        if ($account === null || ! in_array($account['role'], self::ROLES, true)) {
            abort(404);
        }

        echo View::render('admin/users/form', [
            'title' => 'Edit ' . $account['name'],
            'account' => $account,
            'action' => url('admin/users/' . $account['user_id']),
            'isEdit' => true,
        ]);
    }

    public function update(Request $request, string $id): void
    {
        $this->guardCsrf($request);

        $account = User::findAccount((int) $id);

        if ($account === null || ! in_array($account['role'], self::ROLES, true)) {
            abort(404);
        }

        $data = $this->payload($request);
        $data['role'] = $account['role'];

        $errors = $this->validate($data, (int) $id);

        if ($errors !== []) {
            $this->back($request, $errors, 'admin/users/' . $id . '/edit');
        }

        User::updateAccount((int) $id, $data);

        ActionLogger::record(
            (int) Auth::id(),
            'ADMIN',
            'USER_UPDATE',
            'USER',
            'Updated account ' . $data['username'] . '.'
        );

        Session::flash('status', 'Account updated.');
        redirect(url('admin/users'));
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
            'role' => $request->string('role', 'USER'),
            'account_status' => $request->string('account_status', 'ACTIVE'),
            'company_or_dept' => $request->string('company_or_dept'),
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
            ->max('email', 150, 'Email address');

        $errors = $validator->all();

        if (! in_array($data['role'], self::ROLES, true)) {
            $errors[] = 'Choose a valid role.';
        }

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

        if ($data['role'] === 'USER' && mb_strlen($data['company_or_dept']) > 100) {
            $errors[] = 'The company or department must not exceed 100 characters.';
        }

        return $errors;
    }

    /**
     * @param  array<string, string>  $data
     */
    private function credentialsBody(array $data, string $temporary): string
    {
        return 'Hello ' . $data['name'] . ",\n\n"
            . "An account has been created for you on TRETS.\n\n"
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
