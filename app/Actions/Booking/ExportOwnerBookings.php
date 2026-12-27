<?php

namespace App\Actions\Booking;

use App\Models\Service;
use App\Models\Tenant;
use App\Support\CsvCell;
use App\Support\TenantContext;
use Carbon\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ExportOwnerBookings
{
    public function __construct(private ListOwnerBookings $bookings) {}

    /** @param array<string, mixed> $filters */
    public function execute(Tenant $tenant, array $filters, bool $canReview): StreamedResponse
    {
        // An export without a tab keeps exporting every booking; only the page opens on Perlu tindakan.
        $filters['tab'] ??= $filters['status'] ?? 'all';
        $query = $this->bookings->tab($this->bookings->query($tenant, $filters), $tenant, $this->bookings->selectedTab($filters), $canReview)
            ->orderBy('tanggalbooking', $filters['sort'] ?? 'desc')
            ->orderBy('jam', $filters['sort'] ?? 'desc')->orderBy('bookings.id');

        return response()->streamDownload(fn () => app(TenantContext::class)->run((int) $tenant->id, function () use ($query): void {
            $file = fopen('php://output', 'w');
            if ($file === false) {
                return;
            }
            fputcsv($file, ['Kode booking', 'Pelanggan', 'Nomor HP', 'Email', 'Layanan', 'Tanggal', 'Jam', 'Dibayar'], escape: '');
            foreach ($query->lazy(500) as $booking) {
                $service = $booking->layanan;
                fputcsv($file, CsvCell::row([
                    $booking->booking_code, $booking->namapelanggan, $booking->nomorhp, $booking->email,
                    $service instanceof Service ? $service->namalayanan : null, Carbon::parse($booking->tanggalbooking)->toDateString(),
                    $booking->jam, $this->bookings->paidAmount($booking),
                ]), escape: '');
            }
            fclose($file);
        }), 'bookings.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
