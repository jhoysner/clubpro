<?php

namespace App\Services;

use App\Models\Tenant;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ImageUploader
{
    public function upload(Tenant $tenant, UploadedFile $file, string $folder, int $maxWidth = 1200): string
    {
        $disk = config('filesystems.default', 'public');
        $prefix = trim($tenant->slug, '/').'/'.trim($folder, '/');

        // Intenta convertir y redimensionar a WebP con GD
        $raw = @file_get_contents($file->getRealPath());
        if ($raw !== false && function_exists('imagecreatefromstring') && function_exists('imagewebp')) {
            $img = @imagecreatefromstring($raw);
            if ($img !== false) {
                $width = imagesx($img);
                $height = imagesy($img);

                if ($width > $maxWidth && $width > 0) {
                    $newWidth = $maxWidth;
                    $newHeight = (int) round($height * ($maxWidth / $width));
                    $resized = imagecreatetruecolor($newWidth, $newHeight);
                    imagealphablending($resized, false);
                    imagesavealpha($resized, true);
                    imagecopyresampled($resized, $img, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
                    imagedestroy($img);
                    $img = $resized;
                }

                ob_start();
                imagewebp($img, null, 82);
                $webpData = ob_get_clean();
                imagedestroy($img);

                if ($webpData !== false && $webpData !== '') {
                    $path = $prefix.'/'.Str::uuid().'.webp';
                    Storage::disk($disk)->put($path, $webpData);

                    return $path;
                }
            }
        }

        // Fallback seguro si GD no puede procesar el formato
        $ext = $file->getClientOriginalExtension() ?: 'jpg';
        $path = $prefix.'/'.Str::uuid().'.'.$ext;
        Storage::disk($disk)->putFileAs($prefix, $file, basename($path));

        return $path;
    }

    public function delete(?string $path): void
    {
        if (! $path) {
            return;
        }

        $disk = config('filesystems.default', 'public');
        if (Storage::disk($disk)->exists($path)) {
            Storage::disk($disk)->delete($path);
        }
    }

    public static function url(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        $disk = config('filesystems.default', 'public');

        return Storage::disk($disk)->url($path);
    }
}
