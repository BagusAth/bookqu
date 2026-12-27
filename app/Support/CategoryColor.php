<?php

declare(strict_types=1);

namespace App\Support;

/**
 * The colour labels a category can carry (FR-CATEGORY-006). One palette for the owner page and the
 * storefront; an unknown stored value falls back to the first colour.
 */
final class CategoryColor
{
    /** @var array<string, array{label: string, hex: string}> */
    public const PALETTE = [
        'purple' => ['label' => 'Ungu', 'hex' => '#5746d9'],
        'lavender' => ['label' => 'Lavender', 'hex' => '#a48bf2'],
        'indigo' => ['label' => 'Nila', 'hex' => '#2d3e9e'],
        'sky' => ['label' => 'Biru langit', 'hex' => '#0284c7'],
        'emerald' => ['label' => 'Hijau', 'hex' => '#0f7f73'],
        'amber' => ['label' => 'Kuning', 'hex' => '#d98a06'],
        'rose' => ['label' => 'Merah muda', 'hex' => '#d93a62'],
        'violet' => ['label' => 'Anggur', 'hex' => '#7a1f5c'],
    ];

    public const DEFAULT = 'purple';

    /**
     * @return list<string>
     */
    public static function keys(): array
    {
        return array_keys(self::PALETTE);
    }

    public static function hex(?string $color): string
    {
        return self::PALETTE[$color ?? '']['hex'] ?? self::PALETTE[self::DEFAULT]['hex'];
    }
}
