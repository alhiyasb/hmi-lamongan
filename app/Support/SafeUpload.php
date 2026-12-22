<?php

namespace App\Support;

use finfo;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SafeUpload
{
    /**
     * Allowlist MIME gambar (tanpa SVG/GIF animasi).
     *
     * @var array<string, string>
     */
    public const IMAGE_MIME_EXTENSIONS = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    /**
     * Allowlist MIME dokumen publik.
     *
     * @var array<string, string>
     */
    public const DOCUMENT_MIME_EXTENSIONS = [
        'application/pdf' => 'pdf',
        'application/msword' => 'doc',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
        'application/vnd.ms-excel' => 'xls',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
        'application/vnd.ms-powerpoint' => 'ppt',
        'application/vnd.openxmlformats-officedocument.presentationml.presentation' => 'pptx',
        'text/plain' => 'txt',
    ];

    public const MAX_IMAGE_BYTES = 5 * 1024 * 1024;

    public const MAX_DOCUMENT_BYTES = 10 * 1024 * 1024;

    /**
     * @param  array<string, string>  $allowedMimes
     * @return array{path: string, mime_type: string, size_bytes: int, original_name: string, checksum_sha256: string, extension: string}
     */
    public static function store(
        mixed $file,
        string $directory,
        array $allowedMimes,
        int $maxBytes,
        string $errorField,
    ): array {
        if (! $file instanceof UploadedFile) {
            throw ValidationException::withMessages([
                "data.{$errorField}" => 'Berkas tidak valid atau belum diunggah.',
            ]);
        }

        $realPath = $file->getRealPath();

        if (! is_string($realPath) || ! is_file($realPath)) {
            throw ValidationException::withMessages([
                "data.{$errorField}" => 'Berkas tidak dapat dibaca.',
            ]);
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mimeType = $finfo->file($realPath);

        if (! is_string($mimeType) || ! array_key_exists($mimeType, $allowedMimes)) {
            throw ValidationException::withMessages([
                "data.{$errorField}" => 'Format berkas tidak diizinkan.',
            ]);
        }

        $size = $file->getSize();

        if (! is_int($size) || $size <= 0 || $size > $maxBytes) {
            throw ValidationException::withMessages([
                "data.{$errorField}" => 'Ukuran berkas melebihi batas yang diizinkan.',
            ]);
        }

        $checksum = hash_file('sha256', $realPath);

        if (! is_string($checksum)) {
            throw ValidationException::withMessages([
                "data.{$errorField}" => 'Gagal memverifikasi integritas berkas.',
            ]);
        }

        $extension = $allowedMimes[$mimeType];
        $cleanDir = trim($directory, '/');
        $filename = Str::uuid().'.'.$extension;
        $storedPath = $file->storeAs($cleanDir, $filename, [
            'disk' => 'local',
            'visibility' => 'private',
        ]);

        if ($storedPath === false) {
            throw ValidationException::withMessages([
                "data.{$errorField}" => 'Gagal menyimpan berkas ke server.',
            ]);
        }

        return [
            'path' => $storedPath,
            'mime_type' => $mimeType,
            'size_bytes' => $size,
            'original_name' => self::sanitizeFilename($file->getClientOriginalName(), $extension),
            'checksum_sha256' => $checksum,
            'extension' => $extension,
        ];
    }

    public static function isSafePath(?string $path, string $expectedPrefix): bool
    {
        if (! is_string($path) || $path === '') {
            return false;
        }

        if (str_contains($path, '..') || str_contains($path, '\\') || str_contains($path, "\0")) {
            return false;
        }

        return str_starts_with($path, trim($expectedPrefix, '/').'/');
    }

    public static function deleteIfExists(?string $path, string $expectedPrefix): void
    {
        if (! self::isSafePath($path, $expectedPrefix) || ! is_string($path)) {
            return;
        }

        if (Storage::disk('local')->exists($path)) {
            Storage::disk('local')->delete($path);
        }
    }

    public static function sanitizeFilename(string $name, string $fallbackExtension = 'bin'): string
    {
        $base = basename(str_replace('\\', '/', $name));
        $cleaned = preg_replace('/[\x00-\x1F\x7F"\r\n]+/u', '', $base);
        $trimmed = trim(is_string($cleaned) ? $cleaned : '');

        if ($trimmed === '' || $trimmed === '.' || $trimmed === '..') {
            return 'berkas.'.$fallbackExtension;
        }

        return mb_substr($trimmed, 0, 255);
    }

    public static function formatSize(mixed $bytes): string
    {
        $size = is_numeric($bytes) ? (int) $bytes : 0;

        if ($size >= 1_048_576) {
            return number_format($size / 1_048_576, 2, ',', '.').' MB';
        }

        return number_format(max(1, (int) round($size / 1024)), 0, ',', '.').' KB';
    }
}
