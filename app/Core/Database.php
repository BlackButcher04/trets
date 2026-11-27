<?php

declare(strict_types=1);

namespace App\Core;

use PDO;

final class Database
{
    private static ?PDO $connection = null;

    public static function connection(): PDO
    {
        if (self::$connection instanceof PDO) {
            return self::$connection;
        }

        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            (string) config('database.host', '127.0.0.1'),
            (int) config('database.port', 3306),
            (string) config('database.database', 'trets'),
            (string) config('database.charset', 'utf8mb4')
        );

        self::$connection = new PDO(
            $dsn,
            (string) config('database.username', 'root'),
            (string) config('database.password', ''),
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]
        );

        return self::$connection;
    }

    public static function serverVersion(): string
    {
        return (string) self::connection()->getAttribute(PDO::ATTR_SERVER_VERSION);
    }
}
