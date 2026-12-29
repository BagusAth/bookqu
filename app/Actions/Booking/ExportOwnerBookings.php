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
    public function __construct(private ListOwnerBookings $bookings, private GetBookingBadges $badges) {}

    /** @param array<string, mixed> $filters */
    public function execute(Tenant $tenant, array $filters, bool $canReview): StreamedResponse
    {
        // An export without a tab keeps exporting every booking; only the page opens on Perlu tindakan.
        $filters['tab'] ??= $filters['status'] ?? 'all';
        $query = $this->bookings->sort(
            $this->bookings->tab($this->bookings->query($tenant, $filters), $tenant, $this->bookings->selectedTab($filters), $canReview),
            $filters['sort'] ?? 'desc',
        );

        return response()->streamDownload(fn () => app(TenantContext::class)->run((int) $tenant->id, function () use ($query, $tenant): void {
            $file = fopen('php://output', 'w');
            if ($file === false) {
                return;
            }
            fputcsv($file, ['Kode booking', 'Pelanggan', 'Nomor HP', 'Email', 'Layanan', 'Tanggal', 'Jam', 'Dibayar', 'Status', 'Peserta', 'Sumber'], escape: '');
            foreach ($query->lazy(500)->chunk(500) as $rows) {
                $badges = $this->badges->execute((int) $tenant->id, $rows->collect());
                foreach ($rows as $booking) {
                    $service = $booking->layanan;
                    fputcsv($file, CsvCell::row([
                        $booking->booking_code, $booking->namapelanggan, $booking->nomorhp, $booking->email,
                        $service instanceof Service ? $service->namalayanan : null, Carbon::parse($booking->tanggalbooking)->toDateString(),
                        $booking->jam, $this->bookings->paidAmount($booking), $badges[(int) $booking->id][0], $booking->peserta,
                        ListOwnerBookings::sourceLabel($booking->payment),
                    ]), escape: '');
                }
            }
            fclose($file);
        }), 'bookings.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
