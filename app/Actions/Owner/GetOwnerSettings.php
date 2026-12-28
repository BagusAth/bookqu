<?php

declare(strict_types=1);

namespace App\Actions\Owner;

use App\Actions\Integrations\GetOwnerIntegrations;
use App\Actions\Integrations\ManageOwnerApiCredentials;
use App\Actions\Team\GetOwnerTeam;
use App\Actions\Team\ManageTeam;
use App\Actions\Team\ResolveTenantMembership;
use App\Domain\Booking\BookingRules;
use App\Domain\Modules\ModuleRelease;
use App\Domain\Notifications\NotificationPreferences;
use App\Domain\Subscription\EntitlementRules;
use App\Domain\Team\TenantPermission;
use App\Infrastructure\Integrations\GoogleCalendar;
use App\Models\Service;
use App\Models\Tenant;
use App\Models\User;
use App\Policies\TenantResourcePolicy;
use App\Support\CustomerBookingRoutes;
use Illuminate\Support\Facades\DB;

final class GetOwnerSettings
{
    /** @return array<string, mixed> */
    public function execute(Tenant $tenant, ?User $user, string $requestedTab): array
    {
        $policy = app(TenantResourcePolicy::class);
        $canManageBusiness = $user !== null && $policy->ability($user, 'settings.manage');

        $canDeleteBusiness = $user !== null && $policy->ability($user, 'business.delete');
        $canManageTeam = $tenant->exists && $user !== null && $policy->ability($user, 'team.manage');
        $canManageIntegrations = $tenant->exists && $user !== null && $policy->ability($user, 'integrations.manage');
        $accountUser = $user;
        $tabs = $canManageBusiness ? ['profile' => 'Profil bisnis', 'policy' => 'Kebijakan booking'] : [];
        $tabs['notifications'] = 'Notifikasi';
        $subscription = $tenant->exists ? $tenant->subscription : null;
        $requestedTab = $requestedTab === 'integrations' ? 'integrasi' : $requestedTab;
        $showIntegrations = $canManageIntegrations && ModuleRelease::state('integrations') === 'released'
            && EntitlementRules::canAccessFeature($subscription, 'integrations')['allowed'];
        $showApi = $canManageIntegrations && ModuleRelease::state('api') === 'released'
            && EntitlementRules::canAccessFeature($subscription, 'api')['allowed'];

        // A tab above the plan stays visible and holds the offer; its content is only read when the plan allows it.
        if ($canManageIntegrations && ModuleRelease::state('integrations') === 'released') {
            $tabs['integrasi'] = 'Integrasi';
        }
        if ($canManageIntegrations && ModuleRelease::state('api') === 'released') {
            $tabs['api'] = 'API';
        }
        $tabs['account'] = 'Akun';
        if ($canManageTeam && ModuleRelease::state('team') === 'released') {
            $tabs['tim'] = 'Tim';
        }
        if ($requestedTab === 'tim') {
            abort_unless($canManageTeam, 403);
            abort_unless(isset($tabs['tim']), 404);
        }
        if (in_array($requestedTab, ['integrasi', 'api'], true)) {
            abort_unless(isset($tabs[$requestedTab]), 403);
        }
        $tab = isset($tabs[$requestedTab]) ? $requestedTab : ($canManageBusiness ? 'profile' : 'account');
        $storefrontUrl = $tenant->slug ? CustomerBookingRoutes::url('customer.booking.program', $tenant->slug) : null;

        $bookingPolicy = [
            'refunds_enabled' => (bool) $tenant->refunds_enabled,
            'cancel_before_hours' => $tenant->cancel_before_hours ?? 24,
            'reschedule_before_hours' => $tenant->reschedule_before_hours ?? 24,
            'booking_min_lead_hours' => $tenant->booking_min_lead_hours ?? 0,
            'booking_max_days_ahead' => BookingRules::maximumAdvanceDays($tenant),
            'booking_buffer_minutes' => $tenant->booking_buffer_minutes ?? 0,
            'auto_complete_bookings' => (bool) ($tenant->auto_complete_bookings ?? true),
        ];
        $notificationEvents = [
            'new_booking' => ['Booking baru', null], 'payment_success' => ['Pembayaran berhasil', null],
            'cancellation' => ['Pembatalan', null], 'reschedule' => ['Pindah jadwal', null],
            'refund_request' => ['Pengajuan refund', 'Menunggu keputusan Anda'],
            'payout_status' => ['Status pencairan', 'Disetujui, ditransfer, atau ditolak'], 'plan_status' => ['Status paket', 'Sebelum paket berakhir'],
            'weekly_summary' => ['Ringkasan mingguan', null],
        ];
        $role = $user === null ? '' : (string) app(ResolveTenantMembership::class)->execute($user)?->role;
        $notificationEvents = array_intersect_key($notificationEvents, array_flip(NotificationPreferences::eventsFor($role)));
        $hasAutomation = EntitlementRules::canAccessFeature($subscription, 'automation-basic')['allowed'];
        // Only the business owner account receives the weekly summary (FR-NOTIFICATION-008).
        if ($user === null || (int) $tenant->iduser !== (int) $user->id || ! $hasAutomation) {
            unset($notificationEvents['weekly_summary']);
        }
        $notificationPreferences = $user?->getAttribute('notification_preferences') ?? [];

        $roleLabel = $role === '' ? 'Anggota' : (TenantPermission::isOwnerRole($role) ? 'Pemilik' : TenantPermission::label($role));

        $data = compact(
            'tenant', 'accountUser', 'canDeleteBusiness', 'canManageTeam', 'tabs', 'tab',
            'storefrontUrl', 'bookingPolicy', 'notificationEvents', 'notificationPreferences', 'hasAutomation', 'roleLabel',
        );

        if ($tab === 'tim') {
            $data += app(GetOwnerTeam::class)->execute($tenant, app(ManageTeam::class));
        }
        if ($tab === 'integrasi') {
            $data['integrationsAllowed'] = $showIntegrations;
            $data += $showIntegrations ? app(GetOwnerIntegrations::class)->execute($tenant, app(GoogleCalendar::class)) : [];
        }
        if ($tab === 'api') {
            $data['apiAllowed'] = $showApi;
            $data += $showApi ? app(ManageOwnerApiCredentials::class)->overview($tenant) : [];
        }
        if ($tab === 'notifications') {
            $data['notificationGroups'] = $this->notificationGroups($notificationEvents);
            $data['sampleService'] = $tenant->exists ? Service::where('idtenant', $tenant->id)->where('is_active', true)->orderBy('id')->value('namalayanan') : null;
        }
        if ($tab === 'profile') {
            $data['profileImage'] = $tenant->exists
                ? $tenant->banner_url ?? Service::where('idtenant', $tenant->id)->where('is_active', true)->orderBy('id')->first()?->picture_url
                : null;
        }
        if ($tab === 'account' && $canDeleteBusiness) {
            $data['deletion'] = $this->deletion($tenant);
        }

        return $data;
    }

    /**
     * The events of this member under the topic they belong to; a topic without an event is left out.
     *
     * @param  array<string, array{string, ?string}>  $events
     * @return list<array{title: string, icon: string, tone: string, events: array<string, array{string, ?string}>}>
     */
    private function notificationGroups(array $events): array
    {
        $groups = [];
        foreach ([
            ['Booking', 'bookings', 'brand', ['new_booking', 'cancellation', 'reschedule']],
            ['Uang', 'wallet', 'data', ['payment_success', 'refund_request', 'payout_status']],
            ['Paket', 'card', 'now', ['plan_status']],
        ] as [$title, $icon, $tone, $keys]) {
            $own = array_intersect_key($events, array_flip($keys));
            if ($own !== []) {
                $groups[] = ['title' => $title, 'icon' => $icon, 'tone' => $tone, 'events' => $own];
            }
        }

        return $groups;
    }

    /**
     * What deleting the business takes with it, so the owner sees it before confirming.
     *
     * @return array{customers: int, bookings: int, balance: float}
     */
    private function deletion(Tenant $tenant): array
    {
        $bookings = DB::table('bookings')->where('idtenant', $tenant->id);

        return [
            'customers' => (clone $bookings)->distinct()->count('email'),
            'bookings' => $bookings->count(),
            'balance' => (float) $tenant->saldo_platform,
        ];
    }
}
