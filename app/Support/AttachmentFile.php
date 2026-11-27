<?php

declare(strict_types=1);

namespace App\Support;

use finfo;

/**
 * Streams a stored attachment to the browser. The caller has already checked
 * that the signed-in user may view the ticket.
 */
final class AttachmentFile
{
    /**
     * @param  array<string, mixed>  $attachment
     */
    public static function send(array $attachment): never
    {
        $root = realpath(BASE_PATH . '/storage/uploads');
        $path = realpath(BASE_PATH . '/storage/uploads/' . (string) $attachment['file_path']);

        if ($root === false || $path === false || ! str_starts_with($path, $root . DIRECTORY_SEPARATOR)) {
            abort(404);
        }

        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($path) ?: 'application/octet-stream';
        $filename = preg_replace('/[^A-Za-z0-9._ -]+/', '_', (string) $attachment['file_name']) ?: 'attachment';

        header('Content-Type: ' . $mime);
        header('Content-Length: ' . (string) filesize($path));
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('X-Content-Type-Options: nosniff');
        readfile($path);

        exit;
    }
}
