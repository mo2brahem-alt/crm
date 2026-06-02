<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

class PublicAssetStorage
{
    public static function store(UploadedFile $file, string $directory): string
    {
        $path = $file->store($directory, 'public');

        self::mirror($path);

        return $path;
    }

    public static function put(string $path, string $contents): void
    {
        Storage::disk('public')->put($path, $contents);
        self::mirror($path);
    }

    public static function delete(?string $path): void
    {
        if (! $path) {
            return;
        }

        Storage::disk('public')->delete($path);

        $publicPath = public_path('storage/'.$path);

        if (File::exists($publicPath)) {
            File::delete($publicPath);
        }
    }

    public static function mirror(?string $path): void
    {
        if (! $path || ! Storage::disk('public')->exists($path)) {
            return;
        }

        $publicStorageRoot = public_path('storage');
        $storagePublicRoot = storage_path('app/public');

        if (is_dir($publicStorageRoot) && realpath($publicStorageRoot) === realpath($storagePublicRoot)) {
            return;
        }

        $source = storage_path('app/public/'.$path);
        $target = public_path('storage/'.$path);
        $targetDirectory = dirname($target);

        if (! File::isDirectory($targetDirectory)) {
            File::ensureDirectoryExists($targetDirectory);
        }

        File::copy($source, $target);
    }
}
