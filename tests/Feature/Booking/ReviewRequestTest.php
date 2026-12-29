<?php

declare(strict_types=1);

namespace Tests\Feature\Booking;

use App\Mail\ReviewRequestMail;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\Review;
use App\Models\Schedule;
use App\Models\Service;
use App\Models\Tenant;
use App\Support\TenantContext;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\GivesPlan;
use Tests\TestCase;

/** BQ-216 (D-047): one request for a review, the day after the visit. */
class ReviewRequestTest extends TestCase
{
    use GivesPlan, RefreshDatabase;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();
        config(['mail.default' => 'array']);
        Mail::fake();
        $this->travelTo(Carbon::parse('2026-12-29 10:00:00', 'Asia/Jakarta'));
        $this->tenant = Tenant::factory()->create(['namabisnis' => 'Studio Rani']);
        $this->givePlan($this->tenant);
    }

    public function test_a_visit_of_yesterday_is_asked_once_however_often_the_command_runs(): void
    {
        $this->visit(['2026-12-28', '2026-12-28']);
        $this->artisan('bookings:ask-reviews', ['--dry-run' => true])->expectsOutputToContain('1')->assertSuccessful();
        Mail::assertNothingSent();

        $this->ask();
        $this->ask();

        Mail::assertSentCount(1);
        $mail = Mail::sent(ReviewRequestMail::class)->sole();
        $this->assertTrue($mail->hasTo('rani@example.com'));
        $this->assertStringContainsString('Studio Rani', $mail->render());
    }

    public function test_only_a_finished_visit_without_a_review_is_asked(): void
    {
        $this->visit(['2026-12-27']);
        $this->visit(['2026-12-28'], 'no_show');
        $this->visit(['2026-12-28'], 'cancelled');
        $this->visit(['2026-12-28'], email: '');
        $next = $this->visit(['2026-12-28', '2027-01-05']);
        $next->last()->update(['status' => 'paid']);
        $reviewed = $this->visit(['2026-12-28'])->first();
        Review::create(['idtenant' => $this->tenant->id, 'idbooking' => $reviewed->id, 'rating' => 5]);

        $this->ask();

        Mail::assertNothingSent();
    }

    public function test_a_plan_without_reviews_asks_nobody(): void
    {
        $this->tenant = Tenant::factory()->create();
        $this->visit(['2026-12-28']);

        $this->ask();

        Mail::assertNothingSent();
    }

    private function ask(): void
    {
        app(TenantContext::class)->clear();
        $this->artisan('bookings:ask-reviews')->assertSuccessful();
    }

    /**
     * @param  list<string>  $dates
     * @return Collection<int, Booking>
     */
    private function visit(array $dates, string $status = 'completed', string $email = 'rani@example.com'): Collection
    {
        $service = Service::factory()->create(['idtenant' => $this->tenant->id]);
        $payment = Payment::factory()->create(['idtenant' => $this->tenant->id, 'status' => 'sukses', 'email_pembayar' => $email ?: null]);

        return collect($dates)->map(function (string $date, int $index) use ($service, $payment, $status, $email): Booking {
            $slot = Schedule::factory()->create(['idtenant' => $this->tenant->id, 'idlayanan' => $service->id, 'tanggal' => $date, 'jam_mulai' => (10 + $index).':00:00']);

            return Booking::factory()->create([
                'idtenant' => $this->tenant->id, 'idlayanan' => $service->id, 'idschedule' => $slot->id, 'idpayment' => $payment->id,
                'tanggalbooking' => $date, 'jam' => $slot->jam_mulai, 'status' => $status, 'email' => $email,
            ]);
        });
    }
}
