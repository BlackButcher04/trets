<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Request;
use App\Core\View;
use App\Models\ActionLog;
use App\Support\PdfDocument;
use App\Support\Spreadsheet;

final class ActionLogController
{
    private const PER_PAGE = 50;
    private const EXPORT_LIMIT = 5000;

    public function index(Request $request): void
    {
        $filters = $this->filters($request);
        $total = ActionLog::count($filters);
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min($pages, max(1, (int) $request->input('page', 1)));

        echo View::render('admin/action-log/index', [
            'title' => 'Action log',
            'rows' => ActionLog::paginate($filters, self::PER_PAGE, ($page - 1) * self::PER_PAGE),
            'filters' => $filters,
            'actionTypes' => ActionLog::actionTypes(),
            'users' => ActionLog::users(),
            'page' => $page,
            'pages' => $pages,
            'total' => $total,
        ]);
    }

    public function download(Request $request): void
    {
        $rows = ActionLog::exportRows($this->filters($request), self::EXPORT_LIMIT);

        $headers = ['Date', 'User', 'Role', 'Action', 'Module', 'Description'];
        $data = [];

        foreach ($rows as $row) {
            $data[] = [
                format_datetime($row['created_at'], 'Y-m-d H:i:s'),
                $row['user_name'] ?? 'System',
                $row['user_role_snapshot'],
                $row['action_type'],
                $row['module'],
                $row['description'] ?? '',
            ];
        }

        if ($request->string('format') === 'pdf') {
            $this->sendPdf($headers, $data);
        }

        Spreadsheet::download('action-log.xls', $headers, $data);
    }

    /**
     * @param  list<string>  $headers
     * @param  list<array<int, string>>  $rows
     */
    private function sendPdf(array $headers, array $rows): never
    {
        $widths = [90.0, 110.0, 70.0, 110.0, 90.0, 300.0];

        $pdf = new PdfDocument();
        $pdf->writeAt(36, $pdf->getY(), 12, 'TRETS - Action log');
        $pdf->setY($pdf->getY() - 20);
        $pdf->row($headers, $widths, 8);

        foreach ($rows as $row) {
            $pdf->row($row, $widths, 7.5);
        }

        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="action-log.pdf"');

        echo $pdf->output();

        exit;
    }

    /**
     * @return array<string, mixed>
     */
    private function filters(Request $request): array
    {
        $filters = [
            'user_id' => (int) $request->input('user_id', 0),
            'action_type' => $request->string('action_type'),
            'date_from' => $request->string('date_from'),
            'date_to' => $request->string('date_to'),
        ];

        return array_filter($filters, static fn (mixed $value): bool => $value !== '' && $value !== 0);
    }
}
