<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Request;
use App\Core\Session;
use App\Core\View;
use App\Models\ProductionServer;
use App\Models\System;
use App\Models\SystemDeployment;
use App\Services\ActionLogger;
use DateTime;

final class DeploymentController
{
    public function index(Request $request): void
    {
        echo View::render('admin/deployments/index', [
            'title' => 'Deployments',
            'deployments' => SystemDeployment::all(),
        ]);
    }

    public function create(Request $request): void
    {
        echo View::render('admin/deployments/form', [
            'title' => 'Add deployment',
            'deployment' => [],
            'systems' => System::all(),
            'servers' => ProductionServer::all(),
            'action' => url('admin/deployments'),
            'isEdit' => false,
        ]);
    }

    public function store(Request $request): void
    {
        $this->guardCsrf($request);

        $data = $this->payload($request);
        $errors = $this->validate($data, null);

        if ($errors !== []) {
            $this->back($request, $errors, 'admin/deployments/create');
        }

        $id = SystemDeployment::create($data);

        ActionLogger::record(
            (int) Auth::id(),
            'ADMIN',
            'DEPLOYMENT_CREATE',
            'SYSTEM',
            'Created deployment #' . $id . '.'
        );

        Session::flash('status', 'Deployment created.');
        redirect(url('admin/deployments'));
    }

    public function edit(Request $request, string $id): void
    {
        $deployment = SystemDeployment::find((int) $id);

        if ($deployment === null) {
            abort(404);
        }

        echo View::render('admin/deployments/form', [
            'title' => 'Edit deployment',
            'deployment' => $deployment,
            'systems' => System::all(),
            'servers' => ProductionServer::all(),
            'action' => url('admin/deployments/' . $id),
            'isEdit' => true,
        ]);
    }

    public function update(Request $request, string $id): void
    {
        $this->guardCsrf($request);

        $deployment = SystemDeployment::find((int) $id);

        if ($deployment === null) {
            abort(404);
        }

        $data = $this->payload($request);
        $errors = $this->validate($data, (int) $id);

        if ($errors !== []) {
            $this->back($request, $errors, 'admin/deployments/' . $id . '/edit');
        }

        SystemDeployment::update((int) $id, $data);

        ActionLogger::record(
            (int) Auth::id(),
            'ADMIN',
            'DEPLOYMENT_UPDATE',
            'SYSTEM',
            'Updated deployment #' . $id . '.'
        );

        Session::flash('status', 'Deployment updated.');
        redirect(url('admin/deployments'));
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(Request $request): array
    {
        return [
            'system_id' => (int) $request->input('system_id', 0),
            'server_id' => (int) $request->input('server_id', 0),
            'deploy_type' => $request->string('deploy_type'),
            'deploy_date' => $request->string('deploy_date'),
            'system_service_port' => $request->string('system_service_port'),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return list<string>
     */
    private function validate(array $data, ?int $ignoreId): array
    {
        $errors = [];

        if (System::find((int) $data['system_id']) === null) {
            $errors[] = 'Choose a valid system.';
        }

        if (ProductionServer::find((int) $data['server_id']) === null) {
            $errors[] = 'Choose a valid server.';
        }

        if ($errors === [] && SystemDeployment::pairTaken((int) $data['system_id'], (int) $data['server_id'], $ignoreId)) {
            $errors[] = 'That system is already deployed on that server.';
        }

        $port = (string) $data['system_service_port'];

        if ($port !== '' && ((int) $port < 1 || (int) $port > 65535)) {
            $errors[] = 'The service port must be between 1 and 65535.';
        }

        $date = (string) $data['deploy_date'];

        if ($date !== '') {
            $parsed = DateTime::createFromFormat('Y-m-d', $date);

            if ($parsed === false || $parsed->format('Y-m-d') !== $date) {
                $errors[] = 'The deployment date must be a valid date.';
            }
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
