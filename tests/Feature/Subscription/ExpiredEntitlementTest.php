<?php

namespace Tests\Feature\Subscription;

use App\Actions\Booking\ValidateBookingDate;
use App\Actions\Subscription\CreateTrialSubscription;
use App\Domain\Subscription\EntitlementRules;
use App\Models\Booking;
use App\Models\Plan;
use App\Models\Service;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ExpiredEntitlementTest extends TestCase
{
    use RefreshDatabase;

    public function test_expired_and_missing_subscriptions_fall_back_to_basic(): void
    {
        $this->travelTo(Carbon::parse('2026-11-04 10:00:00', 'Asia/Jakarta'));
        $plan = new Plan(['namapaket' => 'pro', 'isunlimited' => true]);
        $trial = new Subscription(['status' => 'trial', 'trial_berakhir' => now()->subDay()]);
        $trial->setRelation('plan', $plan);
        $paid = new Subscription(['status' => 'active', 'langganan_berakhir' => now()->subDay()]);
        $paid->setRelation('plan', $plan);
        $missingPlan = new Subscription(['status' => 'active']);
        $missingPlan->setRelation('plan', null);
        foreach ([$trial, $paid, null, $missingPlan] as $subscription) {
            $this->assertSame('basic', EntitlementRules::planKey($subscription));
            $this->assertFalse(EntitlementRules::canAccessFeature($subscription, 'analytics')['allowed']);
            $this->assertTrue(EntitlementRules::canCreateBooking($subscription, 49)['allowed']);
            $this->assertFalse(EntitlementRules::canCreateBooking($subscription, 50)['allowed']);
            $this->assertSame(1, EntitlementRules::staffLimit($subscription));
            $this->assertSame(0, EntitlementRules::teamLimit($subscription));
            $this->assertSame(1000, EntitlementRules::platformFee($subscription));
        }
    }

    public function test_badge_and_features_reject_an_expired_pro_plan_without_the_scheduler(): void
    {
        $this->travelTo(Carbon::parse('2026-11-04 10:00:00', 'Asia/Jakarta'));
        $subscription = new Subscription(['status' => 'trial', 'trial_berakhir' => now()->subDay()]);
        $subscription->setRelation('plan', new Plan(['namapaket' => 'pro']));
        $this->assertFalse(EntitlementRules::hasPaidPlan($subscription));
        $this->assertFalse(EntitlementRules::canAccessFeature($subscription, 'analytics')['allowed']);
        $subscription->trial_berakhir = now()->addDay();
        $this->assertTrue(EntitlementRules::hasPaidPlan($subscription));
        $this->assertTrue(EntitlementRules::canAccessFeature($subscription, 'analytics')['allowed']);
    }

    public function test_expired_owner_sees_renewal_banner_and_can_buy_a_plan(): void
    {
        $this->travelTo(Carbon::parse('2026-11-04 10:00:00', 'Asia/Jakarta'));
        $owner = User::factory()->create(['role' => 'owner', 'email_verified_at' => now()]);
        $tenant = Tenant::factory()->create(['iduser' => $owner->id]);
        $subscription = app(CreateTrialSubscription::class)->execute($tenant);
        $subscription->update(['trial_berakhir' => now()->subDay()]);
        $this->actingAs($owner)->get('/owner/dashboard')->assertOk()->assertSee('memakai paket Basic');
        $this->get('/owner/subscription')->assertOk();
    }

    public function test_basic_refuses_an_online_booking_above_the_monthly_quota_and_points_to_whatsapp(): void
    {
        $this->travelTo(Carbon::parse('2026-11-04 10:00:00', 'Asia/Jakarta'));
        config(['plans.basic.limits.bookings' => 1]);
        $tenant = Tenant::factory()->create();
        $service = Service::factory()->create(['idtenant' => $tenant->id]);
        Booking::factory()->create(['idtenant' => $tenant->id, 'idlayanan' => $service->id, 'status' => 'paid']);
        app(TenantContext::class)->setTenantId($tenant->id);
        try {
            app(ValidateBookingDate::class)->execute($tenant, $service, '2026-11-05');
            $this->fail('A business above its quota accepted a booking date.');
        } catch (ValidationException $exception) {
            $this->assertStringContainsString('WhatsApp', $exception->errors()['tanggal'][0]);
        }
    }
}
