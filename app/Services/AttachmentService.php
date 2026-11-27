<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Configuration;
use App\Models\TicketAttachment;
use finfo;
use RuntimeException;

/**
 * Validation and storage shared by ticket creation and ticket resolution.
 * Files live under storage/uploads/attachments/{ticket_id}/ and are only
 * served through a controller that checks access.
 */
final class AttachmentService
{
    public const STAGE_CREATION = 'CREATION';
    public const STAGE_RESOLUTION = 'RESOLUTION';

    private const ALLOWED_TYPES = [
        'pdf' => ['application/pdf'],
        'docx' => [
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/zip',
        ],
        'xlsx' => [
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'application/zip',
        ],
        'jpg' => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png' => ['image/png'],
    ];

    public static function directory(string $ticketId): string
    {
        return rtrim((string) config('app.uploads.path'), '/\\')
            . DIRECTORY_SEPARATOR . $ticketId;
    }

    /**
     * @param  list<array{name: string, type: string, tmp_name: string, error: int, size: int}>  $files
     * @param  list<string>  $errors
     * @return list<array{name: string, tmp_name: string, size: int, extension: string, file_type: string}>
     */
    public static function validate(array $files, array &$errors): array
    {
        if ($files === []) {
            return [];
        }

        $maxMb = max(
            1,
            (int) (Configuration::get('ticket.attachment_max_mb') ?? config('app.uploads.max_mb', 10))
        );
        $maxBytes = $maxMb * 1024 * 1024;
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $valid = [];

        foreach ($files as $file) {
            $name = trim((string) $file['name']);
            $tmp = (string) $file['tmp_name'];

            if ((int) $file['error'] !== UPLOAD_ERR_OK) {
                $errors[] = 'One attachment could not be uploaded.';
                continue;
            }

            if (! is_uploaded_file($tmp)) {
                $errors[] = 'One attachment was not a valid upload.';
                continue;
            }

            $size = (int) filesize($tmp);

            if ($size <= 0) {
                $errors[] = $name . ' is empty.';
                continue;
            }

            if ($size > $maxBytes) {
                $errors[] = sprintf('%s exceeds the %d MB limit.', $name, $maxMb);
                continue;
            }

            $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));

            if (! isset(self::ALLOWED_TYPES[$extension])) {
                $errors[] = $name . ' is not an allowed file type (PDF, DOCX, XLSX, JPG, PNG).';
                continue;
            }

            $mime = (string) ($finfo->file($tmp) ?: '');

            if (! in_array($mime, self::ALLOWED_TYPES[$extension], true)) {
                $errors[] = $name . ' does not match its file extension.';
                continue;
            }

            $valid[] = [
                'name' => $name,
                'tmp_name' => $tmp,
                'size' => $size,
                'extension' => $extension,
                'file_type' => strtoupper($extension === 'jpeg' ? 'jpg' : $extension),
            ];
        }

        return $valid;
    }

    /**
     * Move the files into the ticket folder and insert their rows.
     *
     * @param  list<array{name: string, tmp_name: string, size: int, extension: string, file_type: string}>  $files
     * @return list<string> absolute paths that were written (for rollback cleanup)
     */
    public static function store(
        string $ticketId,
        int $userId,
        array $files,
        string $stage,
        string $uploadedAt
    ): array {
        if ($files === []) {
            return [];
        }

        $directory = self::directory($ticketId);

        if (! is_dir($directory) && ! mkdir($directory, 0775, true) && ! is_dir($directory)) {
            throw new RuntimeException('Could not create the attachment folder.');
        }

        $moved = [];

        foreach ($files as $file) {
            $stored = bin2hex(random_bytes(16)) . '.' . $file['extension'];
            $target = $directory . DIRECTORY_SEPARATOR . $stored;

            if (! move_uploaded_file($file['tmp_name'], $target)) {
                throw new RuntimeException('Could not store ' . $file['name'] . '.');
            }

            $moved[] = $target;

            TicketAttachment::create([
                'ticket_id' => $ticketId,
                'uploaded_by_user_id' => $userId,
                'file_name' => mb_substr($file['name'], 0, 255),
                'file_path' => 'attachments/' . $ticketId . '/' . $stored,
                'file_type' => $file['file_type'],
                'file_size_bytes' => $file['size'],
                'upload_stage' => $stage,
                'uploaded_at' => $uploadedAt,
            ]);
        }

        return $moved;
    }
}
