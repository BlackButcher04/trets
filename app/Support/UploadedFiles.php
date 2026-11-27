<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Normalises the $_FILES structure for <input type="file" multiple>.
 */
final class UploadedFiles
{
    /**
     * @param  array<string, mixed>  $files
     * @return list<array{name: string, type: string, tmp_name: string, error: int, size: int}>
     */
    public static function normalize(array $files): array
    {
        if (! isset($files['name']) || ! is_array($files['name'])) {
            return [];
        }

        $normalized = [];

        foreach ($files['name'] as $index => $name) {
            $error = (int) ($files['error'][$index] ?? UPLOAD_ERR_NO_FILE);

            if ($error === UPLOAD_ERR_NO_FILE) {
                continue;
            }

            $normalized[] = [
                'name' => (string) $name,
                'type' => (string) ($files['type'][$index] ?? ''),
                'tmp_name' => (string) ($files['tmp_name'][$index] ?? ''),
                'error' => $error,
                'size' => (int) ($files['size'][$index] ?? 0),
            ];
        }

        return $normalized;
    }
}
