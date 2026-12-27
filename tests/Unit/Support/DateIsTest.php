<?php

declare(strict_types=1);

namespace Tests\Unit\Support;

use App\Support\DateIs;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

final class DateIsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::create('date_is_rows', function (Blueprint $table): void {
            $table->temporary();
            $table->id();
            $table->dateTime('moment');
        });
        foreach (['2026-02-27 23:59:59', '2026-02-28 00:00:00', '2026-02-28 23:59:59', '2026-03-01 00:00:00'] as $moment) {
            DB::table('date_is_rows')->insert(['moment' => $moment]);
        }
    }

    public function test_whole_days_match_the_same_rows_as_a_date_comparison(): void
    {
        $ids = fn (\Closure $condition): array => DB::table('date_is_rows')->where($condition)->orderBy('id')->pluck('id')->all();

        $this->assertSame([2, 3], $ids(DateIs::on('moment', '2026-02-28')));
        $this->assertSame([2, 3, 4], $ids(DateIs::from('moment', '2026-02-28')));
        $this->assertSame([1, 2, 3], $ids(DateIs::until('moment', '2026-02-28')));
        $this->assertSame([4], $ids(DateIs::after('moment', '2026-02-28')));
        $this->assertSame([1], $ids(DateIs::before('moment', now()->setDate(2026, 2, 28))));
        $this->assertSame([1, 2, 3], $ids(DateIs::between('moment', '2026-02-27', '2026-02-28')));
        $this->assertSame([], $ids(DateIs::on('moment', 'bukan tanggal')));
    }
}
