<?php

namespace App\Domain\Notifications;

use App\Domain\Team\TenantPermission;
use App\Models\User;
use App\Notifications\BookingQuotaNotification;
use App\Notifications\BookingStatusChangedOwnerNotification;
use App\Notifications\NewBookingOwnerNotification;
use App\Notifications\OwnerPayoutStatusChangedNotification;
use App\Notifications\PaymentRefundOwedOwnerNotification;
use App\Notifications\RefundTeamNotification;
use App\Notifications\SubscriptionReminderNotification;
use App\Notifications\TrialExpiringNotification;
use App\Notifications\WeeklySummaryNotification;
use Illuminate\Notifications\Notification;

final class NotificationPreferences
{
    public const EVENTS = ['new_booking', 'payment_success', 'cancellation', 'reschedule', 'refund_request', 'payout_status', 'plan_status', 'weekly_summary'];

    /** Sent to every member who may decide on it; all other events go to the account of the business owner only. */
    private const TEAM_EVENTS = ['refund_request' => RefundTeamNotification::class];

    /** @return list<string> the events this role is really notified about, so a switch never promises mail that is not sent */
    public static function eventsFor(string $role): array
    {
        if (TenantPermission::isOwnerRole($role)) {
            return self::EVENTS;
        }

        return array_keys(array_intersect(self::TEAM_EVENTS, TenantPermission::notificationTypes($role)));
    }

    public static function allowsMail(User $user, Notification $notification): bool
    {
        $event = match (true) {
            $notification instanceof NewBookingOwnerNotification => 'new_booking',
            $notification instanceof BookingStatusChangedOwnerNotification => match ($notification->action) {
                'paid' => 'payment_success',
                'cancelled' => 'cancellation',
                'rescheduled' => 'reschedule',
                default => null,
            },
            $notification instanceof RefundTeamNotification, $notification instanceof PaymentRefundOwedOwnerNotification => 'refund_request',
            $notification instanceof OwnerPayoutStatusChangedNotification => 'payout_status',
            $notification instanceof SubscriptionReminderNotification, $notification instanceof TrialExpiringNotification,
            $notification instanceof BookingQuotaNotification => 'plan_status',
            $notification instanceof WeeklySummaryNotification => 'weekly_summary',
            default => null,
        };

        return $event === null || ($user->notification_preferences[$event] ?? true);
    }
}
