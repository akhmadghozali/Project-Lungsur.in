<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class WebpImageService
{
    /**
     * Konversi berkas gambar yang diunggah (JPG/PNG/WEBP) ke format WEBP
     * secara otomatis, sekaligus mengecilkan dimensi berlebih agar hemat storage.
     */
    public static function storeAsWebp(
        UploadedFile $file,
        string $directory,
        string $disk = 'public',
        int $quality = 82,
        int $maxDimension = 1600
    ): string {
        $directory = trim($directory, '/');

        if (! function_exists('imagecreatefromstring') || ! function_exists('imagewebp')) {
            return $file->store($directory, $disk);
        }

        try {
            $raw = @file_get_contents($file->getRealPath());
            if ($raw === false || $raw === '') {
                return $file->store($directory, $disk);
            }

            $src = @imagecreatefromstring($raw);
            if ($src === false) {
                return $file->store($directory, $disk);
            }

            // Perbaiki orientasi EXIF pada JPEG dari kamera HP bila ekstensi exif tersedia
            if (function_exists('exif_read_data') && in_array(strtolower((string) $file->getMimeType()), ['image/jpeg', 'image/jpg'], true)) {
                $exif = @exif_read_data($file->getRealPath());
                $orientation = (int) ($exif['Orientation'] ?? 1);
                $rotated = match ($orientation) {
                    3 => @imagerotate($src, 180, 0),
                    6 => @imagerotate($src, -90, 0),
                    8 => @imagerotate($src, 90, 0),
                    default => false,
                };
                if ($rotated !== false) {
                    $src = $rotated;
                }
            }

            $origW = imagesx($src);
            $origH = imagesy($src);

            if ($origW <= 0 || $origH <= 0) {
                return $file->store($directory, $disk);
            }

            $ratio = min($maxDimension / $origW, $maxDimension / $origH, 1.0);
            $targetW = max(1, (int) round($origW * $ratio));
            $targetH = max(1, (int) round($origH * $ratio));

            $canvas = imagecreatetruecolor($targetW, $targetH);
            if ($canvas === false) {
                return $file->store($directory, $disk);
            }

            imagealphablending($canvas, false);
            imagesavealpha($canvas, true);
            $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
            imagefilledrectangle($canvas, 0, 0, $targetW, $targetH, $transparent);

            imagecopyresampled($canvas, $src, 0, 0, 0, 0, $targetW, $targetH, $origW, $origH);

            ob_start();
            $ok = @imagewebp($canvas, null, $quality);
            $webpBinary = ob_get_clean();

            if (! $ok || ! is_string($webpBinary) || $webpBinary === '') {
                return $file->store($directory, $disk);
            }

            $path = $directory . '/' . Str::ulid() . '.webp';
            Storage::disk($disk)->put($path, $webpBinary);

            return $path;
        } catch (\Throwable $e) {
            report($e);

            return $file->store($directory, $disk);
        }
    }
}
