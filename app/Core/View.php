<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;
use Throwable;

final class View
{
    /**
     * @param  array<string, mixed>  $data
     */
    public static function render(string $view, array $data = [], string $layout = 'app'): string
    {
        if (preg_match('/^[a-zA-Z0-9_\/-]+$/', $view) !== 1) {
            throw new RuntimeException('Invalid view name: ' . $view);
        }

        $viewFile = BASE_PATH . '/resources/views/' . $view . '.php';

        if (! is_file($viewFile)) {
            throw new RuntimeException('View not found: ' . $view);
        }

        $content = self::capture($viewFile, $data);

        if ($layout === '') {
            return $content;
        }

        if (preg_match('/^[a-zA-Z0-9_-]+$/', $layout) !== 1) {
            throw new RuntimeException('Invalid layout name: ' . $layout);
        }

        $layoutFile = BASE_PATH . '/resources/views/layouts/' . $layout . '.php';

        if (! is_file($layoutFile)) {
            throw new RuntimeException('Layout not found: ' . $layout);
        }

        return self::capture($layoutFile, [...$data, 'content' => $content]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function capture(string $file, array $data): string
    {
        extract($data, EXTR_SKIP);

        ob_start();

        try {
            require $file;
        } catch (Throwable $e) {
            ob_end_clean();

            throw $e;
        }

        return (string) ob_get_clean();
    }
}
