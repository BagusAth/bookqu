<?php

namespace Tests\Unit\Support;

use App\Support\ServiceArtwork;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ServiceArtworkTest extends TestCase
{
    #[DataProvider('names')]
    public function test_the_scene_follows_the_service_name_then_the_business_type(?string $name, ?string $business, string $scene): void
    {
        $this->assertSame($scene, ServiceArtwork::sceneFor($name, $business));
        $this->assertFileExists(public_path("images/layanan/{$scene}.svg"));
    }

    /** @return array<string, array{?string, ?string, string}> */
    public static function names(): array
    {
        return [
            'photo studio' => ['Studio Foto Basic (1 Jam)', null, 'foto'],
            'podcast room' => ['Studio Podcast 4 Orang', null, 'podcast'],
            'court' => ['Lapangan Badminton A', null, 'lapangan'],
            'business type decides an unclear name' => ['Paket Hemat', 'Salon Kecantikan', 'salon'],
            'unknown words' => ['Paket Hemat', null, 'ruang'],
            'no name' => [null, null, 'ruang'],
        ];
    }
}
