<?php

namespace App\Http\Controllers;

use App\Services\PublicMediaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PublicStorageController extends Controller
{
    /**
     * Sajikan file media publik (logo toko, banner, produk, ulasan) dari disk 'public'
     * secara konsisten baik di localhost maupun di Railway Bucket (S3).
     */
    public function __invoke(Request $request, string $path): StreamedResponse
    {
        $normalized = PublicMediaService::extractRelativePath($path);
        if ($normalized === null) {
            abort(404);
        }

        $disk = Storage::disk('public');
        if (! $disk->exists($normalized)) {
            abort(404);
        }

        $mimeType = $this->resolveMimeType($disk, $normalized);

        return $disk->response($normalized, basename($normalized), [
            'Content-Type' => $mimeType,
            'Content-Disposition' => 'inline; filename="' . addslashes(basename($normalized)) . '"',
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }

    private function resolveMimeType($disk, string $path): string
    {
        try {
            $detected = $disk->mimeType($path);
            if (is_string($detected) && $detected !== '') {
                return $detected;
            }
        } catch (\Throwable) {
            // Fallback ke ekstensi file jika driver tidak menyediakan MIME metadata
        }

        return match (Str::lower(pathinfo($path, PATHINFO_EXTENSION))) {
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
            'gif' => 'image/gif',
            'svg' => 'image/svg+xml',
            default => 'application/octet-stream',
        };
    }
}
