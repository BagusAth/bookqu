<?php

namespace Tests\Feature\Team;

use App\Actions\Subscription\CreateTrialSubscription;
use App\Models\Booking;
use App\Models\Tenant;
use App\Models\TenantMember;
use App\Notifications\NewBookingOwnerNotification;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/** The notification list belongs to the current membership (FR-NOTIFICATION-005, FR-TEAM-003). */
class MembershipNotificationScopeTest extends TestCase
{
    use RefreshDatabase;

    public function test_member_sees_only_notifications_of_the_current_business(): void
    {
        $this->travelTo(Carbon::parse('2026-11-04 10:00:00', 'Asia/Jakarta'));
        [$first, $second] = [Tenant::factory()->create(), Tenant::factory()->create()];
        foreach ([$first, $second] as $tenant) {
            app(CreateTrialSubscription::class)->execute($tenant);
        }
        $membership = TenantMember::factory()->create(['idtenant' => $first->id, 'role' => 'manajer']);
        $user = $membership->user;
        Notification::sendNow($user, new NewBookingOwnerNotification(Booking::factory()->create(['idtenant' => $first->id, 'namapelanggan' => 'Pelanggan Pertama'])), ['database']);
        $earlier = $user->notifications()->sole();
        $this->actingAs($user)->getJson('/owner/notifications')->assertOk()->assertSee('Pelanggan Pertama')->assertJsonPath('unread_count', 1);

        $this->travel(1)->days();
        $membership->update(['revoked_at' => now()]);
        TenantMember::factory()->create(['idtenant' => $second->id, 'iduser' => $user->id, 'role' => 'manajer', 'accepted_at' => now()]);
        $this->travel(1)->minutes();
        Notification::sendNow($user, new NewBookingOwnerNotification(Booking::factory()->create(['idtenant' => $second->id, 'namapelanggan' => 'Pelanggan Kedua'])), ['database']);

        $this->getJson('/owner/notifications')->assertOk()->assertDontSee('Pelanggan Pertama')->assertSee('Pelanggan Kedua')->assertJsonPath('unread_count', 1);
        $this->postJson('/owner/notifications/'.$earlier->id.'/read')->assertOk();
        $this->assertNull($earlier->fresh()->read_at);
    }
}
