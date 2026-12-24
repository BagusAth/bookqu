<?php

declare(strict_types=1);

namespace App\Support;

use GdImage;

/**
 * Makes an uploaded photo light enough for a phone: at most 1600 px on its longest side, compressed again. The
 * position data a camera stores in a photo goes with it. A picture that is already small, may move (GIF, animated
 * WebP) or cannot be read stays as it is.
 */
final class ImageShrinker
{
    public const int MAX_SIDE = 1600;

    /** Files below this size and within MAX_SIDE are left alone. */
    private const int SMALL_BYTES = 300 * 1024;

    private const int QUALITY = 82;

    /** @return array{contents: string, extension: string, mime: string, width: int, height: int}|null null when the original is the best version */
    public static function shrink(string $file): ?array
    {
        $info = function_exists('imagecreatetruecolor') ? @getimagesize($file) : false;
        $bytes = (string) @file_get_contents($file);
        if ($info === false || $bytes === '') {
            return null;
        }

        [$width, $height, $type] = $info;
        $isMoving = $type === IMAGETYPE_WEBP && str_contains(substr($bytes, 0, 64), 'ANIM');
        if (! in_array($type, [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true) || $isMoving
            || (max($width, $height) <= self::MAX_SIDE && strlen($bytes) <= self::SMALL_BYTES) || ! self::fitsInMemory($width, $height)) {
            return null;
        }

        $source = @imagecreatefromstring($bytes);
        if ($source === false) {
            return null;
        }

        $scale = min(1, self::MAX_SIDE / max($width, $height));
        [$newWidth, $newHeight] = [max(1, (int) round($width * $scale)), max(1, (int) round($height * $scale))];
        $image = imagecreatetruecolor($newWidth, $newHeight);
        imagealphablending($image, false);
        imagesavealpha($image, true);
        imagecopyresampled($image, $source, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
        unset($source);

        if ($type === IMAGETYPE_JPEG) {
            $image = self::upright($image, $file);
        }
        // A photo saved as PNG is many times larger than as JPEG; only a see-through picture needs PNG.
        $format = match (true) {
            $type === IMAGETYPE_WEBP => 'webp',
            $type === IMAGETYPE_PNG && self::isSeeThrough($image) => 'png',
            default => 'jpg',
        };
        ob_start();
        $isWritten = match ($format) {
            'webp' => imagewebp($image, null, self::QUALITY),
            'png' => imagepng($image, null, 9),
            default => imageinterlace($image, true) && imagejpeg($image, null, self::QUALITY),
        };
        $contents = (string) ob_get_clean();
        if (! $isWritten || $contents === '' || strlen($contents) >= strlen($bytes)) {
            return null;
        }

        return [
            'contents' => $contents,
            'extension' => $format,
            'mime' => $format === 'jpg' ? 'image/jpeg' : 'image/'.$format,
            'width' => imagesx($image),
            'height' => imagesy($image),
        ];
    }

    /** Phones store a photo as the sensor saw it, with a note which side is up; the note is lost on saving. */
    private static function upright(GdImage $image, string $file): GdImage
    {
        $exif = function_exists('exif_read_data') ? @exif_read_data($file) : false;
        $orientation = is_array($exif) ? (int) ($exif['Orientation'] ?? 1) : 1;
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

    /** Looks at a grid of points: enough for a logo or a cut-out, and quick. */
    private static function isSeeThrough(GdImage $image): bool
    {
        [$width, $height] = [imagesx($image), imagesy($image)];
        for ($x = 0; $x < $width; $x += max(1, intdiv($width, 100))) {
            for ($y = 0; $y < $height; $y += max(1, intdiv($height, 100))) {
                if (((imagecolorat($image, $x, $y) >> 24) & 0x7F) > 0) {
                    return true;
                }
            }
        }

        return false;
    }

    /** A very large photo would end the request; it is then stored as it came. */
    private static function fitsInMemory(int $width, int $height): bool
    {
        $limit = ini_parse_quantity((string) ini_get('memory_limit'));

        return $limit <= 0 || $width * $height * 5 + self::MAX_SIDE ** 2 * 10 < $limit - memory_get_usage(true);
    }
}
