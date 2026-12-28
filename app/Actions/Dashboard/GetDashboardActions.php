<?php

declare(strict_types=1);

namespace App\Actions\Dashboard;

use App\Actions\Schedule\GetScheduleOverview;
use App\Actions\Schedule\GetSlotRunway;
use App\Actions\Subscription\TenantHasFeature;
use App\Domain\Booking\BookingState;
use App\Domain\Booking\BookingTimeRange;
use App\Domain\Team\TenantPermission;
use App\Models\Booking;
use App\Models\RefundRequest;
use App\Models\Review;
use App\Models\Tenant;
use App\Models\TenantPayoutAccount;
use App\Models\User;
use App\Notifications\OwnerPayoutStatusChangedNotification;
use App\Support\DateIs;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

/**
 * What waits for a decision of the member on Beranda, by role (AC-BRD-04).
 */
final class GetDashboardActions
{
    public function __construct(private TenantHasFeature $hasFeature, private GetSlotRunway $getSlotRunway) {}

    /**
     * "Perlu tindakan" (AC-BRD-04): only items with a count, each linking to where it is resolved.
     *
     * @param  Collection<int, Booking>  $todayBookings
     * @param  array<int, BookingTimeRange>  $ranges
     * @return list<array<string, mixed>>
     */
    public function execute(Tenant $tenant, User $user, string $role, Collection $todayBookings, array $ranges, Carbon $now): array
    {
        $items = [];

        if (TenantPermission::allowsRole($role, 'refunds.decide')) {
            $open = RefundRequest::where('idtenant', $tenant->id)->where('status', 'open');
            $count = (clone $open)->count();
            $items[] = ($count === 1 ? $this->singleRefund($open->with('booking.layanan')->first()) : []) + ['key' => 'refunds', 'label' => 'Permintaan refund menunggu keputusan', 'url' => route('owner.bookings', ['tab' => 'action']),
                'count' => $count];
        }

        if (TenantPermission::allowsRole($role, 'bookings.cancel')) {
            $items[] = ['key' => 'cancellations', 'label' => 'Permintaan pembatalan dari Kasir', 'url' => route('owner.bookings').'#permintaan-pembatalan',
                'count' => DB::table('booking_cancellation_requests')->where('idtenant', $tenant->id)->where('status', 'pending')->count()];
        }

        if (TenantPermission::allowsRole($role, 'bookings.complete')) {
            $endedEarlier = Booking::where('idtenant', $tenant->id)->where('status', BookingState::STATUS_PAID)
                ->where(DateIs::before('tanggalbooking', Carbon::today()))->count();
            $endedToday = $todayBookings->filter(fn (Booking $booking): bool => $booking->status === BookingState::STATUS_PAID
                && $this->hasEnded($ranges[(int) $booking->id] ?? null, $now))->count();
            $items[] = ['key' => 'ended', 'label' => 'Sesi belum ditutup, semua tanggal', 'url' => route('owner.bookings', ['tab' => 'action']),
                'count' => $endedEarlier + $endedToday];
        }

        // T-39: only a member who can open slots sees this; for a Kasir it had no action.
        if (TenantPermission::allowsRole($role, 'schedule.manage')) {
            $short = collect($this->getSlotRunway->execute($tenant))->where('warning', true)->values();
            $items[] = ($short->count() === 1 ? self::singleService($short->first()) : []) + ['key' => 'slots', 'label' => 'Layanan yang perlu slot baru', 'url' => route('owner.schedule', ['tab' => 'slots']),
                'count' => $short->count()];
        }

        if (TenantPermission::allowsRole($role, 'reviews.manage') && $this->hasFeature->execute($tenant, 'reviews')) {
            $items[] = ['key' => 'reviews', 'label' => 'Ulasan bintang 3 atau kurang belum dibalas', 'url' => route('owner.reviews'),
                'count' => Review::where('idtenant', $tenant->id)->where('rating', '<=', 3)->whereNull('balasan')->count()];
        }

        if (TenantPermission::allowsRole($role, 'payouts.manage') && Route::has('owner.payments')) {
            $items[] = ['key' => 'payout-account', 'label' => 'Rekening pencairan belum disimpan', 'url' => route('owner.payments', ['tab' => 'rekening']),
                'count' => TenantPayoutAccount::where('idtenant', $tenant->id)->exists() ? 0 : 1];
            $items[] = ['key' => 'payouts', 'label' => 'Perubahan status pencairan', 'url' => route('owner.payments', ['tab' => 'saldo']),
                'count' => $user->unreadNotifications()->where('type', OwnerPayoutStatusChangedNotification::class)->count()];
        }

        return array_values(array_map(
            fn (array $item): array => $item + self::wording($item['key'], $item['count']),
            array_filter($items, fn (array $item): bool => $item['count'] > 0),
        ));
    }

    /**
     * @param  array<string, mixed>  $service  a row of GetSlotRunway
     * @return array{title: string, detail: string, icon: string}
     */
    private static function singleService(array $service): array
    {
        return [
            'title' => $service['service'].($service['reason'] === GetSlotRunway::REASON_ENDING ? ' hampir habis slot' : ' kehabisan slot'),
            'detail' => Str::ucfirst(GetScheduleOverview::problem($service)).'.',
            'icon' => 'clock',
        ];
    }

    /** @return array<string, string> */
    private function singleRefund(?RefundRequest $request): array
    {
        $booking = $request?->booking;

        return $booking === null ? [] : [
            'title' => $booking->namapelanggan.' minta refund',
            'detail' => ($booking->layanan->namalayanan ?? 'Layanan dihapus').', '.Carbon::parse($booking->tanggalbooking)->locale('id')->translatedFormat('l, j M').'.',
            'icon' => 'wallet',
        ];
    }

    /**
     * Without an icon the count stands in its place.
     *
     * @return array{title: string, detail: string, verb: string, icon: string|null}
     */
    private static function wording(string $key, int $count): array
    {
        [$title, $detail, $verb, $icon] = match ($key) {
            'refunds' => ['Permintaan refund', 'Pelanggan menunggu keputusan Anda.', 'Putuskan', null],
            'cancellations' => ['Permintaan pembatalan', 'Diajukan Kasir, menunggu keputusan Anda.', 'Putuskan', null],
            'ended' => ['Sesi belum ditutup', 'Semua tanggal. Tandai selesai atau tidak datang.', 'Tandai', null],
            'payout-account' => ['Simpan rekening pencairan', 'Supaya uang booking online bisa dicairkan.', 'Simpan', 'wallet'],
            'slots' => ['Layanan perlu slot baru', 'Jam kosongnya habis atau hampir habis.', 'Buka slot', null],
            'reviews' => ['Ulasan bintang 1–3 belum dibalas', 'Pelanggan kurang puas menunggu jawaban Anda.', 'Balas', null],
            default => ['Status pencairan berubah', $count.' pembaruan belum Anda baca.', 'Lihat', 'wallet'],
        };

        return compact('title', 'detail', 'verb', 'icon');
    }

    private function hasEnded(?BookingTimeRange $range, Carbon $now): bool
    {
        $end = $range?->endTime();

        return $end !== null && $end <= $now->format('H:i');
    }
}
