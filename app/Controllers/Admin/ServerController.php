<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Request;
use App\Core\Session;
use App\Core\View;
use App\Models\ProductionServer;
use App\Services\ActionLogger;
use App\Support\Validator;

final class ServerController
{
    private const ENVIRONMENTS = ['PRODUCTION', 'STAGING', 'DEVELOPMENT', 'TESTING'];
    private const STATUSES = ['ACTIVE', 'MAINTENANCE', 'INACTIVE', 'DECOMMISSIONED'];

    public function index(Request $request): void
    {
        echo View::render('admin/servers/index', [
            'title' => 'Servers',
            'servers' => ProductionServer::all(),
        ]);
    }

    public function create(Request $request): void
    {
        echo View::render('admin/servers/form', [
            'title' => 'Add server',
            'server' => ['environment' => 'PRODUCTION', 'server_status' => 'ACTIVE'],
            'action' => url('admin/servers'),
            'isEdit' => false,
        ]);
    }

    public function store(Request $request): void
    {
        $this->guardCsrf($request);

        $data = $this->payload($request);
        $errors = $this->validate($data, null);

        if ($errors !== []) {
            $this->back($request, $errors, 'admin/servers/create');
        }

        $id = ProductionServer::create($data);

        ActionLogger::record(
            (int) Auth::id(),
            'ADMIN',
            'SERVER_CREATE',
            'SERVER',
            'Created server ' . $data['hostname'] . ' (#' . $id . ').'
        );

        Session::flash('status', 'Server created.');
        redirect(url('admin/servers'));
    }

    public function edit(Request $request, string $id): void
    {
        $server = ProductionServer::find((int) $id);

        if ($server === null) {
            abort(404);
        }

        echo View::render('admin/servers/form', [
            'title' => 'Edit ' . $server['hostname'],
            'server' => $server,
            'action' => url('admin/servers/' . $server['server_id']),
            'isEdit' => true,
        ]);
    }

    public function update(Request $request, string $id): void
    {
        $this->guardCsrf($request);

        $server = ProductionServer::find((int) $id);

        if ($server === null) {
            abort(404);
        }

        $data = $this->payload($request);
        $errors = $this->validate($data, (int) $id);

        if ($errors !== []) {
            $this->back($request, $errors, 'admin/servers/' . $id . '/edit');
        }

        ProductionServer::update((int) $id, $data);

        ActionLogger::record(
            (int) Auth::id(),
            'ADMIN',
            'SERVER_UPDATE',
            'SERVER',
            'Updated server ' . $data['hostname'] . ' (#' . $id . ').'
        );

        Session::flash('status', 'Server updated.');
        redirect(url('admin/servers'));
    }

    /**
     * @return array<string, string>
     */
    private function payload(Request $request): array
    {
        $fields = [
            'hostname', 'server_ip', 'server_os', 'environment', 'server_status',
            'server_model', 'server_cpu', 'server_cpu_status', 'server_memory',
            'server_memory_status', 'server_storage', 'server_storage_status',
            'server_uptime', 'server_network_interface', 'server_remote_id',
            'server_remote_vault_ref',
        ];

        $data = [];

        foreach ($fields as $field) {
            $data[$field] = $request->string($field);
        }

        return $data;
    }

    /**
     * @param  array<string, string>  $data
     * @return list<string>
     */
    private function validate(array $data, ?int $ignoreId): array
    {
        $validator = Validator::make($data)
            ->required('hostname', 'Hostname')
            ->max('hostname', 100, 'Hostname')
            ->required('server_ip', 'IP address')
            ->required('server_os', 'Operating system')
            ->max('server_os', 100, 'Operating system')
            ->max('server_model', 100, 'Server model')
            ->max('server_cpu', 100, 'CPU')
            ->max('server_remote_id', 100, 'Remote ID')
            ->max('server_remote_vault_ref', 255, 'Vault reference');

        $errors = $validator->all();

        if (! in_array($data['environment'], self::ENVIRONMENTS, true)) {
            $errors[] = 'Choose a valid environment.';
        }

        if (! in_array($data['server_status'], self::STATUSES, true)) {
            $errors[] = 'Choose a valid server status.';
        }

        if (filter_var($data['server_ip'], FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) === false) {
            $errors[] = 'The IP address must be a valid IPv4 address.';
        }

        if (ProductionServer::hostnameTaken($data['hostname'], $ignoreId)) {
            $errors[] = 'That hostname is already registered.';
        }

        if (ProductionServer::ipTaken($data['server_ip'], $ignoreId)) {
            $errors[] = 'That IP address is already registered.';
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
