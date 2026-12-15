<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class UploadService
{
    public function diskName(): string
    {
        return (string) config('filesystems.media_disk', 'public');
    }

    /**
     * Store an uploaded file on the configured Laravel filesystem disk (public local or S3/Cloudflare R2).
     */
    public function upload(UploadedFile $file, string $bucket, ?string $folder = null): string
    {
        $bucket = trim($bucket, '/');
        $extension = $file->guessExtension() ?: $file->getClientOriginalExtension() ?: 'bin';
        $filename = Str::uuid()->toString() . '.' . strtolower($extension);

        $directory = $folder ? $bucket . '/' . trim($folder, '/') : $bucket;
        $storedPath = Storage::disk($this->diskName())->putFileAs(
            $directory,
            $file,
            $filename,
            ['visibility' => 'public']
        );

        if ($storedPath === false) {
            throw new \RuntimeException('فشل رفع الملف إلى نظام التخزين.');
        }

        return Storage::disk($this->diskName())->url($storedPath);
    }

    /**
     * Delete a file given its relative storage path or public URL.
     */
    public function delete(string $pathOrUrl, ?string $bucket = null): bool
    {
        $path = $this->extractRelativePath($pathOrUrl, $bucket);
        if ($path === '') {
            return false;
        }

        return Storage::disk($this->diskName())->delete($path);
    }

    private function extractRelativePath(string $pathOrUrl, ?string $bucket = null): string
    {
        $parsed = parse_url($pathOrUrl, PHP_URL_PATH);
        $cleanPath = ltrim($parsed ?: $pathOrUrl, '/');

        if (str_starts_with($cleanPath, 'storage/')) {
            $cleanPath = substr($cleanPath, strlen('storage/'));
        }

        if ($bucket && !str_starts_with($cleanPath, trim($bucket, '/') . '/')) {
            $cleanPath = trim($bucket, '/') . '/' . $cleanPath;
        }

        return $cleanPath;
    }
}
