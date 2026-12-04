<?php

namespace App\Support;

use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class PhotoUpload
{
    private const MAX_EDGE = 1920;

    private const MAX_PIXELS = 32_000_000;

    public function store(UploadedFile $file, string $directory, string $field = 'cover_image'): string
    {
        if (! function_exists('imagewebp')) {
            throw new RuntimeException('Photo uploads require PHP GD with WebP support.');
        }

        $source = $file->getPathname();
        $size = @getimagesize($source);
        $image = $size && $size[0] * $size[1] <= self::MAX_PIXELS
            ? $this->decode($source, $size[2])
            : false;

        if (! $image) {
            throw ValidationException::withMessages([
                $field => __('validation.image', ['attribute' => str_replace('_', ' ', $field)]),
            ]);
        }

        if ($size[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
            $orientation = (int) (@exif_read_data($source, 'IFD0')['Orientation'] ?? 1);
            $image = $this->orient($image, $orientation);
        }

        imagepalettetotruecolor($image);
        $width = imagesx($image);
        $height = imagesy($image);
        $scale = min(1, self::MAX_EDGE / max($width, $height));
        if ($scale < 1) {
            $image = imagescale($image, max(1, (int) round($width * $scale)), max(1, (int) round($height * $scale)));
            if ($image === false) {
                throw new RuntimeException('Unable to resize the photo.');
            }
        }
        imagesavealpha($image, true);

        ob_start();
        try {
            $encoded = imagewebp($image, null, 82);
            $bytes = ob_get_contents();
        } finally {
            ob_end_clean();
        }

        $path = $directory.'/'.Str::uuid().'.webp';
        if (! $encoded || ! $bytes || (getimagesizefromstring($bytes)[2] ?? null) !== IMAGETYPE_WEBP
            || ! Storage::disk('public')->put($path, $bytes)) {
            throw new RuntimeException('Unable to store the WebP photo.');
        }

        return $path;
    }

    private function decode(string $source, int $type): GdImage|false
    {
        return match ($type) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($source),
            IMAGETYPE_PNG => @imagecreatefrompng($source),
            IMAGETYPE_WEBP => @imagecreatefromwebp($source),
            default => false,
        };
    }

    private function orient(GdImage $image, int $orientation): GdImage
    {
        if (in_array($orientation, [2, 4, 5, 7], true)) {
            imageflip($image, $orientation === 4 ? IMG_FLIP_VERTICAL : IMG_FLIP_HORIZONTAL);
        }

        $angle = match ($orientation) {
            3 => 180,
            5, 8 => 90,
            6, 7 => -90,
            default => 0,
        };

        return $angle === 0 ? $image : (imagerotate($image, $angle, 0) ?: $image);
    }
}
