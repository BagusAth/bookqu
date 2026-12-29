<?php

declare(strict_types=1);

namespace Tests\Unit\Domain;

use App\Models\Voucher;
use Carbon\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** BQ-216 (D-047): a refused promo code says why. */
class VoucherRefusalTest extends TestCase
{
    /** @return array<string, array{array<string, mixed>, ?string}> */
    public static function codes(): array
    {
        return [
            'usable' => [[], null],
            'switched off' => [['is_active' => false], 'Kode promo ini sudah tidak aktif.'],
            'not yet' => [['start_date' => '2027-01-02'], 'Kode promo ini baru berlaku mulai 2 Januari 2027.'],
            'over' => [['end_date' => '2026-12-28'], 'Masa berlaku kode promo ini sudah habis.'],
            'too small an order' => [['min_spending' => 150000], 'Belanja minimal Rp150.000. Kurang Rp50.000 lagi.'],
            'another service' => [['applicable_services' => '7,8'], 'Kode promo ini tidak berlaku untuk layanan yang Anda pilih.'],
        ];
    }

    /** @param array<string, mixed> $attributes */
    #[DataProvider('codes')]
    public function test_the_reason_names_what_is_wrong(array $attributes, ?string $reason): void
    {
        $this->travelTo(Carbon::parse('2026-12-29 09:00:00', 'Asia/Jakarta'));
        $voucher = (new Voucher)->forceFill($attributes + ['is_active' => true]);

        $this->assertSame($reason, $voucher->refusalFor(100000, 5));
        $this->assertSame($reason === null, $voucher->isValid(100000, 5));
    }
}
