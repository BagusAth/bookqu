<?php

namespace Tests\Feature\Owner;

use App\Models\Booking;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\Tenant;
use App\Notifications\BookingStatusChangedOwnerNotification;
use App\Notifications\NewBookingOwnerNotification;
use App\Notifications\PaymentRefundOwedOwnerNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Names typed by a customer are shown as plain text in the owner's emails. */
class OwnerMailContentTest extends TestCase
{
    use RefreshDatabase;

    private const string NAME = '[Sari](https://contoh.test/x) ![y](https://contoh.test/y.png)';

    public function test_customer_name_is_plain_text_in_every_booking_email(): void
    {
        $tenant = Tenant::factory()->create();
        $booking = Booking::factory()->create(['idtenant' => $tenant->id, 'namapelanggan' => self::NAME]);

        $mails = [(new NewBookingOwnerNotification($booking))->toMail($tenant->user)];
        foreach (['cancelled', 'rescheduled', 'completed', 'paid'] as $action) {
            $mails[] = (new BookingStatusChangedOwnerNotification($booking, $action))->toMail($tenant->user);
        }

        foreach ($mails as $mail) {
            $this->assertNameIsPlainText((string) $mail->render());
        }
        $this->assertStringContainsString('<strong', (string) $mails[0]->render());
        $this->assertMatchesRegularExpression('#<a href="[^"]+/owner/bookings\?katakunci=#', (string) $mails[0]->render());
    }

    public function test_a_moved_or_cancelled_booking_names_who_did_it(): void
    {
        $tenant = Tenant::factory()->create();
        $booking = Booking::factory()->create(['idtenant' => $tenant->id, 'namapelanggan' => 'Sari']);
        $notice = fn (string $action, array $extra): BookingStatusChangedOwnerNotification => new BookingStatusChangedOwnerNotification($booking, $action, $extra);

        foreach (['rescheduled' => ['Tim Anda memindah booking Sari', 'Sari memindah jadwal'], 'cancelled' => ['Tim Anda membatalkan booking Sari', 'Sari membatalkan booking']] as $action => [$team, $customer]) {
            $this->assertStringStartsWith($team, $notice($action, ['updated_by' => 'owner'])->toArray($tenant->user)['message']);
            $this->assertStringStartsWith($customer, $notice($action, ['updated_by' => 'customer'])->toArray($tenant->user)['message']);
            $this->assertStringStartsWith('Booking Sari', $notice($action, [])->toArray($tenant->user)['message']);
        }
        $this->assertStringContainsString('Tim Anda memindah jadwal booking', (string) $notice('rescheduled', ['updated_by' => 'owner'])->toMail($tenant->user)->render());
    }

    public function test_payer_name_is_plain_text_in_the_refund_email(): void
    {
        $tenant = Tenant::factory()->create();
        $payment = Payment::factory()->create(['idtenant' => $tenant->id, 'nama_pembayar' => self::NAME]);
        $refund = (new Refund)->forceFill(['jumlah' => 100000]);

        $this->assertNameIsPlainText((string) (new PaymentRefundOwedOwnerNotification($payment, $refund))->toMail($tenant->user)->render());
    }

    private function assertNameIsPlainText(string $html): void
    {
        $this->assertStringContainsString(self::NAME, $html);
        $this->assertStringNotContainsString('href="https://contoh.test', $html);
        $this->assertStringNotContainsString('src="https://contoh.test', $html);
    }
}
