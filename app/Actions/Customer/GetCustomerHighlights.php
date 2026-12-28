<?php

declare(strict_types=1);

namespace App\Actions\Customer;

use App\Domain\Booking\BookingState;
use App\Models\Service;
use App\Models\Tenant;
use App\Support\Rupiah;
use App\Support\ServiceArtwork;
use Carbon\Carbon;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * The people worth a look above the customer list (owner-portal.md §8.5): who books most often and who comes next.
 * Each is one row, however many customers the business has.
 */
final class GetCustomerHighlights
{
    public function __construct(private SumCustomerPayments $sumCustomerPayments) {}

    /**
     * @return array{
     *     most: array{name: string, bookings: int, spent: string|null, panel_url: string}|null,
     *     next: array{name: string, when: string, service: string, picture: string, panel_url: string}|null,
     * }
     */
    public function execute(Tenant $tenant, bool $canViewRevenue): array
    {
        return ['most' => $this->mostBookings($tenant, $canViewRevenue), 'next' => $this->nextVisitor($tenant)];
    }

    /** @return array{name: string, bookings: int, spent: string|null, panel_url: string}|null */
    private function mostBookings(Tenant $tenant, bool $canViewRevenue): ?array
    {
        // Counts on the index `bookings_tenant_customer_idx`; the name is read for the one row that is left.
        $top = DB::table('bookings')->where('idtenant', $tenant->id)->whereNotNull('idcustomer')
            ->select('idcustomer')->selectRaw('COUNT(*) AS total, MAX(tanggalbooking) AS latest')
            ->groupBy('idcustomer')->orderByDesc('total')->orderByDesc('latest')->orderBy('idcustomer')->first();
        $customer = $top === null ? null : DB::table('customers')->where('idtenant', $tenant->id)->where('id', $top->idcustomer)->first(['id', 'name', 'identity']);
        if ($top === null || $customer === null) {
            return null;
        }

        return [
            'name' => (string) $customer->name ?: 'Tanpa nama',
            'bookings' => (int) $top->total,
            'spent' => $canViewRevenue ? Rupiah::format($this->sumCustomerPayments->execute((int) $tenant->id, [(int) $customer->id])[(int) $customer->id] ?? 0) : null,
            'panel_url' => route('owner.customers.panel', ['identifier' => (string) $customer->identity]),
        ];
    }

    /** @return array{name: string, when: string, service: string, picture: string, panel_url: string}|null */
    private function nextVisitor(Tenant $tenant): ?array
    {
        $now = Carbon::now('Asia/Jakarta');
        [$today, $tomorrow] = [$now->toDateString(), $now->copy()->addDay()->toDateString()];

        $next = DB::table('bookings')
            ->join('customers', 'customers.id', '=', 'bookings.idcustomer')
            ->where('bookings.idtenant', $tenant->id)->where('customers.idtenant', $tenant->id)
            ->whereIn('bookings.status', [BookingState::STATUS_PENDING, BookingState::STATUS_PAID])
            ->where('bookings.tanggalbooking', '>=', $today)
            ->where(fn (Builder $ahead) => $ahead->where('bookings.tanggalbooking', '>=', $tomorrow)->orWhere('bookings.jam', '>=', $now->format('H:i:s')))
            ->orderBy('bookings.tanggalbooking')->orderBy('bookings.jam')->orderBy('bookings.id')
            ->first(['customers.name', 'customers.identity', 'bookings.tanggalbooking', 'bookings.jam', 'bookings.idlayanan']);
        if ($next === null) {
            return null;
        }

        $service = Service::where('idtenant', $tenant->id)->find($next->idlayanan);
        $date = substr((string) $next->tanggalbooking, 0, 10);
        $day = match ($date) {
            $today => 'Hari ini',
            $tomorrow => 'Besok',
            default => ListCustomers::shortDate($date),
        };

        return [
            'name' => (string) $next->name ?: 'Tanpa nama',
            'when' => $day.', '.str_replace(':', '.', substr((string) $next->jam, 0, 5)),
            'service' => (string) $service?->namalayanan,
            'picture' => $service->picture_url ?? ServiceArtwork::urlFor(null, $tenant->jenisbisnis),
            'panel_url' => route('owner.customers.panel', ['identifier' => (string) $next->identity]),
        ];
    }
}
