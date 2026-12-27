<?php

declare(strict_types=1);

namespace Tests\Feature\Owner;

use App\Actions\Booking\ListOwnerBookings;
use App\Actions\Report\GetReportRevenue;
use App\Actions\Subscription\CreateTrialSubscription;
use App\Domain\Booking\BookingRules;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\RefundRequest;
use App\Models\Schedule;
use App\Models\Service;
use App\Models\Tenant;
use App\Models\User;
use App\Support\ReportPeriod;
use App\Support\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** The queries rewritten for large businesses keep their results and stay few (BQ-199). */
final class OwnerPageQueriesTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private Service $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2026-11-20 10:30:00', 'Asia/Jakarta'));
        $this->tenant = Tenant::factory()->create();
        app(CreateTrialSubscription::class)->execute($this->tenant);
        $this->service = Service::factory()->create(['idtenant' => $this->tenant->id]);
        app(TenantContext::class)->setTenantId($this->tenant->id);
    }

    /** @param array<string, mixed> $attributes */
    private function book(string $date, string $start, string $end, array $attributes = [], ?Service $service = null): Booking
    {
        $service ??= $this->service;
        $slot = Schedule::factory()->create(['idtenant' => $service->idtenant, 'idlayanan' => $service->id, 'tanggal' => $date, 'jam_mulai' => $start, 'jam_selesai' => $end]);

        return Booking::factory()->create(['idtenant' => $service->idtenant, 'idlayanan' => $service->id, 'idschedule' => $slot->id,
            'tanggalbooking' => $date, 'jam' => $start, 'status' => 'paid', ...$attributes]);
    }

    public function test_action_tab_lists_each_reason_once_and_only_for_this_business(): void
    {
        $yesterday = $this->book('2026-11-19', '09:00:00', '10:00:00');
        $endedToday = $this->book('2026-11-20', '09:00:00', '10:00:00');
        $this->book('2026-11-20', '10:00:00', '11:00:00');
        $this->book('2026-11-20', '22:00:00', '02:00:00');
        $this->book('2026-11-19', '11:00:00', '12:00:00', ['status' => 'completed']);
        $payment = Payment::factory()->create(['idtenant' => $this->tenant->id, 'tipe' => 'booking', 'status' => 'sukses']);
        $refund = $this->book('2026-11-25', '09:00:00', '10:00:00', ['idpayment' => $payment->id]);
        RefundRequest::create(['idtenant' => $this->tenant->id, 'idpayment' => $payment->id, 'booking_id' => $refund->id, 'status' => 'open', 'reason' => 'Sakit',
            'bank_nama' => 'BCA', 'nomor_rekening' => '123', 'nama_pemilik_rekening' => 'Uji']);
        DB::table('booking_cancellation_requests')->insert(['idtenant' => $this->tenant->id, 'booking_id' => $yesterday->id,
            'requested_by' => $this->tenant->iduser, 'reason' => 'Salah jam', 'status' => 'pending', 'created_at' => now()]);
        $other = Tenant::factory()->create();
        $this->book('2026-11-19', '09:00:00', '10:00:00', [], Service::factory()->create(['idtenant' => $other->id]));

        $list = app(ListOwnerBookings::class);
        $rows = $list->withActionReasons($list->tab($list->query($this->tenant, []), $this->tenant, 'action', true), $this->tenant, true)->get()->keyBy('id');

        $this->assertEqualsCanonicalizing([$yesterday->id, $endedToday->id, $refund->id], $rows->keys()->all());
        $this->assertSame(['Permintaan pembatalan dari Kasir', 'Sesi berakhir, hasil belum ditandai'], $list->reasons($rows[$yesterday->id]));
        $this->assertSame(['Permintaan refund menunggu keputusan'], $list->reasons($rows[$refund->id]));
        $this->assertSame(2, $list->tab($list->query($this->tenant, []), $this->tenant, 'action', false)->count());
        $this->assertSame(0, $list->tab($list->query(null, []), null, 'action', true)->count());
    }

    public function test_revenue_per_service_counts_a_payment_with_several_slots_once(): void
    {
        $payment = Payment::factory()->create(['idtenant' => $this->tenant->id, 'tipe' => 'booking', 'status' => 'sukses', 'jumlah' => 300000]);
        $this->book('2026-11-21', '09:00:00', '10:00:00', ['idpayment' => $payment->id]);
        $this->book('2026-11-21', '10:00:00', '11:00:00', ['idpayment' => $payment->id]);
        $period = ReportPeriod::fromQuery([]);

        $report = app(GetReportRevenue::class);
        $this->assertSame([300000.0], array_column($report->execute((int) $this->tenant->id, $period)['perService'], 'gross'));
        $this->assertSame([0 => 300000.0], $report->netPerStaff((int) $this->tenant->id, $period));
        $this->assertSame([2], array_column([...$report->paymentRows($this->tenant, $period)], 'slots'));
    }

    public function test_unit_overlap_ignores_nothing_of_this_business(): void
    {
        $first = $this->book('2026-11-21', '09:00:00', '11:00:00');
        $second = $this->book('2026-11-21', '10:00:00', '12:00:00');

        $this->assertSame([[$first->id, $second->id]], BookingRules::unitOverlaps((int) $this->tenant->id, [(int) $this->service->id]));
    }

    /** @return array<string, array{string}> */
    public static function pages(): array
    {
        return ['dashboard' => ['owner.dashboard'], 'bookings' => ['owner.bookings'], 'customers' => ['owner.customers'], 'payments' => ['owner.payments']];
    }

    #[DataProvider('pages')]
    public function test_a_page_reads_the_membership_once(string $route): void
    {
        $this->actingAs(User::findOrFail($this->tenant->iduser));
        $reads = 0;
        DB::listen(function ($query) use (&$reads): void {
            $reads += (int) (str_contains($query->sql, 'tenant_members') && str_contains($query->sql, 'accepted_at') && str_contains($query->sql, 'limit 2'));
        });

        $this->get(route($route))->assertOk();
        $this->assertSame(1, $reads);

        $this->get(route($route))->assertOk();
        $this->assertSame(2, $reads, 'The next page reads it again, so a changed role counts at once.');
    }
}
