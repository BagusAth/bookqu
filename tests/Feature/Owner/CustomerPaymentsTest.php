<?php

declare(strict_types=1);

namespace Tests\Feature\Owner;

use App\Models\Booking;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\Schedule;
use App\Models\Service;
use App\Models\Tenant;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\GivesPlan;
use Tests\TestCase;

/** The Transaksi tab (owner-portal.md §8.12): totals are aggregates over the filters, days keep their real total. */
class CustomerPaymentsTest extends TestCase
{
    use GivesPlan, RefreshDatabase;

    private User $owner;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-11-20 14:00:00', 'Asia/Jakarta'));
        $this->owner = User::factory()->create(['role' => 'owner', 'email_verified_at' => now()]);
        $this->tenant = Tenant::factory()->create(['iduser' => $this->owner->id]);
        $this->givePlan($this->tenant);
    }

    private function payment(string $when, int $amount, string $method = 'qris', string $status = 'sukses', ?Tenant $tenant = null): Payment
    {
        return Payment::factory()->create([
            'idtenant' => ($tenant ?? $this->tenant)->id, 'jumlah' => $amount, 'metode' => $method, 'status' => $status, 'created_at' => Carbon::parse($when, 'Asia/Jakarta'),
        ]);
    }

    /** @param array<string, string> $filters */
    private function tab(array $filters = []): TestResponse
    {
        return $this->actingAs($this->owner)->get(route('owner.payments', ['tab' => 'transaksi'] + $filters))->assertOk();
    }

    public function test_a_day_with_many_payments_keeps_its_whole_total_and_links_to_the_rest(): void
    {
        foreach (range(1, 25) as $number) {
            $this->payment('2026-11-19 10:00:00', 10000);
        }
        $this->payment('2026-11-18 10:00:00', 70000);

        $days = $this->tab()->assertSee('Tampilkan 19 lainnya')->viewData('transactionDays');

        $this->assertSame(['Kemarin', 'Rabu'], $days->pluck('title')->all());
        $this->assertSame(['Rp250.000', '25 pembayaran', 6, 19], [$days[0]['amount'], $days[0]['summary'], $days[0]['rows']->count(), $days[0]['more']]);
        $this->assertSame(0, $days[1]['more']);

        $this->get($days[0]['href'].'&page=2')->assertOk()->assertDontSee('lainnya<', false)->assertSee('Rp250.000')
            ->assertViewHas('transactionDays', fn ($opened): bool => $opened->count() === 1 && $opened[0]['rows']->count() === 5);
    }

    public function test_the_band_splits_paid_money_by_method_and_follows_search_and_dates_but_not_the_status(): void
    {
        $this->payment('2026-11-19 10:00:00', 30000, 'transfer_bank');
        $this->payment('2026-11-19 11:00:00', 20000, 'transfer');
        $this->payment('2026-11-19 12:00:00', 40000, 'qris');
        $this->payment('2026-11-19 13:00:00', 99000, 'midtrans', 'pending');
        $this->payment('2026-10-01 13:00:00', 500000, 'cash');

        $totals = $this->tab(['from' => '2026-11-01', 'to' => '2026-11-30', 'status' => 'pending'])->viewData('transactionTotals');

        $this->assertSame('Rp90.000', $totals['paid']);
        $this->assertSame(['sukses' => 3, 'pending' => 1, 'gagal' => 0], $totals['counts']);
        $this->assertSame([['Transfer bank', 2, 'Rp50.000'], ['QRIS', 1, 'Rp40.000']], array_map(fn (array $method): array => [$method['label'], $method['count'], $method['amount']], $totals['methods']));
    }

    public function test_more_than_four_methods_share_the_last_place_without_losing_money(): void
    {
        foreach (['qris' => 50000, 'cash' => 40000, 'transfer_bank' => 30000, 'ewallet' => 20000, 'kartu_kredit' => 10000] as $method => $amount) {
            $this->payment('2026-11-19 10:00:00', $amount, $method);
        }

        $methods = $this->tab()->viewData('transactionTotals')['methods'];

        $this->assertSame(['QRIS', 'Tunai', 'Transfer bank', 'Cara lain'], array_column($methods, 'label'));
        $this->assertSame([2, 'Rp30.000'], [$methods[3]['count'], $methods[3]['amount']]);
        $this->assertEqualsWithDelta(100.0, array_sum(array_column($methods, 'share')), 0.1);
    }

    public function test_an_unpaid_day_shows_what_was_asked_and_never_counts_as_money_received(): void
    {
        $this->payment('2026-11-19 10:00:00', 80000, 'midtrans', 'gagal');

        $page = $this->tab()->assertSee('Belum ada pembayaran yang masuk');

        $this->assertSame('Rp0', $page->viewData('transactionTotals')['paid']);
        $this->assertSame([false, '1 tidak jadi'], [$page->viewData('transactionDays')[0]['isPaid'], $page->viewData('transactionDays')[0]['summary']]);
    }

    public function test_totals_and_refunds_never_include_another_business(): void
    {
        $other = Tenant::factory()->create();
        $foreign = $this->payment('2026-11-19 10:00:00', 900000, tenant: $other);
        Refund::create(['payment_id' => $foreign->id, 'jumlah' => 900000, 'status' => 'pending', 'alasan' => 'Batal']);
        $this->payment('2026-11-19 10:00:00', 10000);

        $page = $this->tab();

        $this->assertSame(['Rp10.000', null], [$page->viewData('transactionTotals')['paid'], $page->viewData('transactionTotals')['refunded']]);
        $this->assertSame('Rp10.000', $page->viewData('transactionDays')[0]['amount']);
    }

    public function test_unreadable_filters_fall_back_to_everything(): void
    {
        $this->payment('2026-11-19 10:00:00', 10000);

        $this->assertSame(['search' => '', 'status' => '', 'from' => null, 'to' => null], $this->tab(['status' => 'apa', 'from' => '2026-02-31', 'to' => 'besok'])->viewData('transactionFilters'));
        $this->tab(['search' => 'tidak-ada'])->assertSee('Tidak ada transaksi yang cocok');
    }

    public function test_dates_the_wrong_way_round_are_refused_with_a_message_and_choose_nothing(): void
    {
        $this->payment('2026-11-19 10:00:00', 10000);

        $page = $this->tab(['from' => '2026-11-28', 'to' => '2026-11-01'])->assertSee('Tanggal akhir harus sesudah tanggal awal.');

        $this->assertSame([null, null], [$page->viewData('transactionFilters')['from'], $page->viewData('transactionFilters')['to']]);
        $this->assertSame(['from' => '2026-11-28', 'to' => '2026-11-01', 'reversed' => true], $page->viewData('transactionDates'));
        $this->assertSame('Rp10.000', $page->viewData('transactionTotals')['paid']);
        $this->assertFalse($this->tab(['from' => '2026-11-19', 'to' => '2026-11-19'])->viewData('transactionDates')['reversed']);
    }

    public function test_more_rows_and_days_do_not_add_queries(): void
    {
        $count = function (): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->tab();

            return count(DB::getQueryLog());
        };
        $service = Service::factory()->create(['idtenant' => $this->tenant->id]);
        $schedule = Schedule::factory()->create(['idtenant' => $this->tenant->id, 'idlayanan' => $service->id]);
        $book = fn (Payment $payment) => Booking::factory()->create(['idtenant' => $this->tenant->id, 'idlayanan' => $service->id, 'idschedule' => $schedule->id, 'idpayment' => $payment->id, 'status' => 'cancelled']);
        $book($this->payment('2026-11-19 10:00:00', 10000));
        $count();
        $few = $count();

        foreach (range(1, 12) as $day) {
            $book($this->payment('2026-11-'.str_pad((string) $day, 2, '0', STR_PAD_LEFT).' 10:00:00', 10000));
        }

        $this->assertSame($few, $count());
    }
}
