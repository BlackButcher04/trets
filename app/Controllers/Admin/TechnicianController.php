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

final class TechnicianController
{
    private const STATUSES = ['ACTIVE', 'INACTIVE', 'LOCKED'];
    private const AVAILABILITY = ['AVAILABLE', 'BUSY', 'ON_LEAVE'];

    public function index(Request $request): void
    {
        echo View::render('admin/technicians/index', [
            'title' => 'Technicians',
            'technicians' => User::techniciansForAdmin(),
        ]);
    }

    public function create(Request $request): void
    {
        echo View::render('admin/technicians/form', [
            'title' => 'Add technician',
            'account' => ['account_status' => 'ACTIVE', 'availability_status' => 'AVAILABLE'],
            'action' => url('admin/technicians'),
            'isEdit' => false,
        ]);
    }

    public function store(Request $request): void
    {
        $this->guardCsrf($request);

        $data = $this->payload($request);
        $errors = $this->validate($data, null);

        if ($errors !== []) {
            $this->back($request, $errors, 'admin/technicians/create');
        }

        $temporary = PasswordPolicy::temporary();

        User::createAccount([
            ...$data,
            'role' => 'TECHNICIAN',
            'password_hash' => password_hash($temporary, PASSWORD_BCRYPT),
            'must_change_password' => true,
            'managed_by_admin_id' => (int) Auth::id(),
        ]);

        ActionLogger::record(
            (int) Auth::id(),
            'ADMIN',
            'TECHNICIAN_CREATE',
            'TECHNICIAN',
            'Created technician ' . $data['username'] . '.'
        );

        Mailer::send(
            $data['email'],
            'Your TRETS technician account',
            $this->credentialsBody($data, $temporary)
        );

        Session::flash('status', 'Technician created and credentials sent to ' . $data['email'] . '.');
        redirect(url('admin/technicians'));
    }

    public function edit(Request $request, string $id): void
    {
        $account = User::findAccount((int) $id);

        if ($account === null || $account['role'] !== 'TECHNICIAN') {
            abort(404);
        }

        echo View::render('admin/technicians/form', [
            'title' => 'Edit ' . $account['name'],
            'account' => $account,
            'action' => url('admin/technicians/' . $account['user_id']),
            'isEdit' => true,
        ]);
    }

    public function update(Request $request, string $id): void
    {
        $this->guardCsrf($request);

        $account = User::findAccount((int) $id);

        if ($account === null || $account['role'] !== 'TECHNICIAN') {
            abort(404);
        }

        $data = $this->payload($request);
        $errors = $this->validate($data, (int) $id);

        if ($errors !== []) {
            $this->back($request, $errors, 'admin/technicians/' . $id . '/edit');
        }

        User::updateAccount((int) $id, [...$data, 'role' => 'TECHNICIAN']);

        ActionLogger::record(
            (int) Auth::id(),
            'ADMIN',
            'TECHNICIAN_UPDATE',
            'TECHNICIAN',
            'Updated technician ' . $data['username'] . '.'
        );

        Session::flash('status', 'Technician updated.');
        redirect(url('admin/technicians'));
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(Request $request): array
    {
        return [
            'name' => $request->string('name'),
            'username' => $request->string('username'),
            'email' => $request->string('email'),
            'phone' => $request->string('phone'),
            'account_status' => $request->string('account_status', 'ACTIVE'),
            'specialization' => $request->string('specialization'),
            'team' => $request->string('team'),
            'telegram_chat_id' => $request->string('telegram_chat_id'),
            'allowed_notify' => $request->input('allowed_notify') !== null,
            'availability_status' => $request->string('availability_status', 'AVAILABLE'),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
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
            ->required('specialization', 'Specialization')
            ->max('specialization', 100, 'Specialization')
            ->required('team', 'Team')
            ->max('team', 100, 'Team');

        $errors = $validator->all();

        if (! in_array($data['account_status'], self::STATUSES, true)) {
            $errors[] = 'Choose a valid account status.';
        }

        if (! in_array($data['availability_status'], self::AVAILABILITY, true)) {
            $errors[] = 'Choose a valid availability status.';
        }

        if (mb_strlen((string) $data['telegram_chat_id']) > 64) {
            $errors[] = 'The Telegram chat ID must not exceed 64 characters.';
        }

        if (User::usernameTaken($data['username'], $ignoreId)) {
            $errors[] = 'That username is already in use.';
        }

        if (User::emailTaken($data['email'], $ignoreId)) {
            $errors[] = 'That email address is already in use.';
        }

        if ($data['phone'] !== '' && preg_match('/^[0-9]{9,12}$/', (string) $data['phone']) !== 1) {
            $errors[] = 'The contact number must contain 9 to 12 digits.';
        }

        return $errors;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function credentialsBody(array $data, string $temporary): string
    {
        return 'Hello ' . $data['name'] . ",\n\n"
            . "A technician account has been created for you on TRETS.\n\n"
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
