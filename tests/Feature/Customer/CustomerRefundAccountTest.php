<?php

declare(strict_types=1);

namespace Tests\Feature\Customer;

use App\Actions\Booking\CancelBooking;
use App\Actions\CustomerAccess\DeliverManagementAccess;
use App\Actions\CustomerAccess\RequestManagementDelivery;
use App\Domain\CustomerAccess\AccessProfile;
use App\Domain\Payment\RefundCause;
use App\Domain\Payment\RefundRequestState;
use App\Mail\BookingCancelledMail;
use App\Mail\LatePaymentMail;
use App\Mail\RefundRequestedMail;
use App\Models\Booking;
use App\Models\CustomerAccessDelivery;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\RefundRequest;
use App\Models\Schedule;
use App\Models\Service;
use App\Models\Tenant;
use App\Support\TenantContext;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Tests\Concerns\UsesCustomerAccess;
use Tests\TestCase;

/** BQ-216 (D-047): money that is owed asks the customer for an account, and the customer reads why. */
class CustomerRefundAccountTest extends TestCase
{
    use RefreshDatabase;
    use UsesCustomerAccess;

    private const ACCOUNT = ['bank_nama' => 'BCA', 'nomor_rekening' => '1234567890', 'nama_pemilik_rekening' => 'Rani'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-12-29 09:00:00', 'Asia/Jakarta'));
        config(['mail.default' => 'array']);
        Mail::fake();
    }

    public function test_money_that_arrived_too_late_asks_for_the_account_once_and_keeps_it_encrypted(): void
    {
        [$payment, $booking] = $this->order('gagal', 'cancelled');
        $refund = $this->owed($payment, $booking, RefundCause::LateSuccess);
        $page = route('booking.manage', $booking->booking_code);

        $this->grantCustomerAccess($payment)->get($page)->assertOk()
            ->assertSeeText('Uang Anda akan dikembalikan')->assertSeeText('Perlu rekening')
            ->assertSeeText('Masuk terlambat')->assertDontSeeText('Gagal');

        $save = route('booking.manage.refund-account', $booking->booking_code);
        $this->post($save, ['nomor_rekening' => '12 34'] + self::ACCOUNT)->assertRedirect($page)->assertSessionHasErrors('nomor_rekening');
        $this->assertDatabaseCount('refund_requests', 0);

        $this->post($save, self::ACCOUNT)->assertRedirect($page)->assertSessionHas('success');
        $stored = DB::table('refund_requests')->sole();
        $this->assertSame(RefundRequestState::AcceptedFull->value, $stored->status);
        $this->assertStringNotContainsString('1234567890', (string) $stored->nomor_rekening);
        $this->assertSame($stored->id, $refund->fresh()?->refund_request_id);

        $this->post($save, ['nomor_rekening' => '9999999999'] + self::ACCOUNT)->assertSessionHasErrors('account');
        $this->assertDatabaseCount('refund_requests', 1);
        $this->get($page)->assertOk()->assertSee('7890')->assertDontSee('1234567890')->assertDontSee('name="nomor_rekening"', false);
    }

    public function test_only_the_access_of_this_order_can_save_an_account_and_only_when_money_is_owed(): void
    {
        [$payment, $booking] = $this->order('gagal', 'cancelled');
        $this->owed($payment, $booking, RefundCause::LateSuccess);
        $save = route('booking.manage.refund-account', $booking->booking_code);

        $this->post($save, self::ACCOUNT)->assertNotFound();
        [$sibling] = $this->order('sukses', 'paid', $payment->tenant);
        $this->grantCustomerAccess($sibling)->post($save, self::ACCOUNT)->assertNotFound();
        [$foreign, $foreignBooking] = $this->order();
        $this->grantCustomerAccess($foreign)->post($save, self::ACCOUNT)->assertNotFound();
        $this->post(route('booking.manage.refund-account', $foreignBooking->booking_code), self::ACCOUNT)->assertSessionHasErrors('account');

        $this->assertDatabaseCount('refund_requests', 0);
    }

    public function test_a_late_payer_goes_from_the_payment_page_to_the_refund(): void
    {
        [$payment, $booking] = $this->order('gagal', 'cancelled');
        $parameters = ['slug_usaha' => $payment->tenant->slug, 'payment' => $payment->order_id];
        $pay = route('customer.booking.slug.payment', $parameters);
        $this->grantCustomerAccess($payment, AccessProfile::Checkout);

        // Back from the payment provider: never "only for successful payments" on the storefront
        $this->get(route('customer.booking.slug.invoice', $parameters))->assertRedirect($pay);
        $this->get($pay)->assertOk()->assertSeeText('Uang Anda sudah terpotong?');

        $this->owed($payment, $booking, RefundCause::LateSuccess);
        $this->get($pay)->assertRedirect(route('booking.manage.payment', $payment->order_id));
        $this->get(route('booking.manage.payment', $payment->order_id))->assertOk()->assertSeeText('Uang Anda akan dikembalikan');
    }

    public function test_the_customer_reads_the_reason_the_business_wrote_but_no_internal_one(): void
    {
        [$payment, $booking] = $this->order();
        $this->assertTrue($this->cancel($booking, 'Studio direnovasi')['success']);
        Mail::assertSent(BookingCancelledMail::class, fn (BookingCancelledMail $mail): bool => str_contains($mail->render(), 'Studio direnovasi'));
        $this->grantCustomerAccess($payment)->get(route('booking.manage', $booking->booking_code))->assertOk()
            ->assertSeeText('Studio direnovasi')->assertSee('name="nomor_rekening"', false);

        // The answer to a request of the cashier explains it to the team, not to the customer
        [$other, $internal] = $this->order();
        $this->assertTrue($this->cancel($internal, 'Kasir salah input', team: true)['success']);
        $this->grantCustomerAccess($other)->get(route('booking.manage', $internal->booking_code))->assertOk()
            ->assertSeeText('Perlu rekening')->assertDontSeeText('Kasir salah input');
        Mail::assertNotSent(BookingCancelledMail::class, fn (BookingCancelledMail $mail): bool => str_contains($mail->render(), 'Kasir salah input'));
    }

    public function test_an_open_refund_request_hides_the_reschedule_and_is_confirmed_by_mail(): void
    {
        [$payment, $booking] = $this->order();
        $payment->tenant->update(['refunds_enabled' => true]);
        $page = route('booking.manage', $booking->booking_code);
        $this->grantCustomerAccess($payment)->get($page)->assertOk()->assertSeeText('Ubah jadwal');

        $this->post(route('booking.manage.cancel', $booking->booking_code), ['reason' => 'Sakit', 'detail' => 'Demam tinggi'] + self::ACCOUNT)->assertSessionHas('success');

        $this->get($page)->assertOk()->assertSeeText('Permintaan pengembalian dana dikirim')->assertDontSeeText('Ubah jadwal');
        $request = RefundRequest::withoutGlobalScopes()->sole();
        $this->assertStringContainsString('Sakit', $request->reason);
        $this->assertStringContainsString('Demam tinggi', $request->reason);
        Mail::assertSent(RefundRequestedMail::class, 1);
    }

    public function test_a_refund_mail_that_waited_too_long_is_dropped(): void
    {
        Queue::fake();
        [$payment, $booking] = $this->order('gagal', 'cancelled');
        $refund = $this->owed($payment, $booking, RefundCause::LateSuccess);
        $deliver = function () use ($payment, $booking): void {
            app(TenantContext::class)->run((int) $payment->idtenant, fn () => app(RequestManagementDelivery::class)->execute($booking, RequestManagementDelivery::REFUND_OWED));
            app(DeliverManagementAccess::class)->execute((int) CustomerAccessDelivery::withoutGlobalScopes()->latest('id')->value('id'));
        };

        $deliver();
        Mail::assertSent(LatePaymentMail::class, 1);

        $refund->update(['status' => 'processed']);
        $this->travel(1)->hours();
        $deliver();
        Mail::assertSent(LatePaymentMail::class, 1);
    }

    /** @return array{Payment, Booking} */
    private function order(string $payment = 'sukses', string $booking = 'paid', ?Tenant $tenant = null): array
    {
        $tenant ??= Tenant::factory()->create();
        $service = Service::factory()->create(['idtenant' => $tenant->id]);
        $slot = Schedule::factory()->create(['idtenant' => $tenant->id, 'idlayanan' => $service->id, 'tanggal' => '2027-01-08', 'jam_mulai' => '10:00:00']);
        $paid = Payment::factory()->create(['idtenant' => $tenant->id, 'status' => $payment, 'jumlah' => 150000, 'provider' => 'singapay', 'metode' => 'singapay']);

        return [$paid, Booking::factory()->create([
            'idtenant' => $tenant->id, 'idlayanan' => $service->id, 'idschedule' => $slot->id, 'idpayment' => $paid->id,
            'tanggalbooking' => '2027-01-08', 'jam' => '10:00:00', 'status' => $booking, 'email' => 'rani@example.com',
        ])];
    }

    private function owed(Payment $payment, Booking $booking, RefundCause $cause): Refund
    {
        return Refund::create(['payment_id' => $payment->id, 'booking_id' => $booking->id, 'jumlah' => $payment->jumlah, 'status' => 'pending', 'cause' => $cause]);
    }

    /** @return array{success: bool, error?: string} */
    private function cancel(Booking $booking, string $reason, bool $team = false): array
    {
        return app(CancelBooking::class)->execute($booking, 'owner', $reason, teamDecision: $team);
    }
}
