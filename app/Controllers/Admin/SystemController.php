<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Request;
use App\Core\Session;
use App\Core\View;
use App\Models\System;
use App\Services\ActionLogger;
use App\Support\Validator;

final class SystemController
{
    private const STATUSES = ['ACTIVE', 'INACTIVE', 'MAINTENANCE'];

    public function index(Request $request): void
    {
        echo View::render('admin/systems/index', [
            'title' => 'Systems',
            'systems' => System::all(),
        ]);
    }

    public function create(Request $request): void
    {
        echo View::render('admin/systems/form', [
            'title' => 'Add system',
            'system' => ['system_status' => 'ACTIVE'],
            'action' => url('admin/systems'),
            'isEdit' => false,
        ]);
    }

    public function store(Request $request): void
    {
        $this->guardCsrf($request);

        $data = $this->payload($request);
        $errors = $this->validate($data, null);

        if ($errors !== []) {
            $this->back($request, $errors, 'admin/systems/create');
        }

        $id = System::create($data);

        ActionLogger::record(
            (int) Auth::id(),
            'ADMIN',
            'SYSTEM_CREATE',
            'SYSTEM',
            'Created system ' . $data['system_name'] . ' (#' . $id . ').'
        );

        Session::flash('status', 'System created.');
        redirect(url('admin/systems'));
    }

    public function edit(Request $request, string $id): void
    {
        $system = System::find((int) $id);

        if ($system === null) {
            abort(404);
        }

        echo View::render('admin/systems/form', [
            'title' => 'Edit ' . $system['system_name'],
            'system' => $system,
            'action' => url('admin/systems/' . $system['system_id']),
            'isEdit' => true,
        ]);
    }

    public function update(Request $request, string $id): void
    {
        $this->guardCsrf($request);

        $system = System::find((int) $id);

        if ($system === null) {
            abort(404);
        }

        $data = $this->payload($request);
        $errors = $this->validate($data, (int) $id);

        if ($data['system_status'] !== 'ACTIVE' && System::openTicketCount((int) $id) > 0) {
            $errors[] = 'This system still has open tickets; close them before deactivating it.';
        }

        if ($errors !== []) {
            $this->back($request, $errors, 'admin/systems/' . $id . '/edit');
        }

        System::update((int) $id, $data);

        ActionLogger::record(
            (int) Auth::id(),
            'ADMIN',
            'SYSTEM_UPDATE',
            'SYSTEM',
            'Updated system ' . $data['system_name'] . ' (#' . $id . ').'
        );

        Session::flash('status', 'System updated.');
        redirect(url('admin/systems'));
    }

    /**
     * @return array<string, string>
     */
    private function payload(Request $request): array
    {
        return [
            'system_name' => $request->string('system_name'),
            'system_description' => $request->string('system_description'),
            'owner_department' => $request->string('owner_department'),
            'system_github_link' => $request->string('system_github_link'),
            'system_status' => $request->string('system_status', 'ACTIVE'),
        ];
    }

    /**
     * @param  array<string, string>  $data
     * @return list<string>
     */
    private function validate(array $data, ?int $ignoreId): array
    {
        $validator = Validator::make($data)
            ->required('system_name', 'System name')
            ->max('system_name', 100, 'System name')
            ->max('system_description', 500, 'Description')
            ->max('owner_department', 100, 'Owner department')
            ->max('system_github_link', 255, 'GitHub link');

        $errors = $validator->all();

        if (! in_array($data['system_status'], self::STATUSES, true)) {
            $errors[] = 'Choose a valid system status.';
        }

        if (System::nameTaken($data['system_name'], $ignoreId)) {
            $errors[] = 'That system name is already registered.';
        }

        if ($data['system_github_link'] !== ''
            && filter_var($data['system_github_link'], FILTER_VALIDATE_URL) === false
        ) {
            $errors[] = 'The GitHub link must be a valid URL.';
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
