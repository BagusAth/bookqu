<?php

declare(strict_types=1);

namespace App\Actions\Team;

use App\Domain\Team\TenantPermission;
use App\Models\User;
use App\Notifications\BookingQuotaNotification;
use App\Notifications\BookingStatusChangedOwnerNotification;
use App\Notifications\NewBookingOwnerNotification;
use App\Notifications\OwnerPayoutStatusChangedNotification;
use App\Notifications\PaymentRefundOwedOwnerNotification;
use App\Notifications\PlanChangeNotification;
use App\Notifications\RefundTeamNotification;
use App\Notifications\SubscriptionReminderNotification;
use App\Notifications\TrialExpiringNotification;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Notifications\DatabaseNotification;

/**
 * The notification centre (owner-portal.md §8.16): the member's visible notifications with an
 * unread filter and a type filter. Types the role may not see are neither listed nor offered as a
 * filter (AC-NTF-02, through GetVisibleNotifications and TenantPermission).
 */
final class GetNotificationsPage
{
    /** @var array<string, array{label: string, types: list<class-string>}> */
    public const CATEGORIES = [
        'booking' => ['label' => 'Booking', 'types' => [NewBookingOwnerNotification::class, BookingStatusChangedOwnerNotification::class]],
        'refund' => ['label' => 'Refund', 'types' => [RefundTeamNotification::class, PaymentRefundOwedOwnerNotification::class]],
        'pencairan' => ['label' => 'Pencairan', 'types' => [OwnerPayoutStatusChangedNotification::class]],
        'paket' => ['label' => 'Paket', 'types' => [TrialExpiringNotification::class, SubscriptionReminderNotification::class, BookingQuotaNotification::class, PlanChangeNotification::class]],
    ];

    /** What the page offers above the list: one word for several categories. */
    private const GROUPS = [
        'perlu' => ['label' => 'Perlu Anda', 'categories' => ['refund', 'paket']],
        'booking' => ['label' => 'Booking', 'categories' => ['booking']],
        'uang' => ['label' => 'Uang', 'categories' => ['refund', 'pencairan']],
    ];

    /** Events that wait for someone, per notification type; null means every event of that type. */
    private const NEEDS_YOU = [
        RefundTeamNotification::class => ['refund_request', 'refund_reminder', 'refund_failed'],
        PaymentRefundOwedOwnerNotification::class => null,
        TrialExpiringNotification::class => null,
        SubscriptionReminderNotification::class => null,
        BookingQuotaNotification::class => null,
    ];

    /** The word on the button, per category. */
    private const ACTIONS = ['refund' => 'Lihat refund', 'paket' => 'Lihat paket', 'pencairan' => 'Lihat saldo', 'booking' => 'Buka booking'];

    /** The category of a notification type, or null for one without a filter of its own. */
    public static function category(string $type): ?string
    {
        foreach (self::CATEGORIES as $key => $category) {
            if (in_array($type, $category['types'], true)) {
                return $key;
            }
        }

        return null;
    }

    public function __construct(private GetVisibleNotifications $getVisibleNotifications) {}

    /**
     * @return array{notifications: LengthAwarePaginator<int, array<string, mixed>>, filter: string, type: string|null, typeFilters: array<string, string>, groups: array<string, string>, unreadCount: int, needsYouCount: int}
     */
    public function execute(User $user, ?string $filter, ?string $type): array
    {
        $member = app(ResolveTenantMembership::class)->execute($user);
        $role = (string) ($member->role ?? '');
        $allowedTypes = TenantPermission::allowsRole($role, 'payouts.manage') ? null : TenantPermission::notificationTypes($role);

        $typeFilters = [];
        foreach (self::CATEGORIES as $key => $category) {
            if ($allowedTypes === null || array_intersect($category['types'], $allowedTypes) !== []) {
                $typeFilters[$key] = $category['label'];
            }
        }

        $groups = [];
        foreach (self::GROUPS as $key => $group) {
            if (array_intersect($group['categories'], array_keys($typeFilters)) !== []) {
                $groups[$key] = $group['label'];
            }
        }

        $filter = $filter === 'unread' ? 'unread' : 'all';
        $type = array_key_exists((string) $type, $typeFilters + $groups) ? (string) $type : null;

        $notifications = $this->getVisibleNotifications->execute($user)
            ->when($filter === 'unread', fn ($query) => $query->whereNull('read_at'))
            ->when($type === 'perlu', $this->whereNeedsYou(...))
            ->when($type !== null && $type !== 'perlu', fn ($query) => $query->whereIn('type', self::typesOf((string) $type)))
            ->latest()
            ->paginate(15)
            ->withQueryString()
            ->through(fn (DatabaseNotification $notification): array => $this->row($notification));

        return [
            'notifications' => $notifications,
            'filter' => $filter,
            'type' => $type,
            'typeFilters' => $typeFilters,
            'groups' => $groups,
            'needsYouCount' => $this->getVisibleNotifications->execute($user)->whereNull('read_at')->tap($this->whereNeedsYou(...))->count(),
            'unreadCount' => $this->getVisibleNotifications->execute($user)->whereNull('read_at')->count(),
        ];
    }

    /** @return list<class-string> the notification types of a group, or of one category */
    private static function typesOf(string $type): array
    {
        return array_merge(...array_map(fn (string $category): array => self::CATEGORIES[$category]['types'], self::GROUPS[$type]['categories'] ?? [$type]));
    }

    /** @param  Builder<DatabaseNotification>  $query */
    private function whereNeedsYou(Builder $query): void
    {
        $query->where(function (Builder $query): void {
            foreach (self::NEEDS_YOU as $type => $events) {
                $query->orWhere(fn (Builder $query) => $query->where('type', $type)
                    ->when($events !== null, fn (Builder $query) => $query->whereIn('data->event_type', $events)));
            }
        });
    }

    /** Whether this notification still asks the owner to decide or do something. */
    public static function needsYou(string $type, string $event): bool
    {
        return array_key_exists($type, self::NEEDS_YOU)
            && (self::NEEDS_YOU[$type] === null || in_array($event, self::NEEDS_YOU[$type], true));
    }

    /** The heading a notification stands under, in the list and in the bell. */
    public static function day(?CarbonInterface $createdAt): string
    {
        $createdAt = $createdAt?->copy()->timezone('Asia/Jakarta');

        return match (true) {
            $createdAt === null => 'Tanpa tanggal',
            $createdAt->isToday() => 'Hari ini',
            $createdAt->isYesterday() => 'Kemarin',
            $createdAt->gte(now('Asia/Jakarta')->startOfWeek(CarbonInterface::MONDAY)) => 'Minggu ini',
            default => 'Lebih lama',
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function row(DatabaseNotification $notification): array
    {
        /** @var array<string, mixed> $data */
        $data = (array) $notification->data;
        $category = self::category((string) $notification->type);
        $createdAt = $notification->created_at?->copy()->timezone('Asia/Jakarta')->locale('id');

        return [
            'id' => (string) $notification->id,
            'title' => (string) ($data['title'] ?? 'Pemberitahuan'),
            'message' => (string) ($data['message'] ?? ''),
            'day' => self::day($createdAt),
            'time' => $createdAt?->locale('id')->diffForHumans(),
            'dateTime' => $createdAt?->toIso8601String(),
            'timeLabel' => $createdAt?->locale('id')->translatedFormat($createdAt->isCurrentYear() ? 'j M, H.i' : 'j M Y, H.i'),
            'icon' => match ($category) {
                'booking' => 'calendar',
                'refund' => 'card',
                'pencairan' => 'wallet',
                'paket' => 'tag',
                default => 'bell',
            },
            'needsYou' => self::needsYou((string) $notification->type, (string) ($data['event_type'] ?? '')),
            'actionLabel' => self::ACTIONS[$category] ?? 'Lihat',
            'unread' => $notification->read_at === null,
            'readUrl' => route('owner.notifications.read', $notification->id),
            'destroyUrl' => route('owner.notifications.destroy', $notification->id),
        ];
    }
}
