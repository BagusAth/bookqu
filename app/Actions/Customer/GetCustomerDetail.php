<?php

declare(strict_types=1);

namespace App\Actions\Customer;

use App\Actions\Booking\GetBookingBadges;
use App\Domain\Customer\CustomerIdentity;
use App\Models\Booking;
use App\Models\CustomerNote;
use App\Models\Payment;
use App\Models\Tenant;
use App\Support\Rupiah;
use App\Support\ServiceArtwork;
use App\Support\TenantContext;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class GetCustomerDetail
{
    /**
     * Retrieve detailed customer profile, metrics, booking history, and payments.
     * IDOR-protected: identifier must belong to this tenant's bookings.
     *
     * @return array<string, mixed>
     */
    public function execute(Tenant $tenant, string $customerIdentifier): array
    {
        app(TenantContext::class)->setTenantId($tenant->id);

        $identifier = strtolower(trim($customerIdentifier));
        if ($identifier === '') {
            abort(400, 'Customer identifier diperlukan.');
        }

        $idtenant = $tenant->id;

        // IDOR guard
        $exists = DB::table('bookings')
            ->where('idtenant', $idtenant)
            ->where(function ($q) use ($identifier) {
                $q->whereRaw(CustomerIdentity::sql().' = ?', [$identifier]);
            })
            ->exists();

        if (! $exists) {
            abort(404, 'Customer tidak ditemukan.');
        }

        // Load full booking history for this identifier
        $bookings = Booking::where('idtenant', $idtenant)
            ->where(function ($q) use ($identifier) {
                $q->whereRaw(CustomerIdentity::sql().' = ?', [$identifier]);
            })
            ->with(['layanan', 'payment'])
            ->orderByDesc('tanggalbooking')
            ->orderByDesc('jam')
            ->get();

        if ($bookings->isEmpty()) {
            abort(404, 'Customer tidak ditemukan.');
        }

        $first = $bookings->first();

        // Rule 8, AC-PLG-02: the one spending rule shared with the Pelanggan list.
        $paidBookingIds = $bookings
            ->filter(fn ($b) => in_array($b->status, SumCustomerPayments::COUNTED_STATES, true))
            ->pluck('id');
        $totalSpent = app(SumCustomerPayments::class)->execute((int) $idtenant, [$identifier])[$identifier] ?? 0.0;

        $today = Carbon::today()->toDateString();
        $lastBooking = $bookings->first();
        $upcomingBooking = $bookings
            ->filter(fn ($b) => $b->tanggalbooking && $b->tanggalbooking->toDateString() >= $today && in_array($b->status, ['paid', 'pending']))
            ->sortBy('tanggalbooking')
            ->first();

        $servicesUsed = $bookings
            ->map(fn ($b) => $b->layanan?->namalayanan)
            ->filter()
            ->unique()
            ->values()
            ->toArray();

        $note = CustomerNote::where('idtenant', $idtenant)
            ->where('customer_identifier', $identifier)
            ->first();

        // Payment history (tenant-scoped)
        $allPaymentIds = $bookings->pluck('idpayment')
            ->concat(Payment::where('idtenant', $idtenant)->whereIn('idbooking', $bookings->pluck('id'))->pluck('id'))
            ->filter()
            ->unique()
            ->values();

        $payments = Payment::where('idtenant', $idtenant)
            ->where('tipe', 'booking')
            ->whereIn('id', $allPaymentIds)
            ->with(['bookings.layanan', 'booking.layanan'])
            ->orderByDesc('created_at')
            ->get()
            ->map(function ($p) {
                $groupBookings = $p->bookings->isNotEmpty() ? $p->bookings : ($p->booking ? collect([$p->booking]) : collect());
                $serviceNames = $groupBookings->map(fn ($b) => $b->layanan?->namalayanan)->filter()->unique()->implode(', ');
                $slots = $groupBookings->sortBy('jam')->map(fn ($b) => self::clock($b->jam))->implode(', ');

                return [
                    'order_id' => $p->order_id ?? $p->external_id ?? ('PAY-'.$p->id),
                    'booking_code' => $groupBookings->pluck('booking_code')->filter()->implode(', ') ?: '-',
                    'service' => $serviceNames ?: '-',
                    'slots' => $slots,
                    'jumlah' => Rupiah::format($p->jumlah),
                    'status' => $p->status,
                    'date' => $p->created_at ? ListCustomers::shortDate((string) $p->created_at) : null,
                ];
            });

        $badges = app(GetBookingBadges::class)->execute((int) $idtenant, $bookings->toBase());
        $bookingHistory = $bookings->map(fn ($b) => [
            'id' => $b->id,
            'code' => $b->booking_code ?? ('BKQ-'.$b->id),
            'service' => $b->layanan?->namalayanan ?? '-',
            'picture' => $b->layanan->picture_url ?? ServiceArtwork::urlFor(null),
            'price' => $b->priceLabel,
            'month' => substr((string) $b->getRawOriginal('tanggalbooking'), 0, 7),
            'date' => $b->tanggalbooking ? ListCustomers::shortDate((string) $b->tanggalbooking) : '-',
            'time' => $b->jam ? self::clock($b->jam) : '-',
            'status' => $b->status,
            'badge' => $badges[(int) $b->id],
            'notes' => $b->catatan ?: null,
        ])->values();

        $paidCount = $paidBookingIds->count();

        return [
            'identifier' => $identifier,
            'name' => $first->namapelanggan ?: 'Customer',
            'email' => $first->email ?: '-',
            'phone' => $first->nomorhp ?: '-',
            'first_seen' => ($firstSeen = $bookings->min('created_at')) ? ListCustomers::shortDate((string) $firstSeen) : '-',
            'total_bookings' => $bookings->count(),
            'total_spent' => $totalSpent,
            'formatted_spent' => Rupiah::format($totalSpent),
            'avg_transaction' => $paidCount > 0
                ? Rupiah::format($totalSpent / $paidCount)
                : Rupiah::format(0),
            'last_booking' => $lastBooking?->tanggalbooking ? ListCustomers::shortDate((string) $lastBooking->tanggalbooking) : '-',
            'upcoming_booking' => $upcomingBooking
                ? ListCustomers::shortDate((string) $upcomingBooking->tanggalbooking).' · '.self::clock($upcomingBooking->jam)
                : null,
            'services_used' => $servicesUsed,
            'notes' => $note?->notes ?? '',
            'bookings' => $bookingHistory,
            'payments' => $payments,
        ];
    }

    /** "09:00:00" as "09.00". */
    private static function clock(string $time): string
    {
        return str_replace(':', '.', substr($time, 0, 5));
    }
}
