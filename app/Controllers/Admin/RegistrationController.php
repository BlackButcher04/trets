<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Request;
use App\Core\Session;
use App\Core\View;
use App\Models\System;
use App\Models\SystemRegister;
use App\Models\User;
use App\Services\ActionLogger;

final class RegistrationController
{
    private const STATUSES = ['ACTIVE', 'PENDING', 'REVOKED'];

    public function index(Request $request): void
    {
        echo View::render('admin/registrations/index', [
            'title' => 'Registrations',
            'registrations' => SystemRegister::allWithNames(),
        ]);
    }

    public function create(Request $request): void
    {
        echo View::render('admin/registrations/form', [
            'title' => 'Add registration',
            'registration' => ['register_status' => 'ACTIVE'],
            'customers' => SystemRegister::customers(),
            'systems' => System::all(),
            'action' => url('admin/registrations'),
            'isEdit' => false,
        ]);
    }

    public function store(Request $request): void
    {
        $this->guardCsrf($request);

        $data = $this->payload($request);
        $errors = $this->validate($data, null);

        if ($errors !== []) {
            $this->back($request, $errors, 'admin/registrations/create');
        }

        $id = SystemRegister::create($data);

        ActionLogger::record(
            (int) Auth::id(),
            'ADMIN',
            'REGISTRATION_CREATE',
            'SYSTEM',
            'Created registration #' . $id . '.'
        );

        Session::flash('status', 'Registration created.');
        redirect(url('admin/registrations'));
    }

    public function edit(Request $request, string $id): void
    {
        $registration = SystemRegister::find((int) $id);

        if ($registration === null) {
            abort(404);
        }

        echo View::render('admin/registrations/form', [
            'title' => 'Edit registration',
            'registration' => $registration,
            'customers' => SystemRegister::customers(),
            'systems' => System::all(),
            'action' => url('admin/registrations/' . $id),
            'isEdit' => true,
        ]);
    }

    public function update(Request $request, string $id): void
    {
        $this->guardCsrf($request);

        $registration = SystemRegister::find((int) $id);

        if ($registration === null) {
            abort(404);
        }

        $data = $this->payload($request);
        $errors = $this->validate($data, (int) $id);

        if ($errors !== []) {
            $this->back($request, $errors, 'admin/registrations/' . $id . '/edit');
        }

        SystemRegister::update((int) $id, $data);

        ActionLogger::record(
            (int) Auth::id(),
            'ADMIN',
            'REGISTRATION_UPDATE',
            'SYSTEM',
            'Updated registration #' . $id . '.'
        );

        Session::flash('status', 'Registration updated.');
        redirect(url('admin/registrations'));
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(Request $request): array
    {
        return [
            'user_id' => (int) $request->input('user_id', 0),
            'system_id' => (int) $request->input('system_id', 0),
            'register_status' => $request->string('register_status', 'ACTIVE'),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return list<string>
     */
    private function validate(array $data, ?int $ignoreId): array
    {
        $errors = [];
        $user = User::findById((int) $data['user_id']);

        if ($user === null || $user['role'] !== 'USER') {
            $errors[] = 'Choose a valid user account.';
        }

        if (System::find((int) $data['system_id']) === null) {
            $errors[] = 'Choose a valid system.';
        }

        if (! in_array($data['register_status'], self::STATUSES, true)) {
            $errors[] = 'Choose a valid registration status.';
        }

        if ($errors === [] && SystemRegister::pairTaken((int) $data['user_id'], (int) $data['system_id'], $ignoreId)) {
            $errors[] = 'That user is already registered for that system.';
        }

        return $errors;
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
