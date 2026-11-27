<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Request;
use App\Core\Session;
use App\Core\View;
use App\Models\IssueType;
use App\Models\System;
use App\Services\ActionLogger;
use App\Support\Validator;

final class IssueTypeController
{
    private const MAX_TYPES = 20;

    public function index(Request $request): void
    {
        echo View::render('admin/issue-types/index', [
            'title' => 'Issue types',
            'issueTypes' => IssueType::allWithPriority(),
        ]);
    }

    public function create(Request $request): void
    {
        echo View::render('admin/issue-types/form', [
            'title' => 'Add issue type',
            'issueType' => [],
            'priorities' => IssueType::priorities(),
            'systems' => System::all(),
            'selected' => [],
            'action' => url('admin/issue-types'),
            'isEdit' => false,
        ]);
    }

    public function store(Request $request): void
    {
        $this->guardCsrf($request);

        $data = $this->payload($request);
        $errors = $this->validate($data, null);

        if ($errors !== []) {
            $this->back($request, $errors, 'admin/issue-types/create');
        }

        $id = IssueType::create($data);
        IssueType::syncSystems($id, $data['systems']);

        ActionLogger::record(
            (int) Auth::id(),
            'ADMIN',
            'ISSUE_TYPE_CREATE',
            'CONFIGURATION',
            'Created issue type ' . $data['issue_name'] . ' (#' . $id . ').'
        );

        Session::flash('status', 'Issue type created.');
        redirect(url('admin/issue-types'));
    }

    public function edit(Request $request, string $id): void
    {
        $issueType = IssueType::find((int) $id);

        if ($issueType === null) {
            abort(404);
        }

        echo View::render('admin/issue-types/form', [
            'title' => 'Edit ' . $issueType['issue_name'],
            'issueType' => $issueType,
            'priorities' => IssueType::priorities(),
            'systems' => System::all(),
            'selected' => IssueType::activeSystemIds((int) $id),
            'action' => url('admin/issue-types/' . $id),
            'isEdit' => true,
        ]);
    }

    public function update(Request $request, string $id): void
    {
        $this->guardCsrf($request);

        $issueType = IssueType::find((int) $id);

        if ($issueType === null) {
            abort(404);
        }

        $data = $this->payload($request);
        $errors = $this->validate($data, (int) $id);

        if ($errors !== []) {
            $this->back($request, $errors, 'admin/issue-types/' . $id . '/edit');
        }

        IssueType::update((int) $id, $data);
        IssueType::syncSystems((int) $id, $data['systems']);

        ActionLogger::record(
            (int) Auth::id(),
            'ADMIN',
            'ISSUE_TYPE_UPDATE',
            'CONFIGURATION',
            'Updated issue type ' . $data['issue_name'] . '.'
        );

        Session::flash('status', 'Issue type updated.');
        redirect(url('admin/issue-types'));
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(Request $request): array
    {
        $systems = array_map('intval', (array) $request->input('systems', []));

        return [
            'issue_name' => $request->string('issue_name'),
            'issue_description' => $request->string('issue_description'),
            'priority_id' => (int) $request->input('priority_id', 0),
            'systems' => array_values(array_unique(array_filter($systems))),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return list<string>
     */
    private function validate(array $data, ?int $ignoreId): array
    {
        $validator = Validator::make($data)
            ->required('issue_name', 'Issue type name')
            ->max('issue_name', 100, 'Issue type name')
            ->max('issue_description', 255, 'Description');

        $errors = $validator->all();

        if (IssueType::nameTaken((string) $data['issue_name'], $ignoreId)) {
            $errors[] = 'That issue type name is already in use.';
        }

        $priorityIds = array_map(
            static fn (array $priority): int => (int) $priority['priority_id'],
            IssueType::priorities()
        );

        if (! in_array((int) $data['priority_id'], $priorityIds, true)) {
            $errors[] = 'Choose a valid priority.';
        }

        if ($ignoreId === null && IssueType::countAll() >= self::MAX_TYPES) {
            $errors[] = 'At most ' . self::MAX_TYPES . ' issue types can be configured.';
        }

        foreach ($data['systems'] as $systemId) {
            if (System::find($systemId) === null) {
                $errors[] = 'One of the selected systems no longer exists.';
                break;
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
