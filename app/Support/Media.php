<?php

namespace App\Support;

class Media
{
    public static function url(string $path): string
    {
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        return asset(ltrim($path, '/'));
    }

    public static function absoluteUrl(string $path): string
    {
        $url = static::url($path);

        if (str_starts_with($url, 'http://') || str_starts_with($url, 'https://')) {
            return $url;
        }

        return url($url);
    }

    /**
     * Prefer WebP sibling when the file exists (same path with .webp extension).
     */
    public static function bestSource(string $path): string
    {
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        $normalized = ltrim($path, '/');
        $webp = preg_replace('/\.(jpe?g|png)$/i', '.webp', $normalized);

        if ($webp && $webp !== $normalized && is_file(public_path($webp))) {
            return $webp;
        }

        return $normalized;
    }

    public static function hasWebp(string $path): bool
    {
        $best = static::bestSource($path);

        return str_ends_with(strtolower($best), '.webp');
    }
}
