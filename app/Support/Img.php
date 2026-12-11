<?php

namespace App\Support;

/**
 * Right-sized image URLs. Hotlinked Unsplash photos are resized by their CDN via the
 * w/q query params, so a 380px card never downloads a 2000px photo. Local uploads are
 * already stored as WebP (large + thumbnail) by ImageProcessor and pass through as-is.
 */
final class Img
{
    public static function url(?string $src, int $width, int $quality = 72): ?string
    {
        if (! $src || ! str_contains($src, 'images.unsplash.com')) {
            return $src;
        }
        $parts = parse_url($src);
        parse_str($parts['query'] ?? '', $q);
        $q = array_merge($q, ['auto' => 'format', 'fit' => 'crop', 'w' => $width, 'q' => $quality]);

        return $parts['scheme'].'://'.$parts['host'].$parts['path'].'?'.http_build_query($q);
    }

    /** srcset for responsive <img>; empty for local files (they have one fixed size). */
    public static function srcset(?string $src, array $widths = [640, 960, 1280, 1920], int $quality = 72): string
    {
        if (! $src || ! str_contains($src, 'images.unsplash.com')) {
            return '';
        }

        return collect($widths)->map(fn ($w) => self::url($src, $w, $quality).' '.$w.'w')->implode(', ');
    }
}
