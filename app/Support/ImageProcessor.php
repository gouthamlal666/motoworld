<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Turns an uploaded photo into web-ready WebP files with GD: a large version
 * (max 2000px) and a grid thumbnail (max 720px), respecting camera EXIF rotation.
 * Phone photos are often 5–10MB; the large WebP is typically 200–400KB.
 */
final class ImageProcessor
{
    /** @return array{path:string, thumb_path:string, width:int, height:int} */
    public static function store(UploadedFile $file, string $dir, int $large = 2000, int $thumb = 720): array
    {
        return self::storeFromPath($file->getRealPath(), $dir, $large, $thumb);
    }

    /** Same as store(), for a file already on disk (used to optimise old uploads). */
    public static function storeFromPath(string $file, string $dir, int $large = 2000, int $thumb = 720): array
    {
        $src = self::load($file);
        $src = self::orient($src, $file);

        $name = $dir.'/'.now()->format('Y/m').'/'.Str::random(32);
        [$path, $w, $h] = self::save($src, $name.'.webp', $large, 82);
        [$thumbPath] = self::save($src, $name.'-sm.webp', $thumb, 78);
        imagedestroy($src);

        return ['path' => $path, 'thumb_path' => $thumbPath, 'width' => $w, 'height' => $h];
    }

    private static function load(string $file): \GdImage
    {
        $img = @imagecreatefromstring((string) file_get_contents($file));
        if (! $img) {
            throw new RuntimeException('Unsupported image file.');
        }
        imagepalettetotruecolor($img);
        imagealphablending($img, true);
        imagesavealpha($img, true);

        return $img;
    }

    private static function orient(\GdImage $img, string $file): \GdImage
    {
        $exif = function_exists('exif_read_data') ? @exif_read_data($file) : false;
        $angle = match ((int) ($exif['Orientation'] ?? 1)) {
            3 => 180, 6 => -90, 8 => 90, default => 0
        };

        return $angle ? (imagerotate($img, $angle, 0) ?: $img) : $img;
    }

    /** @return array{0:string,1:int,2:int} */
    private static function save(\GdImage $src, string $path, int $max, int $quality): array
    {
        [$w, $h] = [imagesx($src), imagesy($src)];
        $scale = min(1, $max / max($w, $h));
        [$nw, $nh] = [max(1, (int) round($w * $scale)), max(1, (int) round($h * $scale))];

        $out = $src;
        if ($scale < 1) {
            $out = imagecreatetruecolor($nw, $nh);
            imagealphablending($out, false);
            imagesavealpha($out, true);
            imagecopyresampled($out, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
        }

        ob_start();
        imagewebp($out, null, $quality);
        Storage::disk('public')->put($path, ob_get_clean());
        if ($out !== $src) {
            imagedestroy($out);
        }

        return [$path, $nw, $nh];
    }
}
