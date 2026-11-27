<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use PDO;
use Throwable;

final class HealthController
{
    public function index(Request $request): void
    {
        $database = ['status' => 'error'];

        try {
            $pdo = Database::connection();
            $pdo->query('SELECT 1');

            $database = [
                'status' => 'ok',
                'name' => (string) config('database.database', ''),
                'server' => (string) $pdo->getAttribute(PDO::ATTR_SERVER_VERSION),
            ];
        } catch (Throwable $e) {
            if ((bool) config('app.debug', false)) {
                $database['message'] = $e->getMessage();
            }
        }

        $healthy = $database['status'] === 'ok';

        Response::json([
            'status' => $healthy ? 'ok' : 'degraded',
            'app' => (string) config('app.name', 'TRETS'),
            'environment' => (string) config('app.env', 'local'),
            'php' => PHP_VERSION,
            'database' => $database,
            'time' => date(DATE_ATOM),
        ], $healthy ? 200 : 503);
    }
}
