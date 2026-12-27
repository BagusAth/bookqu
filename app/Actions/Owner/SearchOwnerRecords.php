<?php

declare(strict_types=1);

namespace App\Actions\Owner;

use App\Actions\Booking\GetBookingBadges;
use App\Actions\Subscription\TenantHasFeature;
use App\Models\Booking;
use App\Models\Customer;
use App\Models\Tenant;
use App\Support\ServiceArtwork;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Route;

/**
 * Global owner search (BQ-128, FR-SHELL-002): booking code, customer name or phone, within the
 * current business only (INV-TEN-01). Results open the booking or customer panel once their
 * endpoints exist (BQ-135, BQ-137); until then they link to the Booking and Pelanggan lists.
 */
final class SearchOwnerRecords
{
    private const LIMIT = 5;

    public function __construct(private TenantHasFeature $hasFeature, private GetBookingBadges $badges) {}

    public const MIN_LENGTH = 2;

    /**
     * @return array{bookings: list<array<string, mixed>>, customers: list<array<string, mixed>>}
     */
    public function execute(Tenant $tenant, string $query): array
    {
        $query = trim($query);
        if (mb_strlen($query) < self::MIN_LENGTH) {
            return ['bookings' => [], 'customers' => []];
        }

        $withCustomerPages = $this->hasFeature->execute($tenant, 'customers');
        $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $query).'%';
        $digits = preg_replace('/\D+/', '', $query) ?? '';

        $matches = Booking::query()
            ->with(['layanan:id,namalayanan,image_url', 'payment:id,status'])
            ->where('idtenant', $tenant->id)
            ->where(function ($builder) use ($like, $digits): void {
                $builder->where('booking_code', 'like', $like)
                    ->orWhere('namapelanggan', 'like', $like);
                if (strlen($digits) >= 4) {
                    $builder->orWhere('nomorhp', 'like', '%'.$digits.'%');
                }
            })
            ->orderByDesc('tanggalbooking')
            ->orderByDesc('id')
            ->limit(self::LIMIT)
            ->get(['id', 'idlayanan', 'booking_code', 'namapelanggan', 'email', 'nomorhp', 'tanggalbooking', 'jam', 'status', 'idpayment']);

        $badges = $this->badges->execute((int) $tenant->id, $matches->toBase());
        $bookings = $matches->map(fn (Booking $booking): array => [
            'code' => (string) $booking->booking_code,
            'customer' => (string) $booking->namapelanggan,
            'service' => (string) ($booking->layanan->namalayanan ?? ''),
            'picture' => $booking->layanan->picture_url ?? ServiceArtwork::urlFor(null),
            'date' => Carbon::parse((string) $booking->tanggalbooking)->locale('id')->translatedFormat('j M Y'),
            'time' => str_replace(':', '.', substr((string) $booking->jam, 0, 5)),
            'status' => array_combine(['label', 'tone'], $badges[(int) $booking->id]),
            'panel_url' => Route::has('owner.bookings.panel') ? route('owner.bookings.panel', $booking->id) : null,
            'href' => route('owner.bookings', ['katakunci' => $booking->booking_code]),
        ])->values()->all();

        $customers = Customer::query()
            ->where('idtenant', $tenant->id)
            ->whereHas('bookings')
            ->where(function ($builder) use ($like, $digits): void {
                $builder->where('name', 'like', $like);
                if (strlen($digits) >= 4) {
                    $builder->orWhere('phone', 'like', '%'.$digits.'%');
                }
            })
            ->orderByDesc('updated_at')->orderByDesc('id')
            ->limit(self::LIMIT)
            ->get()
            ->map(fn (Customer $customer): array => [
                'name' => $customer->name,
                'phone' => (string) $customer->phone,
                'email' => $customer->email,
                'panel_url' => $withCustomerPages ? route('owner.customers.panel', ['identifier' => $customer->identity]) : null,
                'href' => $withCustomerPages
                    ? route('owner.customers', ['search' => $customer->name])
                    : route('owner.bookings', ['katakunci' => $customer->name]),
            ])->values()->all();

        return ['bookings' => $bookings, 'customers' => $customers];
    }
}
