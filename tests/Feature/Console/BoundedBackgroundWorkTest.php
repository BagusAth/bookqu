<?php

declare(strict_types=1);

namespace Tests\Feature\Console;

use App\Actions\Payment\OutcomeIntakeResult;
use App\Actions\Payment\PaymentOutcomeIntake;
use App\Console\Commands\ExpireBookingPayments;
use App\Models\Payment;
use App\Models\Tenant;
use App\Support\SentNotice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

/** BQ-202: scheduled work ends in time, continues in the next run and removes only what nobody reads. */
class BoundedBackgroundWorkTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_payment_sweep_takes_the_oldest_first_stops_in_time_and_pauses_what_fails(): void
    {
        $this->freezeSecond();
        $middle = $this->expired(40);
        $oldest = $this->expired(50);
        $newest = $this->expired(30);
        $checked = [];
        $this->mock(PaymentOutcomeIntake::class)->shouldReceive('check')->andReturnUsing(function (Payment $payment) use (&$checked, $oldest): OutcomeIntakeResult {
            $checked[] = $payment->id;
            if ($payment->is($oldest)) {
                throw new RuntimeException('provider down');
            }
            $payment->update(['status' => 'gagal']);
            $this->travel(ExpireBookingPayments::MAX_SECONDS)->seconds();

            return new OutcomeIntakeResult(true, $payment);
        });

        $this->artisan('bookings:expire-payments')->expectsOutputToContain('Time is up')->assertSuccessful();
        $this->assertSame([$oldest->id, $middle->id], $checked);

        // The next run skips the paused payment and continues; after the pause it is tried again.
        $this->artisan('bookings:expire-payments')->assertSuccessful();
        $this->assertSame([$oldest->id, $middle->id, $newest->id], $checked);
        $this->travel(ExpireBookingPayments::PAUSE_MINUTES)->minutes();
        $this->artisan('bookings:expire-payments')->assertSuccessful();
        $this->assertSame([$oldest->id, $middle->id, $newest->id, $oldest->id], $checked);
    }

    public function test_pruning_removes_only_expired_technical_records(): void
    {
        $this->freezeSecond();
        $tenant = Tenant::factory()->create();
        foreach (['old' => -1, 'live' => 60] as $key => $seconds) {
            DB::table('cache')->insert(['key' => $key, 'value' => 'x', 'expiration' => now()->addSeconds($seconds)->timestamp]);
        }
        foreach (['old' => 91, 'kept' => 89] as $selector => $days) {
            DB::table('customer_access_grants')->insert(['selector' => $selector, 'secret_hash' => 'x', 'idtenant' => $tenant->id, 'profile' => 'management',
                'booking_ids' => '[]', 'family_version' => 1, 'expires_at' => now()->subDays($days)]);
        }
        foreach ([31, 29] as $days) {
            DB::table('failed_jobs')->insert(['uuid' => "job-$days", 'connection' => 'database', 'queue' => 'default', 'payload' => '{}', 'exception' => 'x', 'failed_at' => now()->subDays($days)]);
        }

        $this->artisan('data:prune')->assertSuccessful();

        $this->assertSame(['live'], DB::table('cache')->whereIn('key', ['old', 'live'])->pluck('key')->all());
        $this->assertSame(['kept'], DB::table('customer_access_grants')->pluck('selector')->all());
        $this->assertSame(['job-29'], DB::table('failed_jobs')->pluck('uuid')->all());
    }

    public function test_a_notice_is_claimed_once_per_business_and_can_be_given_back(): void
    {
        $mine = Tenant::factory()->create()->id;
        $other = Tenant::factory()->create()->id;

        $this->assertTrue(SentNotice::claim($mine, SentNotice::BOOKING_QUOTA, '2026-12:near'));
        $this->assertFalse(SentNotice::claim($mine, SentNotice::BOOKING_QUOTA, '2026-12:near'));
        $this->assertTrue(SentNotice::claim($mine, SentNotice::BOOKING_QUOTA, '2026-12:full'));
        $this->assertTrue(SentNotice::claim($other, SentNotice::BOOKING_QUOTA, '2026-12:near'));

        SentNotice::release($mine, SentNotice::BOOKING_QUOTA, '2026-12:near');
        $this->assertTrue(SentNotice::claim($mine, SentNotice::BOOKING_QUOTA, '2026-12:near'));
        $this->assertFalse(SentNotice::claim($other, SentNotice::BOOKING_QUOTA, '2026-12:near'));
    }

    private function expired(int $minutes): Payment
    {
        return Payment::factory()->create(['idtenant' => Tenant::factory()->create()->id, 'tipe' => 'booking', 'status' => 'pending',
            'order_id' => 'ORD-'.Str::random(8), 'expired_at' => now()->subMinutes($minutes)]);
    }
}
