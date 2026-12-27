<?php

declare(strict_types=1);

namespace Tests\Unit\Support;

use App\Support\ImageShrinker;
use GdImage;
use PHPUnit\Framework\TestCase;

/** FR-ASSET-005: a large photo is made light before customers load it. */
class ImageShrinkerTest extends TestCase
{
    private string $file;

    protected function setUp(): void
    {
        parent::setUp();
        $this->file = (string) tempnam(sys_get_temp_dir(), 'img');
    }

    protected function tearDown(): void
    {
        @unlink($this->file);
        parent::tearDown();
    }

    public function test_a_large_photo_fits_1600_pixels_and_keeps_its_shape(): void
    {
        imagejpeg($this->noise(2400, 1200), $this->file, 95);

        $small = ImageShrinker::shrink($this->file);

        $this->assertNotNull($small);
        $this->assertSame([1600, 800, 'jpg', 'image/jpeg'], [$small['width'], $small['height'], $small['extension'], $small['mime']]);
        $this->assertLessThan((int) filesize($this->file), strlen($small['contents']));
        $size = getimagesizefromstring($small['contents']);
        $this->assertSame([1600, 800], [$size[0] ?? 0, $size[1] ?? 0]);
    }

    public function test_a_photo_taken_upright_stays_upright(): void
    {
        imagejpeg($this->noise(2000, 1000), $this->file, 90);
        $bytes = (string) file_get_contents($this->file);
        // The note a phone adds: orientation 6, turn a quarter clockwise.
        $exif = "Exif\0\0MM\0*\0\0\0\x08\0\x01\x01\x12\0\x03\0\0\0\x01\0\x06\0\0\0\0\0\0";
        file_put_contents($this->file, substr($bytes, 0, 2)."\xFF\xE1".pack('n', strlen($exif) + 2).$exif.substr($bytes, 2));

        $small = ImageShrinker::shrink($this->file);

        $this->assertSame([800, 1600], [$small['width'] ?? 0, $small['height'] ?? 0]);
        $this->assertStringNotContainsString('Exif', $small['contents'] ?? 'Exif');
    }

    public function test_a_see_through_picture_stays_png_and_a_photo_saved_as_png_becomes_jpeg(): void
    {
        $logo = $this->photo();
        imagealphablending($logo, false);
        imagesavealpha($logo, true);
        imagefilledrectangle($logo, 0, 0, 1600, 1600, (int) imagecolorallocatealpha($logo, 0, 0, 0, 127));
        imagepng($logo, $this->file);
        $small = ImageShrinker::shrink($this->file);
        $this->assertSame('png', $small['extension'] ?? null);
        $corner = imagecolorat(imagecreatefromstring($small['contents'] ?? '') ?: $logo, 5, 5);
        $this->assertSame(127, ($corner >> 24) & 0x7F);

        imagepng($this->photo(), $this->file);
        $this->assertSame('jpg', ImageShrinker::shrink($this->file)['extension'] ?? null);
    }

    public function test_small_moving_and_broken_files_stay_as_they_are(): void
    {
        imagejpeg($this->noise(200, 100), $this->file);
        $this->assertNull(ImageShrinker::shrink($this->file));

        imagegif($this->noise(1800, 900), $this->file);
        $this->assertNull(ImageShrinker::shrink($this->file));

        file_put_contents($this->file, 'bukan gambar');
        $this->assertNull(ImageShrinker::shrink($this->file));
    }

    /** Soft colour changes, as in a camera photo. */
    private function photo(): GdImage
    {
        return imagescale($this->noise(400, 200), 3200, 1600, IMG_BICUBIC) ?: $this->noise(3200, 1600);
    }

    private function noise(int $width, int $height): GdImage
    {
        $image = imagecreatetruecolor($width, $height);
        mt_srand(7);
        for ($i = 0; $i < 6000; $i++) {
            imagefilledellipse($image, mt_rand(0, $width), mt_rand(0, $height), mt_rand(4, 60), mt_rand(4, 60), mt_rand(0, 0xFFFFFF));
        }

        return $image;
    }
}
