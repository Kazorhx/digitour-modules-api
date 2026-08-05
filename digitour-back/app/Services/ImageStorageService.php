<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class ImageStorageService
{
    protected static array $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp', 'avif'];

    public static function ensureDirectoryExists(string $directory): void
    {
        if (! Storage::disk('public')->exists($directory)) {
            Storage::disk('public')->makeDirectory($directory);
        }
    }

    public static function getExtension(UploadedFile $file): string
    {
        $extension = strtolower($file->getClientOriginalExtension());

        if (! in_array($extension, self::$allowedExtensions, true)) {
            $extension = strtolower($file->extension());
        }

        $extension = ltrim($extension, '.');

        // Normalizamos jpg y jpeg a una sola extensión para evitar conflictos de nombres
        return $extension === 'jpg' ? 'jpeg' : $extension;
    }

    public static function deleteExistingMainImage(string $basePath): void
    {
        foreach (self::$allowedExtensions as $extension) {
            $path = "{$basePath}/main.{$extension}";

            if (Storage::disk('public')->exists($path)) {
                Storage::disk('public')->delete($path);
            }
        }
    }

    public static function saveMainImage(string $basePath, UploadedFile $file): string
    {
        self::ensureDirectoryExists($basePath);
        self::deleteExistingMainImage($basePath);

        $extension = self::getExtension($file);
        $filename = "main.{$extension}";
        $path = "{$basePath}/{$filename}";

        Storage::disk('public')->putFileAs($basePath, $file, $filename);

        return $path;
    }

    public static function getMainImagePath(string $basePath): ?string
    {
        foreach (self::$allowedExtensions as $extension) {
            $path = "{$basePath}/main.{$extension}";

            if (Storage::disk('public')->exists($path)) {
                return $path;
            }
        }

        return null;
    }

    public static function getMainImageUrl(string $basePath): ?string
    {
        $path = self::getMainImagePath($basePath);

        if (! $path) {
            return null;
        }

        return asset("storage/{$path}");
    }

    public static function saveGalleryImages(string $basePath, array $files): array
    {
        self::ensureDirectoryExists($basePath);

        $savedPaths = [];

        foreach ($files as $file) {
            if (! $file instanceof UploadedFile) {
                continue;
            }

            $extension = self::getExtension($file);
            $filename = uniqid('img_', true) . ".{$extension}";

            Storage::disk('public')->putFileAs($basePath, $file, $filename);

            $savedPaths[] = "{$basePath}/{$filename}";
        }

        return $savedPaths;
    }

    public static function deleteFile(string $path): bool
    {
        if (! Storage::disk('public')->exists($path)) {
            return false;
        }

        return Storage::disk('public')->delete($path);
    }

    public static function listFiles(string $basePath): array
    {
        if (! Storage::disk('public')->exists($basePath)) {
            return [];
        }

        return Storage::disk('public')->files($basePath);
    }
}