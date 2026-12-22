<?php

declare(strict_types=1);

namespace Tests\Feature\Booking;

use App\Actions\Booking\CancelBooking;
use App\Actions\Subscription\CreateTrialSubscription;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\Schedule;
use App\Models\Service;
use App\Models\Tenant;
use App\Models\User;
use App\Notifications\BookingStatusChangedOwnerNotification;
use App\Notifications\NewBookingOwnerNotification;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** Mail really goes through the database queue here: the worker has no tenant, unlike the request that queued it. */
class QueuedBookingMailTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Booking $booking;

    protected function setUp(): void
    {
        parent::setUp();
        config(['queue.default' => 'database', 'mail.default' => 'array']);
        $this->owner = User::factory()->create(['role' => 'owner', 'email_verified_at' => now()]);
        $tenant = Tenant::factory()->create(['iduser' => $this->owner->id]);
        app(CreateTrialSubscription::class)->execute($tenant);
        $service = Service::factory()->create(['idtenant' => $tenant->id, 'namalayanan' => 'Foto Keluarga', 'harga' => 150000]);
        $slot = Schedule::factory()->create(['idtenant' => $tenant->id, 'idlayanan' => $service->id]);
        $payment = Payment::factory()->create(['idtenant' => $tenant->id, 'tipe' => 'booking', 'status' => 'sukses', 'jumlah' => 150000]);
        $this->booking = Booking::factory()->create([
            'idtenant' => $tenant->id, 'idlayanan' => $service->id, 'idschedule' => $slot->id, 'idpayment' => $payment->id,
            'status' => 'paid', 'email' => 'rani@example.com',
        ]);
    }

    public function test_the_owner_mail_names_the_service_and_the_amount(): void
    {
        app(TenantContext::class)->run((int) $this->booking->idtenant, function (): void {
            $this->booking->load(['tenant.user', 'layanan', 'payment']);
            $this->owner->notify(new NewBookingOwnerNotification($this->booking));
            $this->owner->notify(new BookingStatusChangedOwnerNotification($this->booking, 'completed'));
        });

        [$new, $completed] = $this->deliveredMail();

        $this->assertStringContainsString('Foto Keluarga', $new);
        $this->assertStringContainsString('Rp 150.000', $new);
        $this->assertStringContainsString('Foto Keluarga', $completed);
        $this->assertSame(['Rp 150.000'], $this->owner->notifications()->get()->pluck('data.amount')->filter()->values()->all());
    }

    public function test_the_cancellation_mail_names_the_service_and_the_amount(): void
    {
        $this->assertTrue(app(CancelBooking::class)->execute($this->booking, 'owner', 'Studio tutup')['success']);

        [$cancelled] = $this->deliveredMail();

        $this->assertStringContainsString('Foto Keluarga', $cancelled);
        $this->assertStringNotContainsString('Rp0', $cancelled);
        $this->assertStringContainsString('Rp150.000', $cancelled);
    }

    /** @return list<string> */
    private function deliveredMail(): array
    {
        app(TenantContext::class)->clear();
        Artisan::call('queue:work', ['connection' => 'database', '--stop-when-empty' => true]);

        return Mail::mailer()->getSymfonyTransport()->messages()
            ->map(fn ($message): string => (string) $message->getOriginalMessage()->getHtmlBody())->values()->all();
    }
}
