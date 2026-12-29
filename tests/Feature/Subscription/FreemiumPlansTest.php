<?php

declare(strict_types=1);

namespace Tests\Feature\Subscription;

use App\Actions\Subscription\ActivateSubscription;
use App\Actions\Subscription\NotifyBookingQuota;
use App\Actions\Subscription\RedeemTrialCode;
use App\Actions\Subscription\StartAccountPlan;
use App\Domain\EarlyAccess\EarlyAccessWindow;
use App\Domain\Payment\PaymentRules;
use App\Domain\Subscription\EntitlementRules;
use App\Domain\Subscription\PlanPricing;
use App\Domain\Subscription\SubscriptionUsage;
use App\Models\Booking;
use App\Models\EarlyAccessSignup;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\TenantMember;
use App\Models\TrialCode;
use App\Models\User;
use App\Notifications\BookingQuotaNotification;
use App\Notifications\PlanChangeNotification;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\GivesPlan;
use Tests\TestCase;

/** BQ-181 (D-032, ADR-0025): Basic, trials, promo codes, team limits, quota and prices of former subscribers. */
class FreemiumPlansTest extends TestCase
{
    use GivesPlan, RefreshDatabase;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-12-28 10:00:00', 'Asia/Jakarta'));
        $this->tenant = Tenant::factory()->create();
    }

    public function test_quota_counts_confirmed_online_bookings_made_this_month_only(): void
    {
        foreach (['paid', 'completed', 'no_show', 'cancelled', 'pending'] as $status) {
            $this->onlineBooking($status);
        }
        $this->onlineBooking('paid', ['created_at' => Carbon::parse('2026-11-30 23:59:00', 'Asia/Jakarta')]);
        $this->onlineBooking('paid', orderId: 'WLK-1');
        $this->onlineBooking('paid', tenant: Tenant::factory()->create());

        $this->assertSame(3, SubscriptionUsage::countOnlineBookings((int) $this->tenant->id));
        $this->travelTo(Carbon::parse('2027-01-01 00:00:00', 'Asia/Jakarta'));
        $this->assertSame(0, SubscriptionUsage::countOnlineBookings((int) $this->tenant->id));
    }

    public function test_the_owner_hears_once_at_eighty_percent_and_once_when_the_quota_is_full(): void
    {
        Notification::fake();
        config(['plans.basic.limits.bookings' => 5]);
        $notify = fn () => app(NotifyBookingQuota::class)->execute($this->tenant);
        foreach (range(1, 3) as $i) {
            $this->onlineBooking('paid');
        }
        $notify();
        Notification::assertNothingSent();

        $this->onlineBooking('paid');
        $notify();
        $notify();
        Notification::assertSentToTimes($this->tenant->user, BookingQuotaNotification::class, 1);

        $this->onlineBooking('paid');
        $notify();
        $notify();
        Notification::assertSentToTimes($this->tenant->user, BookingQuotaNotification::class, 2);

        $paid = Tenant::factory()->create();
        $this->givePlan($paid, 'basic-plus');
        app(NotifyBookingQuota::class)->execute($paid);
        Notification::assertNotSentTo($paid->user, BookingQuotaNotification::class);
    }

    public function test_the_badge_is_shown_on_basic_only(): void
    {
        $this->get('/'.$this->tenant->slug)->assertOk()->assertSee('Dibuat dengan BookQu');
        $this->givePlan($this->tenant, 'basic-plus');
        $this->get('/'.$this->tenant->slug)->assertOk()->assertDontSee('Dibuat dengan BookQu');
    }

    public function test_a_kasir_outside_the_plan_is_paused_and_returns_with_the_plan(): void
    {
        $kasir = $this->member('kasir');
        $this->actingAs($kasir)->get('/owner/bookings')->assertForbidden();

        $this->givePlan($this->tenant, 'basic-plus');
        $this->actingAs($kasir)->get('/owner/bookings')->assertOk();
        $this->member('kasir');
        $this->actingAs($this->member('kasir'))->get('/owner/bookings')->assertForbidden();
        $this->actingAs($this->member('manajer'))->get('/owner/bookings')->assertForbidden();
        $this->assertSame(0, TenantMember::withoutGlobalScopes()->whereNotNull('revoked_at')->count(), 'Paused accounts keep their membership.');
    }

    public function test_early_access_signups_start_with_a_premium_trial_and_others_on_basic(): void
    {
        EarlyAccessWindow::closeAt(CarbonImmutable::parse('2027-01-31 23:59:00', 'Asia/Jakarta'));
        app(StartAccountPlan::class)->execute($this->tenant);
        $this->assertDatabaseCount('subscriptions', 0);

        $signup = EarlyAccessSignup::factory()->create(['email' => mb_strtoupper((string) $this->tenant->user->email)]);
        app(StartAccountPlan::class)->execute($this->tenant);
        $trial = Subscription::withoutGlobalScopes()->sole();
        $this->assertSame('premium', EntitlementRules::planKey($trial));
        $this->assertSame('2027-01-27', $trial->trial_berakhir->toDateString());

        EarlyAccessWindow::closeAt(CarbonImmutable::now()->subDay());
        $this->assertFalse(EarlyAccessWindow::givesTrial($signup));
        $signup->forceFill(['invited_at' => now()->subDays(13)])->save();
        $this->assertTrue(EarlyAccessWindow::givesTrial($signup));
        $signup->forceFill(['invited_at' => now()->subDays(15)])->save();
        $this->assertFalse(EarlyAccessWindow::givesTrial($signup));
    }

    public function test_a_promo_code_starts_one_trial_per_account_until_its_uses_run_out(): void
    {
        TrialCode::create(['code' => 'BARBER30', 'trial_days' => 30, 'max_uses' => 1, 'expires_at' => now()->addWeek()]);
        $this->actingAs($this->tenant->user)->post(route('owner.subscription.trial-code'), ['kode' => ' barber30 '])
            ->assertRedirect(route('owner.subscription'))->assertSessionHasNoErrors();
        $this->assertSame('premium', EntitlementRules::planKey(Subscription::withoutGlobalScopes()->with('plan')->sole()));
        $this->assertDatabaseHas('trial_codes', ['code' => 'BARBER30', 'used_count' => 1]);

        $this->assertCodeRefused(Tenant::factory()->create(), 'BARBER30');
        TrialCode::create(['code' => 'LAGI', 'trial_days' => 30, 'max_uses' => 5, 'expires_at' => now()->addWeek()]);
        $this->assertCodeRefused($this->tenant, 'LAGI');
        $this->travelTo(now()->addDays(8));
        $this->assertCodeRefused(Tenant::factory()->create(), 'LAGI');
        $this->assertDatabaseHas('trial_codes', ['code' => 'LAGI', 'used_count' => 0]);
    }

    public function test_the_answer_to_a_refused_trial_code_does_not_tell_which_codes_exist(): void
    {
        TrialCode::create(['code' => 'HABIS', 'trial_days' => 30, 'max_uses' => 1, 'expires_at' => now()->addWeek()])->increment('used_count');
        TrialCode::create(['code' => 'ADA', 'trial_days' => 30, 'max_uses' => 5, 'expires_at' => now()->addWeek()]);
        $this->actingAs($this->tenant->user);
        $refuses = fn (string $code, string $message) => $this->post(route('owner.subscription.trial-code'), ['kode' => $code])->assertSessionHasErrors(['kode' => $message]);

        $refuses('HABIS', 'Kode ini salah atau sudah tidak berlaku.');
        $refuses('TIDAKADA', 'Kode ini salah atau sudah tidak berlaku.');

        // An account that had its trial gets one answer, whether or not the code exists.
        $this->tenant->user->forceFill(['trial_used_at' => now()])->save();
        $refuses('ADA', 'Akun ini sudah pernah memakai uji coba.');
        $refuses('TIDAKADA', 'Akun ini sudah pernah memakai uji coba.');
    }

    public function test_only_an_admin_manages_trial_codes_and_invitations(): void
    {
        $input = ['code' => 'jan-30', 'trial_days' => 30, 'max_uses' => 10, 'expires_on' => '2027-01-31'];
        $this->actingAs($this->tenant->user)->post(route('admin.trial-codes.store'), $input)->assertForbidden();
        $signup = EarlyAccessSignup::factory()->create();

        $admin = User::factory()->create(['role' => 'admin', 'email_verified_at' => now()]);
        $this->actingAsAdmin($admin)->post(route('admin.trial-codes.store'), $input)->assertSessionHasNoErrors();
        $code = TrialCode::sole();
        $this->assertSame(['JAN-30', '2027-01-31 23:59:59'], [$code->code, $code->expires_at->toDateTimeString()]);
        $this->get(route('admin.trial-codes'))->assertOk()->assertSee('JAN-30')->assertSee('dipakai 0 dari 10');
        $this->patch(route('admin.trial-codes.disable', $code))->assertRedirect();
        $this->assertFalse($code->fresh()->isUsable());
        $this->patch(route('admin.early-access.invited', $signup))->assertRedirect();
        $this->assertNotNull($signup->fresh()->invited_at);
    }

    /** @return array<string, array{string, string, float, float}> */
    public static function formerPlans(): array
    {
        return [
            'small' => ['small', 'basic-plus', 149000.0, 149000.0],
            'medium' => ['medium', 'premium', 299000.0, 349000.0],
            'pro' => ['pro', 'premium', 349000.0, 349000.0],
        ];
    }

    #[DataProvider('formerPlans')]
    public function test_a_former_subscriber_renews_at_the_promised_price_without_losing_paid_days(string $from, string $to, float $price, float $priceAfterAYear): void
    {
        $old = Plan::create(['namapaket' => $from, 'hargabulanan' => 299000, 'maxlayanan' => 0, 'maxbooking' => 500, 'isunlimited' => false]);
        $current = Subscription::create(['idtenant' => $this->tenant->id, 'idplan' => $old->id, 'status' => 'active',
            'langganan_mulai' => now()->subWeek(), 'langganan_berakhir' => Carbon::parse('2027-01-10 10:00:00', 'Asia/Jakarta')]);
        $new = Plan::where('namapaket', $to)->firstOrFail();
        $this->assertSame($price, PlanPricing::monthly($this->tenant, $new, $current));

        $payment = Payment::factory()->create(['idtenant' => $this->tenant->id, 'idplan' => $new->id, 'tipe' => 'subscription', 'status' => 'sukses']);
        $renewed = app(ActivateSubscription::class)->execute($payment);

        $this->assertSame('2027-02-10', $renewed->langganan_berakhir->toDateString());
        $this->assertSame($price, PlanPricing::monthly($this->tenant->fresh(), $new, $renewed->load('plan')));
        $this->travelTo(now()->addYear()->addDay());
        $this->assertSame($priceAfterAYear, PlanPricing::monthly($this->tenant->fresh(), $new, $renewed));
    }

    public function test_former_subscribers_are_told_once_and_moved_after_thirty_days_with_the_same_end_date(): void
    {
        Notification::fake();
        $tenants = [];
        foreach (['small' => 'basic-plus', 'medium' => 'premium', 'pro' => 'premium', 'basic-plus' => 'basic-plus'] as $from => $to) {
            $tenant = Tenant::factory()->create();
            $this->givePlan($tenant, $from);
            $tenants[] = [$tenant, $from, $to];
        }
        $this->artisan('plans:announce-change --dry-run')->expectsOutputToContain('Akan diberi tahu: 3.')->assertSuccessful();
        $this->assertDatabaseCount('plan_changes', 0);
        Notification::assertNothingSent();

        $this->artisan('plans:announce-change')->assertSuccessful();
        $this->artisan('plans:announce-change')->expectsOutputToContain('Sudah diberi tahu: 0.')->assertSuccessful();
        Notification::assertCount(3);
        $medium = $tenants[1][0];
        Notification::assertSentTo($medium->user, PlanChangeNotification::class, function (PlanChangeNotification $notice) use ($medium): bool {
            $mail = implode(' ', $notice->toMail($medium->user)->introLines);

            return str_contains($mail, 'paket Medium Anda menjadi Premium') && str_contains($mail, 'Rp299.000') && str_contains($mail, 'Rp349.000');
        });

        $this->travelTo(now()->addDays(29));
        $this->artisan('plans:apply-change')->expectsOutputToContain('Dipindahkan: 0.');
        $this->travelTo(now()->addDay());
        $this->artisan('plans:apply-change')->expectsOutputToContain('Dipindahkan: 3.');
        $this->artisan('plans:apply-change')->expectsOutputToContain('Dipindahkan: 0.');

        foreach ($tenants as [$tenant, $from, $to]) {
            $subscription = Subscription::withoutGlobalScopes()->with('plan')->where('idtenant', $tenant->id)->sole();
            $this->assertSame($to, EntitlementRules::planKey($subscription), $from);
            $this->assertSame('2027-12-28', $subscription->langganan_berakhir->toDateString(), $from);
        }
        $premium = Plan::where('namapaket', 'premium')->firstOrFail();
        $this->assertSame(299000.0, PlanPricing::monthly($medium->fresh(), $premium, null));
        $this->assertSame(349000.0, PlanPricing::monthly($tenants[2][0]->fresh(), $premium, null));
    }

    public function test_the_provider_fee_is_rounded_up_to_whole_rupiah(): void
    {
        $this->assertSame([0, 700, 1043, 1], array_map(PaymentRules::providerFee(...), [0.0, 100000.0, 149000.0, 1.0]));
    }

    public function test_basic_hides_paid_tools(): void
    {
        $this->actingAs($this->tenant->user)->get(route('owner.help'))->assertOk()->assertSee('Bantuan lewat WhatsApp tersedia mulai paket Basic+');
        $this->get(route('owner.settings', ['tab' => 'policy']))->assertOk()->assertSee('Selesai otomatis tersedia mulai paket Basic+');
        $this->post(route('owner.bookings.complete-many'), ['all_ended' => 1])->assertRedirect(route('owner.subscription'));
    }

    private function assertCodeRefused(Tenant $tenant, string $code): void
    {
        try {
            app(RedeemTrialCode::class)->execute($tenant, $code);
            $this->fail('The code was accepted.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('kode', $exception->errors());
        }
    }

    private function member(string $role): User
    {
        $user = User::factory()->create(['role' => 'owner', 'email_verified_at' => now()]);
        TenantMember::create(['idtenant' => $this->tenant->id, 'iduser' => $user->id, 'role' => $role, 'accepted_at' => now()]);

        return $user;
    }

    /** @param array<string, mixed> $attributes */
    private function onlineBooking(string $status, array $attributes = [], ?string $orderId = null, ?Tenant $tenant = null): Booking
    {
        $tenant ??= $this->tenant;
        $payment = Payment::factory()->create(['idtenant' => $tenant->id] + ($orderId === null ? [] : ['order_id' => $orderId]));

        return Booking::factory()->create(['idtenant' => $tenant->id, 'idpayment' => $payment->id, 'status' => $status, ...$attributes]);
    }
}
