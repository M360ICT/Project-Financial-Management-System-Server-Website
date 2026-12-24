<?php

namespace App\Services;

use App\Models\ExpenseAttachment;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PrivateStorageService
{
    /**
     * Allowed MIME types mapped to safe file extensions.
     *
     * @var array<string, list<string>>
     */
    private const MIME_EXTENSION_MAP = [
        'application/pdf' => ['pdf'],
        'image/jpeg' => ['jpg', 'jpeg'],
        'image/png' => ['png'],
        'image/webp' => ['webp'],
    ];

    /**
     * Store a validated user-uploaded file in the private disk.
     *
     * @return array{
     *     disk: string,
     *     storage_path: string,
     *     original_name: string,
     *     mime_type: string,
     *     file_size: int,
     *     checksum_sha256: string
     * }
     */
    public function storeUploadedFile(int $projectId, UploadedFile $file): array
    {
        $maxKb = (int) config('portal.attachment_max_kb', 10240);
        $allowedExtensions = config('portal.attachment_allowed_mimes', ['pdf', 'jpg', 'jpeg', 'png', 'webp']);

        $fileSize = (int) $file->getSize();
        if ($fileSize <= 0 || $fileSize > ($maxKb * 1024)) {
            throw new InvalidArgumentException("Attachment file size must not exceed {$maxKb} KB.");
        }

        $extension = strtolower($file->getClientOriginalExtension() ?: $file->guessExtension() ?: '');
        if (! in_array($extension, $allowedExtensions, true)) {
            throw new InvalidArgumentException('Unsupported attachment file extension.');
        }

        $mimeType = strtolower((string) ($file->getMimeType() ?: $file->getClientMimeType()));
        if (! array_key_exists($mimeType, self::MIME_EXTENSION_MAP)) {
            throw new InvalidArgumentException('Unsupported attachment MIME type.');
        }

        $directory = "expenses/{$projectId}";
        $filename = Str::uuid()->toString().'.'.$extension;
        $storagePath = "{$directory}/{$filename}";

        $realPath = $file->getRealPath();
        $checksum = $realPath !== false ? (hash_file('sha256', $realPath) ?: '') : hash('sha256', $file->getContent());

        Storage::disk('private')->putFileAs($directory, $file, $filename);

        return [
            'disk' => 'private',
            'storage_path' => $storagePath,
            'original_name' => $this->sanitizeFilename($file->getClientOriginalName()),
            'mime_type' => $mimeType,
            'file_size' => $fileSize,
            'checksum_sha256' => $checksum,
        ];
    }

    /**
     * Store deterministic raw bytes in the private disk (used by seeders & internal generators).
     *
     * @return array{
     *     disk: string,
     *     storage_path: string,
     *     original_name: string,
     *     mime_type: string,
     *     file_size: int,
     *     checksum_sha256: string
     * }
     */
    public function storeContent(int $projectId, string $content, string $originalName, string $mimeType): array
    {
        $normalizedMime = strtolower(trim($mimeType));
        if (! array_key_exists($normalizedMime, self::MIME_EXTENSION_MAP)) {
            throw new InvalidArgumentException('Unsupported attachment MIME type.');
        }

        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        if ($extension === '' || ! in_array($extension, self::MIME_EXTENSION_MAP[$normalizedMime], true)) {
            $extension = self::MIME_EXTENSION_MAP[$normalizedMime][0];
        }

        $storagePath = sprintf('expenses/%d/%s.%s', $projectId, Str::uuid()->toString(), $extension);

        Storage::disk('private')->put($storagePath, $content);

        return [
            'disk' => 'private',
            'storage_path' => $storagePath,
            'original_name' => $this->sanitizeFilename($originalName),
            'mime_type' => $normalizedMime,
            'file_size' => strlen($content),
            'checksum_sha256' => hash('sha256', $content),
        ];
    }

    public function exists(string $storagePath, string $disk = 'private'): bool
    {
        return Storage::disk($disk)->exists($storagePath);
    }

    public function streamDownload(ExpenseAttachment $attachment, bool $inline = false): StreamedResponse
    {
        $disk = $attachment->disk ?: 'private';

        if (! $this->exists($attachment->storage_path, $disk)) {
            abort(404, 'Attachment file could not be located in private storage.');
        }

        $safeFilename = $this->sanitizeFilename($attachment->original_name);
        $canInline = $inline && array_key_exists(strtolower($attachment->mime_type), self::MIME_EXTENSION_MAP);
        $disposition = $canInline ? 'inline' : 'attachment';

        return response()->stream(function () use ($disk, $attachment): void {
            $stream = Storage::disk($disk)->readStream($attachment->storage_path);
            if ($stream === false) {
                return;
            }

            fpassthru($stream);
            if (is_resource($stream)) {
                fclose($stream);
            }
        }, 200, [
            'Content-Type' => $attachment->mime_type,
            'Content-Length' => (string) $attachment->file_size,
            'Content-Disposition' => sprintf('%s; filename="%s"', $disposition, $safeFilename),
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    private function sanitizeFilename(string $filename): string
    {
        $basename = basename(str_replace(['\\', '/'], DIRECTORY_SEPARATOR, $filename));
        $cleaned = preg_replace('/[^A-Za-z0-9._-]/', '_', $basename) ?: 'attachment';

        return mb_substr(ltrim($cleaned, '.'), 0, 200) ?: 'attachment';
    }
}
