<?php

declare(strict_types=1);

namespace App\Actions\Report;

use App\Support\ReportPeriod;

/**
 * The period of Laporan against the one before it, and the one-sentence conclusion of each tab.
 */
final class CompareReportPeriods
{
    public function __construct(
        private GetReportRevenue $revenue,
        private GetReportBookings $bookings,
        private GetReportOccupancy $occupancy,
        private GetReportCustomers $customers,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function execute(int $tenantId, ReportPeriod $period, string $tab): array
    {
        // T-10: a period that runs past today is compared up to today against an equal stretch.
        $compared = $period->toDate();
        $previous = $compared->previous();

        return [
            'label' => $previous->start->locale('id')->translatedFormat('j M Y').' – '.$previous->end->locale('id')->translatedFormat('j M Y'),
            // The last day of this period that is compared, when that is not its own last day.
            'until' => $compared === $period ? null : $compared->end->format('Y-m-d'),
            'current' => $compared === $period ? [] : $this->figuresToDate($tenantId, $compared, $tab),
        ] + $this->figures($tenantId, $previous, $tab);
    }

    /** @param array<string, mixed> $report */
    public function conclusion(array $report): string
    {
        $previous = $report['comparison'];
        $current = $previous['current'];
        $summary = $report['summary'];

        return match ($report['tab']) {
            'pendapatan' => 'Pendapatan bersih '.$this->trend($current['net'] ?? $report['revenue']['net'], $previous['net']).' dibanding periode sebelumnya.',
            'okupansi' => $report['occupancy']['busiestDay'] === null
                ? ($report['occupancy']['booked'] > 0 ? 'Belum ada kursi terisi di slot yang sudah lewat.' : 'Belum ada slot terisi pada periode ini.')
                : 'Jam paling ramai adalah '.$report['occupancy']['busiestDay'].' '.$report['occupancy']['busiestHour'].', '.$report['occupancy']['busiestRate'].'% kursi terisi.',
            'layanan' => $summary['topService'] === null
                ? 'Belum ada booking layanan pada periode ini.'
                : $summary['topService'].' menerima booking terbanyak pada periode ini.',
            'pelanggan' => number_format($report['customers']['new'], 0, ',', '.').' pelanggan baru dan '
                .number_format($report['customers']['returning'], 0, ',', '.').' pelanggan kembali lagi.',
            'staf' => $this->staffConclusion($report['staff']),
            default => 'Pendapatan '.$this->trend($current['net'] ?? $summary['revenue'], $previous['net']).' dan jumlah booking '
                .$this->trend($current['bookings'] ?? $summary['bookings'], $previous['bookings']).' dibanding periode sebelumnya.',
        };
    }

    /** @param list<array{name: string, completed: int}> $staff */
    private function staffConclusion(array $staff): string
    {
        $people = array_filter($staff, fn (array $row): bool => $row['name'] !== GetReportStaff::NONE && $row['completed'] > 0);
        usort($people, fn (array $a, array $b): int => $b['completed'] <=> $a['completed']);

        return $people === [] ? 'Belum ada booking staf yang selesai pada periode ini.' : $people[0]['name'].' menyelesaikan booking terbanyak pada periode ini.';
    }

    /**
     * The figures of the part of a running period up to today that differ from the whole period.
     * Money and customers count payments, refunds and bookings by when they were made, which is
     * never after today, so only session-dated figures (bookings, occupancy) need their own query.
     *
     * @return array<string, mixed>
     */
    private function figuresToDate(int $tenantId, ReportPeriod $toDate, string $tab): array
    {
        return match ($tab) {
            'okupansi' => $this->figures($tenantId, $toDate, $tab),
            'ringkasan' => ['bookings' => array_sum($this->bookings->perService($tenantId, $toDate))],
            default => [],
        };
    }

    /** @return array<string, mixed> */
    private function figures(int $tenantId, ReportPeriod $period, string $tab): array
    {
        if ($tab === 'okupansi') {
            $occupancy = $this->occupancy->execute($this->occupancy->slots($tenantId, $period));

            return array_intersect_key($occupancy, array_flip(['rate', 'booked', 'free', 'seats', 'capacity']));
        }
        if ($tab === 'pelanggan') {
            $customers = $this->customers->execute($tenantId, $period);

            return ['new' => $customers['new'], 'returning' => $customers['returning']];
        }

        if ($tab === 'layanan') {
            return ['services' => array_column($this->revenue->execute($tenantId, $period)['perService'], 'net', 'name')];
        }
        $revenue = $this->revenue->totals($tenantId, $period);

        return $tab === 'pendapatan' ? $revenue : $revenue + [
            'bookings' => array_sum($this->bookings->perService($tenantId, $period)),
        ];
    }

    private function trend(float|int $current, float|int $previous): string
    {
        return match ($current <=> $previous) {
            -1 => 'turun',
            1 => 'naik',
            default => 'tetap',
        };
    }
}
