<?php

declare(strict_types=1);

namespace Tests\Feature\Console;

use App\Infrastructure\Dns\DnsLookup;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\RefundRequest;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Notification;
use RuntimeException;
use Tests\TestCase;

/** A scheduled command that fails for one business still serves the next one. */
class ScheduledTaskIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_failed_refund_reminder_does_not_stop_the_next_business(): void
    {
        Notification::fake();
        Exceptions::fake();
        [$broken, $healthy] = [$this->openRefund(), $this->openRefund()];
        Event::listen('eloquent.updating: '.RefundRequest::class, function (RefundRequest $request) use ($broken): void {
            throw_if($request->is($broken), new RuntimeException('Broken business.'));
        });

        $this->artisan('refunds:remind-open')->assertSuccessful();

        $this->assertDatabaseHas('refund_requests', ['id' => $broken->id, 'last_reminded_on' => null]);
        $this->assertDatabaseMissing('refund_requests', ['id' => $healthy->id, 'last_reminded_on' => null]);
        Exceptions::assertReported(RuntimeException::class);
    }

    public function test_a_failed_domain_check_does_not_stop_the_next_business(): void
    {
        Exceptions::fake();
        $broken = Tenant::factory()->create(['custom_domain' => 'rusak.example']);
        $healthy = Tenant::factory()->create(['custom_domain' => 'sehat.example']);
        $this->mock(DnsLookup::class, function ($dns): void {
            $dns->shouldReceive('cnameTargets')->with('rusak.example')->andThrow(new RuntimeException('Resolver failed.'));
            $dns->shouldReceive('cnameTargets')->with('sehat.example')->andReturn([]);
            $dns->shouldReceive('ipv4', 'txt')->andReturn([]);
        });

        $this->artisan('domains:check')->assertSuccessful();

        $this->assertNull($broken->fresh()->custom_domain_checked_at);
        $this->assertNotNull($healthy->fresh()->custom_domain_checked_at);
        Exceptions::assertReported(RuntimeException::class);
    }

    private function openRefund(): RefundRequest
    {
        $tenant = Tenant::factory()->create();
        $payment = Payment::factory()->create(['idtenant' => $tenant->id, 'tipe' => 'booking', 'status' => 'sukses']);
        $booking = Booking::factory()->create(['idtenant' => $tenant->id, 'idpayment' => $payment->id, 'status' => 'paid']);

        return RefundRequest::create([
            'idtenant' => $tenant->id, 'idpayment' => $payment->id, 'booking_id' => $booking->id, 'reason' => 'Batal',
            'bank_nama' => 'BCA', 'nomor_rekening' => '123', 'nama_pemilik_rekening' => 'Rani', 'status' => 'open',
        ]);
    }
}
