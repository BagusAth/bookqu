<?php

declare(strict_types=1);

namespace App\Actions\Subscription;

use App\Domain\Subscription\EntitlementRules;
use App\Domain\Subscription\PlanCapability;
use App\Support\Rupiah;

/** The plans on offer side by side, row by row, read from config/plans.php (AC-PKT-01). */
class GetPlanMatrix
{
    /** One row may stand for several features; a plan has it only when it has them all. */
    private const FEATURES = [
        'Riwayat pelanggan dan ulasan' => ['customers', 'reviews'],
        'Promo, tambahan, dan unit' => ['promos', 'add-ons', 'units'],
        'Laporan dan ekspor' => ['analytics', 'analytics.export'],
        'Laporan per staf' => ['staff-reports'],
        'Halaman depan dan domain sendiri' => ['landing-page', 'custom-domain'],
        'API dan webhook' => ['api', 'webhooks'],
    ];

    /** @return list<array{label: string, cells: array<string, string|bool>}> a text per plan, or whether the plan has it */
    public function execute(): array
    {
        $plans = PlanCapability::sold();
        $row = fn (string $label, callable $cell): array => ['label' => $label, 'cells' => array_combine($plans, array_map($cell, $plans))];
        $limit = fn (string $name): callable => fn (string $key): string => PlanCapability::limit($key, $name) === 0 ? 'Tanpa batas' : (string) PlanCapability::limit($key, $name);
        $seats = fn (string $role): callable => fn (string $key): string|bool => match ($number = config('plans.'.$key.'.team.'.$role)) {
            null => 'Tanpa batas',
            0 => false,
            default => (string) $number,
        };
        $rows = [
            $row('Layanan', $limit('services')),
            $row('Booking online per bulan', $limit('bookings')),
            $row('Staf yang bisa dibooking', $limit('staff')),
            $row('Akun Kasir', $seats('kasir')),
            $row('Akun Manajer', $seats('manajer')),
            $row('Biaya BookQu per pembayaran online', fn (string $key): string => ($fee = (int) config('plans.'.$key.'.platform_fee')) > 0 ? Rupiah::format($fee) : 'Tanpa biaya'),
        ];

        // A feature whose module is switched off is offered by no plan.
        $offered = array_merge(...array_map(fn (string $key): array => array_keys(EntitlementRules::advertisedFeatures($key)), $plans));
        foreach (self::FEATURES as $label => $features) {
            if (array_diff($features, $offered) === []) {
                $rows[] = $row($label, fn (string $key): bool => array_filter($features, fn (string $feature): bool => ! PlanCapability::has($key, $feature)) === []);
            }
        }

        return $rows;
    }
}
