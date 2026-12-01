<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class PublicMediaService
{
    public const ALLOWED_PUBLIC_PREFIXES = [
        'stores/',
        'products/',
        'reviews/',
        'banners/',
        'avatars/',
    ];

    /**
     * Simpan file gambar ke disk public (local atau S3/Railway Bucket)
     * dan pastikan file benar-benar tersimpan sebelum mengembalikan path kanonik.
     */
    public static function storePublicImage(UploadedFile $file, string $directory): string
    {
        $directory = trim(str_replace('\\', '/', $directory), '/');
        $disk = Storage::disk('public');

        $storedPath = $file->store($directory, 'public');

        if (! is_string($storedPath) || trim($storedPath) === '') {
            throw new RuntimeException('Gagal mengunggah gambar ke penyimpanan.');
        }

        $normalizedPath = ltrim(str_replace('\\', '/', $storedPath), '/');

        if (! $disk->exists($normalizedPath)) {
            throw new RuntimeException('File gambar gagal diverifikasi pada penyimpanan tujuan.');
        }

        return '/media/' . $normalizedPath;
    }

    /**
     * Hapus file lama pada disk public secara aman tanpa menggagalkan proses utama.
     */
    public static function deletePublicFile(?string $storedPath): void
    {
        $relativePath = static::extractRelativePath($storedPath);
        if ($relativePath === null) {
            return;
        }

        try {
            $disk = Storage::disk('public');
            if ($disk->exists($relativePath)) {
                $disk->delete($relativePath);
            }
        } catch (\Throwable $e) {
            Log::warning('Gagal menghapus file lama di disk public: ' . $e->getMessage());
        }
    }

    /**
     * Ubah nilai kolom database menjadi URL yang dapat diakses browser.
     */
    public static function url(?string $storedPath): ?string
    {
        if (! is_string($storedPath)) {
            return null;
        }

        $trimmed = trim($storedPath);
        if ($trimmed === '' || $trimmed === '/storage' || $trimmed === '/storage/') {
            return null;
        }

        if (Str::startsWith($trimmed, ['http://', 'https://'])) {
            $parsed = parse_url($trimmed);
            $host = strtolower((string) ($parsed['host'] ?? ''));
            $path = (string) ($parsed['path'] ?? '');

            if (in_array($host, ['localhost', '127.0.0.1'], true) && Str::startsWith($path, ['/storage/', '/media/'])) {
                $relative = static::extractRelativePath($path);

                return $relative !== null ? '/media/' . $relative : null;
            }

            return $trimmed;
        }

        $relative = static::extractRelativePath($trimmed);
        if ($relative !== null) {
            return '/media/' . $relative;
        }

        if (Str::startsWith($trimmed, '/images/')) {
            return $trimmed;
        }

        return null;
    }

    /**
     * Ekstrak path relatif pada disk public yang valid dan aman dari path traversal.
     */
    public static function extractRelativePath(?string $storedPath): ?string
    {
        if (! is_string($storedPath)) {
            return null;
        }

        $normalized = trim(str_replace('\\', '/', $storedPath));
        if ($normalized === '' || str_contains($normalized, "\0") || str_contains($normalized, '..')) {
            return null;
        }

        if (Str::startsWith($normalized, ['http://', 'https://'])) {
            $parsed = parse_url($normalized);
            $host = strtolower((string) ($parsed['host'] ?? ''));
            $path = (string) ($parsed['path'] ?? '');

            if (! in_array($host, ['localhost', '127.0.0.1'], true) || ! Str::startsWith($path, ['/storage/', '/media/'])) {
                return null;
            }

            $normalized = $path;
        }

        if (Str::startsWith($normalized, '/storage/')) {
            $normalized = Str::after($normalized, '/storage/');
        } elseif (Str::startsWith($normalized, 'storage/')) {
            $normalized = Str::after($normalized, 'storage/');
        } elseif (Str::startsWith($normalized, '/media/')) {
            $normalized = Str::after($normalized, '/media/');
        } elseif (Str::startsWith($normalized, 'media/')) {
            $normalized = Str::after($normalized, 'media/');
        } else {
            $normalized = ltrim($normalized, '/');
        }

        if ($normalized === '' || ! Str::startsWith($normalized, self::ALLOWED_PUBLIC_PREFIXES)) {
            return null;
        }

        return $normalized;
    }
}
