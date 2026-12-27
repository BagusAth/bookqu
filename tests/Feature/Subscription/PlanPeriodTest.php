<?php

declare(strict_types=1);

namespace Tests\Feature\Subscription;

use App\Actions\Subscription\RedeemTrialCode;
use App\Actions\Subscription\StartEarlyAccessTrial;
use App\Domain\Subscription\EntitlementRules;
use App\Domain\Subscription\SubscriptionState;
use App\Models\EarlyAccessSignup;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\TrialCode;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\GivesPlan;
use Tests\TestCase;

/** BQ-204 (FR-SUB-012, FR-SUB-015, D-038): when a plan ends, what the page says, and early access for older accounts. */
class PlanPeriodTest extends TestCase
{
    use GivesPlan, RefreshDatabase;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-12-28 10:00:00', 'Asia/Jakarta'));
        $this->tenant = Tenant::factory()->create();
        $this->tenant->user->forceFill(['email_verified_at' => now()])->save();
    }

    /** @param array<string, mixed> $values */
    private function subscribe(string $plan, array $values): Subscription
    {
        return Subscription::withoutGlobalScopes()->create(['idtenant' => $this->tenant->id, 'idplan' => $this->plan($plan)->id, ...$values]);
    }

    private function formerTrial(): void
    {
        $this->subscribe('pro', ['status' => 'expired', 'trial_berakhir' => now()->subDays(20)]);
        $this->tenant->user->forceFill(['trial_used_at' => now()->subDays(27)])->save();
    }

    public function test_an_active_plan_without_a_paid_end_date_ends_with_its_trial_date(): void
    {
        $subscription = $this->subscribe('small', ['status' => 'active', 'trial_berakhir' => now()->subDays(29), 'langganan_berakhir' => null]);

        $this->assertTrue(SubscriptionState::isExpired($subscription));
        $this->assertSame('basic', EntitlementRules::planKey($subscription));
        $this->artisan('app:check-expired-subscriptions')->assertSuccessful();
        $this->assertSame('expired', $subscription->fresh()->status);
    }

    public function test_an_active_plan_without_any_end_date_keeps_running_and_is_reported(): void
    {
        Log::spy();
        $subscription = $this->subscribe('small', ['status' => 'active']);

        $this->artisan('app:check-expired-subscriptions')->assertSuccessful();

        $this->assertSame('active', $subscription->fresh()->status);
        Log::shouldHaveReceived('warning')->once()->with('Active subscriptions without an end date', ['subscription_ids' => [$subscription->id]]);
        $this->actingAs($this->tenant->user)->get(route('owner.subscription'))->assertOk()
            ->assertSee('Paket Anda aktif.')->assertDontSee('berakhir hari ini');
    }

    public function test_renewing_extends_a_period_that_only_has_a_trial_date(): void
    {
        $subscription = $this->subscribe('basic-plus', ['status' => 'active', 'trial_berakhir' => now()->addDays(10)]);

        $end = SubscriptionState::paidPeriodEnd($subscription, (int) $subscription->idplan, now());

        $this->assertSame('2027-02-07', $end->toDateString());
    }

    #[DataProvider('endings')]
    public function test_the_page_counts_calendar_days_to_the_end(string $end, string $expected): void
    {
        $this->subscribe('basic-plus', ['status' => 'active', 'langganan_berakhir' => Carbon::parse($end, 'Asia/Jakarta')]);

        $this->actingAs($this->tenant->user)->get(route('owner.subscription'))->assertOk()->assertSee($expected);
    }

    /** @return array<string, array{string, string}> */
    public static function endings(): array
    {
        return [
            'later today' => ['2026-12-28 23:00:00', 'Basic+ berakhir hari ini'],
            'tomorrow morning' => ['2026-12-29 08:00:00', 'Basic+ berakhir 29 Des, tinggal 1 hari'],
            'in a week' => ['2027-01-04 08:00:00', 'Basic+ berakhir 4 Jan 2027, tinggal 7 hari'],
        ];
    }

    public function test_a_plan_that_ended_is_not_announced_as_ending(): void
    {
        $this->subscribe('small', ['status' => 'active', 'trial_berakhir' => now()->subDays(29)]);

        $this->actingAs($this->tenant->user)->get(route('owner.subscription'))->assertOk()
            ->assertSee('Paket sebelumnya berakhir 29 Nov')->assertDontSee('tinggal 1 hari');
    }

    public function test_an_older_account_in_early_access_starts_premium_once(): void
    {
        $this->formerTrial();
        EarlyAccessSignup::factory()->create(['email' => mb_strtoupper((string) $this->tenant->user->email)]);

        $this->actingAs($this->tenant->user)->get(route('owner.subscription'))->assertSee('Mulai Premium gratis');
        $this->post(route('owner.subscription.early-access'))->assertRedirect(route('owner.subscription'))
            ->assertSessionHas('sukses', 'Premium aktif sampai 27 Januari 2027.');
        $this->assertSame('premium', EntitlementRules::planKey(Subscription::withoutGlobalScopes()->latest('id')->first()));

        $this->travel(31)->days();
        $this->get(route('owner.subscription'))->assertDontSee('Mulai Premium gratis');
        $this->post(route('owner.subscription.early-access'))->assertSessionHasErrors('early_access');
        $this->assertSame(2, Subscription::withoutGlobalScopes()->where('idtenant', $this->tenant->id)->count());
    }

    public function test_a_basic_account_that_signs_up_afterwards_starts_premium_once(): void
    {
        $this->tenant->user->forceFill(['trial_used_at' => null])->save();
        EarlyAccessSignup::factory()->create(['email' => $this->tenant->user->email]);

        $this->actingAs($this->tenant->user)->get(route('owner.subscription'))->assertSee('Mulai Premium gratis');
        $this->post(route('owner.subscription.early-access'))->assertSessionHasNoErrors()->assertRedirect(route('owner.subscription'));
        $this->assertSame('premium', EntitlementRules::planKey(Subscription::withoutGlobalScopes()->latest('id')->first()));

        $this->travel(31)->days();
        $this->post(route('owner.subscription.early-access'))->assertSessionHasErrors('early_access');
    }

    public function test_an_account_without_a_verified_email_gets_no_early_access_trial(): void
    {
        EarlyAccessSignup::factory()->create(['email' => $this->tenant->user->email]);
        $this->tenant->user->forceFill(['trial_used_at' => null, 'email_verified_at' => null])->save();

        $this->assertFalse(app(StartEarlyAccessTrial::class)->isOffered($this->tenant->fresh()));
    }

    public function test_the_offer_needs_a_sign_up_an_open_window_and_no_running_plan(): void
    {
        $this->formerTrial();
        $refused = fn () => $this->actingAs($this->tenant->user)->post(route('owner.subscription.early-access'))->assertSessionHasErrors('early_access');
        $refused();

        EarlyAccessSignup::factory()->create(['email' => $this->tenant->user->email]);
        $paid = $this->givePlan($this->tenant, 'small');
        $refused();
        $paid->update(['status' => 'expired', 'langganan_berakhir' => now()->subDay()]);

        $this->travelTo(Carbon::parse('2027-02-01 00:00:00', 'Asia/Jakarta'));
        $refused();
    }

    public function test_an_account_that_had_premium_from_a_code_gets_no_second_trial(): void
    {
        EarlyAccessSignup::factory()->create(['email' => $this->tenant->user->email]);
        TrialCode::create(['code' => 'COBA', 'trial_days' => 7, 'max_uses' => 5, 'expires_at' => now()->addMonth()]);
        app(RedeemTrialCode::class)->execute($this->tenant, 'COBA');
        $this->travel(8)->days();

        $this->actingAs($this->tenant->user->fresh())->post(route('owner.subscription.early-access'))->assertSessionHasErrors('early_access');
    }
}
