<?php

namespace App\Domain\Team;

use App\Notifications\BookingQuotaNotification;
use App\Notifications\BookingStatusChangedOwnerNotification;
use App\Notifications\NewBookingOwnerNotification;
use App\Notifications\OwnerPayoutStatusChangedNotification;
use App\Notifications\OwnerWebhookFailed;
use App\Notifications\PaymentRefundOwedOwnerNotification;
use App\Notifications\PayoutAccountChangedNotification;
use App\Notifications\PlanChangeNotification;
use App\Notifications\RefundTeamNotification;
use App\Notifications\SubscriptionReminderNotification;
use App\Notifications\TrialExpiringNotification;
use App\Notifications\WeeklySummaryNotification;

final class TenantPermission
{
    private const COUNTER = ['dashboard.view', 'calendar.view', 'bookings.view', 'bookings.walkin', 'bookings.settle', 'bookings.complete', 'bookings.no_show', 'bookings.reschedule', 'customers.view', 'customers.manage', 'account.manage', 'notifications.view', 'help.view'];

    private const MANAGEMENT = ['bookings.cancel', 'refunds.decide', 'services.manage', 'schedule.manage', 'booking-page.manage', 'promos.manage', 'reviews.manage', 'reports.view', 'settings.manage', 'integrations.manage', 'revenue.view', 'units.manage'];

    private const OWNER = ['payouts.manage', 'subscription.manage', 'team.manage', 'business.delete'];

    public static function isOwnerRole(string $role): bool
    {
        return $role === 'pemilik';
    }

    /** @return list<string> roles a Pemilik can give to a team account */
    public static function teamRoles(): array
    {
        return ['kasir', 'manajer'];
    }

    public static function label(string $role): string
    {
        return ucfirst($role);
    }

    public static function allowsRole(string $role, string $ability): bool
    {
        $abilities = match ($role) {
            'pemilik' => [...self::COUNTER, ...self::MANAGEMENT, ...self::OWNER],
            'manajer' => [...self::COUNTER, ...self::MANAGEMENT],
            'kasir' => [...self::COUNTER, 'bookings.request-cancel'],
            default => [],
        };

        return in_array($ability, $abilities, true);
    }

    public static function routeAbility(string $name, string $method, mixed $status = null): ?string
    {
        $route = preg_replace('/^owner\./', '', $name);
        if ($route === 'bookings.status') {
            return match ($status) {
                'cancelled' => 'bookings.cancel', 'paid' => 'bookings.settle', 'completed' => 'bookings.complete', 'no_show' => 'bookings.no_show', default => null
            };
        }
        if ($route === 'settings.account.delete') {
            return 'business.delete';
        }
        // The member's own account, sign-in methods included: every role manages its own.
        if ($route === 'settings.account' || $route === 'settings.notification-preferences' || str_starts_with((string) $route, 'settings.account.')) {
            return 'account.manage';
        }
        if ($route === 'settings' && $method === 'GET') {
            return 'account.manage';
        }
        $prefix = explode('.', (string) $route)[0];

        return match ($prefix) {
            'dashboard' => 'dashboard.view', 'calendar' => 'calendar.view',
            'bookings' => match ($route) {
                'bookings.cancellation-requests.store' => 'bookings.request-cancel',
                'bookings.cancellation-requests.decide' => 'bookings.cancel',
                'bookings.create', 'bookings.walkin', 'bookings.walkin-slots', 'bookings.recurring.preview', 'bookings.recurring.store' => 'bookings.walkin','bookings.reschedule' => 'bookings.reschedule',
                'bookings.complete-many' => 'bookings.complete',default => 'bookings.view'
            },
            'customers' => $method === 'GET' ? 'customers.view' : 'customers.manage',
            'services','categories','resources','additional-items' => 'services.manage',
            'schedule' => 'schedule.manage','schedule-report','analytics' => 'reports.view',
            'vouchers' => 'promos.manage','reviews' => 'reviews.manage','landing-page' => 'booking-page.manage',
            'payouts','payout-accounts' => 'payouts.manage','checkout','subscription' => 'subscription.manage',
            'notifications' => 'notifications.view','help' => 'help.view','team' => 'team.manage',
            // BQ-128: the shell search finds bookings and customers, which every role may view
            'search' => 'bookings.view',
            'settings' => match ($route) {
                'settings.balance' => 'payouts.manage',
                default => str_starts_with((string) $route, 'settings.integrations.') || $route === 'settings.integrations' ? 'integrations.manage' : 'settings.manage',
            },
            'units' => 'units.manage', 'promos' => 'promos.manage', 'booking-page' => 'booking-page.manage',
            'payments' => 'payouts.manage', 'reports' => 'reports.view', 'api' => 'integrations.manage',
            'integrations' => 'integrations.manage', 'refunds' => 'refunds.decide',
            'profile' => 'settings.manage',default => null,
        };
    }

    public static function notificationAbility(string $event): ?string
    {
        return match ($event) {
            'new_booking','cancelled','rescheduled','completed','status_updated','status_change' => 'bookings.view',
            'refund_request', 'refund_reminder', 'refund_processed', 'refund_failed' => 'refunds.decide',
            'payout_requested','payout_approved','payout_rejected','refund_owed' => 'payouts.manage',
            'trial_expiring','subscription_expiring','subscription' => 'subscription.manage',
            default => null,
        };
    }

    /**
     * The ability a team member needs to receive each notification. A class missing here is never delivered to one.
     *
     * @return array<string, string>
     */
    public static function notificationMap(): array
    {
        return [
            OwnerWebhookFailed::class => 'integrations.manage',
            RefundTeamNotification::class => 'refunds.decide',
            NewBookingOwnerNotification::class => 'bookings.view',
            BookingStatusChangedOwnerNotification::class => 'bookings.view',
            OwnerPayoutStatusChangedNotification::class => 'payouts.manage',
            PaymentRefundOwedOwnerNotification::class => 'payouts.manage',
            PayoutAccountChangedNotification::class => 'payouts.manage',
            TrialExpiringNotification::class => 'subscription.manage',
            SubscriptionReminderNotification::class => 'subscription.manage',
            // Carries revenue figures for the business owner only (FR-NOTIFICATION-008)
            WeeklySummaryNotification::class => 'payouts.manage',
            BookingQuotaNotification::class => 'subscription.manage',
            PlanChangeNotification::class => 'subscription.manage',
        ];
    }

    /** @return list<string> */
    public static function notificationTypes(string $role): array
    {
        return array_keys(array_filter(self::notificationMap(), fn (string $ability) => self::allowsRole($role, $ability)));
    }
}
