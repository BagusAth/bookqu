<?php

declare(strict_types=1);

namespace Tests\Feature\Booking;

use App\Actions\Booking\RescheduleBooking;
use App\Actions\CustomerAccess\ResolveCustomerAccess;
use App\Mail\BookingReminderMail;
use App\Models\Booking;
use App\Models\CustomerAccessDelivery;
use App\Models\Payment;
use App\Models\RefundRequest;
use App\Models\Schedule;
use App\Models\Service;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Tests\TestCase;

/** BQ-207 (D-039): one reminder email to the customer, the day before a paid session. */
class SessionReminderTest extends TestCase
{
    use RefreshDatabase;

    private const TOMORROW = '2026-12-30';

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();
        config(['mail.default' => 'array']);
        Mail::fake();
        $this->travelTo(Carbon::parse('2026-12-29 09:00:00', 'Asia/Jakarta'));
        $this->tenant = $this->business('Studio Rani');
    }

    public function test_one_mail_per_payment_lists_every_session_of_tomorrow_with_a_working_link(): void
    {
        $payment = $this->paidFor($this->tenant, [[self::TOMORROW, '10:00:00'], [self::TOMORROW, '11:00:00'], ['2027-01-06', '10:00:00']]);

        $this->remind();

        Mail::assertSentCount(1);
        $mail = Mail::sent(BookingReminderMail::class)->sole();
        $this->assertTrue($mail->hasTo('pelanggan@example.com'));
        $mail->assertHasSubject('Pengingat reservasi besok — Studio Rani');
        $html = $mail->render();
        foreach (['Studio Rani', 'Foto Keluarga', 'Rabu, 30 Des 2026', '10.00 – 11.00 WIB', '11.00 – 12.00 WIB', 'Jalan Melati 5', '081200001111', 'halo@studio.example'] as $text) {
            $this->assertStringContainsString($text, $html);
        }
        $this->assertStringNotContainsString('6 Jan 2027', $html);
        $this->assertStringNotContainsString('Total', $html);

        $access = app(ResolveCustomerAccess::class)->credential((string) parse_url($mail->manageUrl, PHP_URL_FRAGMENT));
        $this->assertSame((int) $payment->id, (int) $access->payment?->id);
    }

    public function test_a_customer_is_reminded_once_however_often_the_command_runs(): void
    {
        $this->paidFor($this->tenant, [[self::TOMORROW, '10:00:00']]);

        $this->remind();
        $this->remind();
        $this->travel(3)->hours();
        $this->remind();

        Mail::assertSentCount(1);
    }

    public function test_a_booking_without_a_payment_is_reminded_too_and_an_ended_subscription_changes_nothing(): void
    {
        $this->paidFor($this->tenant, [[self::TOMORROW, '10:00:00']], ['idpayment' => null]);
        app(TenantContext::class)->run($this->tenant->id, fn () => Subscription::query()->delete());

        $this->remind();

        Mail::assertSent(BookingReminderMail::class, 1);
    }

    public function test_only_paid_bookings_with_a_customer_email_and_a_session_tomorrow_are_reminded(): void
    {
        foreach (['pending', 'cancelled', 'completed', 'no_show'] as $status) {
            $this->paidFor($this->tenant, [[self::TOMORROW, '10:00:00']], ['status' => $status]);
        }
        $this->paidFor($this->tenant, [['2026-12-29', '15:00:00'], ['2026-12-31', '10:00:00']]);
        // A booking recorded without an address has a payment that carries the address of the business.
        $this->paidFor($this->tenant, [[self::TOMORROW, '10:00:00']], ['email' => null]);

        $this->remind();

        Mail::assertNothingSent();
        $this->assertDatabaseCount('sent_notices', 0);
    }

    public function test_a_recent_booking_needs_no_reminder(): void
    {
        $this->travelTo(Carbon::parse('2026-12-29 12:00:00', 'Asia/Jakarta'));
        // Less than 24 hours ahead, and more than 24 hours ahead but after the first run of the day.
        $this->paidFor($this->tenant, [[self::TOMORROW, '08:00:00']], ['created_at' => '2026-12-29 08:30:00']);
        $this->paidFor($this->tenant, [[self::TOMORROW, '20:00:00']], ['created_at' => '2026-12-29 11:00:00']);

        $this->remind();

        Mail::assertNothingSent();
    }

    public function test_a_moved_booking_is_reminded_for_its_new_day(): void
    {
        $payment = $this->paidFor($this->tenant, [[self::TOMORROW, '10:00:00']]);
        $this->remind();
        $booking = $this->bookingOf($payment);
        $slot = Schedule::factory()->create(['idtenant' => $this->tenant->id, 'idlayanan' => $booking->idlayanan, 'tanggal' => '2027-01-02', 'jam_mulai' => '13:00:00']);

        $moved = app(TenantContext::class)->run($this->tenant->id, fn () => app(RescheduleBooking::class)->execute($booking, $slot->id, 'owner'));
        $this->assertTrue($moved['success'], json_encode($moved));
        $this->travelTo(Carbon::parse('2027-01-01 09:00:00', 'Asia/Jakarta'));
        $this->remind();

        $mails = Mail::sent(BookingReminderMail::class);
        $this->assertCount(2, $mails);
        $this->assertStringContainsString('Sabtu, 2 Jan 2027', $mails->last()->render());
        // The receipt of the past day is no longer needed.
        $this->assertSame(['2027-01-02:payment-'.$payment->id], DB::table('sent_notices')->pluck('reference')->all());
    }

    public function test_an_undecided_refund_request_holds_the_reminder_back(): void
    {
        $payment = $this->paidFor($this->tenant, [[self::TOMORROW, '10:00:00']]);
        $request = RefundRequest::create([
            'idtenant' => $this->tenant->id, 'idpayment' => $payment->id, 'booking_id' => $this->bookingOf($payment)->id, 'reason' => 'Batal',
            'bank_nama' => 'BCA', 'nomor_rekening' => '123', 'nama_pemilik_rekening' => 'Rani', 'status' => 'open',
        ]);
        $this->remind();
        Mail::assertNothingSent();

        $request->update(['status' => 'rejected']);
        $this->remind();
        Mail::assertSent(BookingReminderMail::class, 1);
    }

    public function test_a_reminder_still_in_the_queue_is_dropped_when_the_booking_is_cancelled(): void
    {
        config(['queue.default' => 'database']);
        $payment = $this->paidFor($this->tenant, [[self::TOMORROW, '10:00:00']]);
        $this->remind();
        $this->assertDatabaseCount('jobs', 1);
        $this->bookingOf($payment)->update(['status' => 'cancelled']);

        app(TenantContext::class)->clear();
        $this->artisan('queue:work', ['connection' => 'database', '--stop-when-empty' => true]);

        Mail::assertNothingSent();
        $this->assertDatabaseCount('customer_access_grants', 0);
    }

    public function test_a_dry_run_counts_without_claiming_or_sending(): void
    {
        $this->paidFor($this->tenant, [[self::TOMORROW, '10:00:00'], [self::TOMORROW, '11:00:00']]);

        $this->artisan('bookings:remind-tomorrow --dry-run')
            ->expectsOutput('Bisnis '.$this->tenant->id.': 1')->expectsOutput('Pengingat yang akan dikirim: 1.')->assertSuccessful();

        Mail::assertNothingSent();
        $this->assertDatabaseCount('sent_notices', 0);
        $this->assertDatabaseCount('customer_access_deliveries', 0);
    }

    public function test_a_failing_business_does_not_stop_the_next_one_and_is_tried_again(): void
    {
        Exceptions::fake();
        $healthy = $this->business('Studio Sehat');
        $this->paidFor($this->tenant, [[self::TOMORROW, '10:00:00']]);
        $this->paidFor($healthy, [[self::TOMORROW, '10:00:00']], ['email' => 'sehat@example.com']);
        $broken = true;
        Event::listen('eloquent.creating: '.CustomerAccessDelivery::class, function (CustomerAccessDelivery $delivery) use (&$broken): void {
            throw_if($broken && (int) $delivery->idtenant === $this->tenant->id, new RuntimeException('Broken business.'));
        });

        $this->remind();

        Exceptions::assertReported(RuntimeException::class);
        $mail = Mail::sent(BookingReminderMail::class)->sole();
        $this->assertTrue($mail->hasTo('sehat@example.com'));
        $this->assertStringContainsString('Studio Sehat', $mail->render());
        $this->assertStringNotContainsString('Studio Rani', $mail->render());

        $broken = false;
        $this->remind();
        Mail::assertSent(BookingReminderMail::class, 2);
    }

    public function test_the_claim_is_given_back_when_the_queue_refuses_the_job(): void
    {
        $this->paidFor($this->tenant, [[self::TOMORROW, '10:00:00']]);
        $queue = config('queue.default');
        config(['queue.default' => 'missing']);

        $this->artisan('bookings:remind-tomorrow')->expectsOutput('Pengingat masuk antrean: 0.')->assertSuccessful();
        $this->assertDatabaseCount('sent_notices', 0);

        config(['queue.default' => $queue]);
        $this->remind();
        Mail::assertSent(BookingReminderMail::class, 1);
    }

    private function remind(): void
    {
        app(TenantContext::class)->clear();
        $this->artisan('bookings:remind-tomorrow')->assertSuccessful();
    }

    private function business(string $name): Tenant
    {
        return Tenant::factory()->create(['namabisnis' => $name, 'alamat' => 'Jalan Melati 5', 'nomorhp' => '081200001111', 'business_email' => 'halo@studio.example']);
    }

    private function bookingOf(Payment $payment): Booking
    {
        return app(TenantContext::class)->run((int) $payment->idtenant, fn (): Booking => Booking::where('idpayment', $payment->id)->firstOrFail());
    }

    /**
     * @param  list<array{string, string}>  $sessions  date and start time
     * @param  array<string, mixed>  $booking
     */
    private function paidFor(Tenant $tenant, array $sessions, array $booking = []): Payment
    {
        $service = Service::factory()->create(['idtenant' => $tenant->id, 'namalayanan' => 'Foto Keluarga']);
        $payment = Payment::factory()->create(['idtenant' => $tenant->id, 'status' => 'sukses', 'email_pembayar' => $booking['email'] ?? 'pelanggan@example.com']);
        foreach ($sessions as [$date, $time]) {
            $slot = Schedule::factory()->create(['idtenant' => $tenant->id, 'idlayanan' => $service->id, 'tanggal' => $date, 'jam_mulai' => $time]);
            Booking::factory()->create($booking + [
                'idtenant' => $tenant->id, 'idlayanan' => $service->id, 'idschedule' => $slot->id, 'idpayment' => $payment->id,
                'tanggalbooking' => $date, 'jam' => $time, 'status' => 'paid', 'email' => 'pelanggan@example.com',
                'created_at' => '2026-12-20 10:00:00',
            ]);
        }

        return $payment;
    }
}
