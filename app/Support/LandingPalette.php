<?php

declare(strict_types=1);

namespace App\Support;

/**
 * The colours of a landing page (D-036): three colours the owner chooses, everything else worked out from them so
 * every text stays readable on its background. `variables()` is written into a style attribute; it only ever
 * returns hex values made here.
 */
final class LandingPalette
{
    /** @var array<string, array{label: string, primary: string, accent: string, companion: string}> */
    public const array PALETTES = [
        'lapangan' => ['label' => 'Lapangan', 'primary' => '#0F7F73', 'accent' => '#FFC53D', 'companion' => '#E4572E'],
        'kuning-toko' => ['label' => 'Kuning toko', 'primary' => '#D98A06', 'accent' => '#C93A2B', 'companion' => '#1F6391'],
        'fajar' => ['label' => 'Fajar', 'primary' => '#D93A62', 'accent' => '#F6A95B', 'companion' => '#4F8A7A'],
        'studio' => ['label' => 'Studio', 'primary' => '#5746D9', 'accent' => '#FF8A5B', 'companion' => '#17907F'],
        'laut' => ['label' => 'Laut', 'primary' => '#0B76B8', 'accent' => '#FFB703', 'companion' => '#E85D4A'],
        'kebun' => ['label' => 'Kebun', 'primary' => '#3C7A3A', 'accent' => '#F2A7C3', 'companion' => '#D9930D'],
        'anggur' => ['label' => 'Anggur', 'primary' => '#9A2A6B', 'accent' => '#FFB27A', 'companion' => '#2F8C87'],
        'bata' => ['label' => 'Bata', 'primary' => '#C0432B', 'accent' => '#F3C14B', 'companion' => '#2D6A8E'],
    ];

    private const float TEXT_CONTRAST = 4.6;

    /**
     * The three colours in use: the owner's, else the brand colour with the accent and companion of the palette
     * whose main colour is closest to it.
     *
     * @param  array{primary: ?string, accent: ?string, companion: ?string}  $colors
     * @return array{primary: string, accent: string, companion: string}
     */
    public static function resolve(array $colors, string $brandColor): array
    {
        $primary = $colors['primary'] ?? strtoupper($brandColor);
        $tone = BrandTone::of($primary);
        $nearest = self::PALETTES['studio'];
        if (! $tone->isNeutral()) {
            $distance = 360.0;
            foreach (self::PALETTES as $palette) {
                $candidate = $tone->hueDistance(BrandTone::of($palette['primary']));
                if ($candidate < $distance) {
                    [$distance, $nearest] = [$candidate, $palette];
                }
            }
        }

        return [
            'primary' => $primary,
            'accent' => $colors['accent'] ?? $nearest['accent'],
            'companion' => $colors['companion'] ?? $nearest['companion'],
        ];
    }

    /**
     * @param  array{primary: string, accent: string, companion: string}  $colors
     * @return array<string, string> CSS variable => hex
     */
    public static function variables(array $colors): array
    {
        $primary = BrandTone::of($colors['primary']);
        $accent = BrandTone::of($colors['accent']);
        $companion = BrandTone::of($colors['companion']);

        $ink = BrandTone::hexFor(0.25, min(0.045, $primary->chroma * 0.4), $primary->hue);
        $isLight = BrandTone::contrast('#FFFFFF', $primary->hex) < 3;
        $field = $isLight ? $primary->hex : $primary->darkenedTo('#FFFFFF', self::TEXT_CONTRAST)->hex;
        $soft = BrandTone::hexFor(0.965, min(0.022, $primary->chroma * 0.2), $primary->hue);
        $softStrong = BrandTone::hexFor(0.915, min(0.05, $primary->chroma * 0.42), $primary->hue);
        $action = $isLight && $primary->lightness > 0.8 ? $ink : $field;
        $isPurple = $primary->hue > 265 && $primary->hue < 330;

        return [
            '--field' => $field,
            '--on-field' => $isLight ? $ink : '#FFFFFF',
            // A white or very pale brand would melt into the page; a thin line closes the logo tile.
            '--field-edge' => BrandTone::contrast($field, '#FFFFFF') < 1.25 ? BrandTone::hexFor(0.8, 0.0, 0.0) : $field,
            '--action' => $action,
            '--on-action' => BrandTone::contrast('#FFFFFF', $action) >= 4.5 ? '#FFFFFF' : $ink,
            '--brand-text' => $primary->darkenedTo($softStrong, self::TEXT_CONTRAST)->hex,
            '--soft' => $soft,
            '--soft-strong' => $softStrong,
            '--accent' => $accent->hex,
            '--on-accent' => self::readableOn($accent->hex, $ink),
            '--accent-text' => $accent->darkenedTo($soft, self::TEXT_CONTRAST)->hex,
            '--accent-soft' => BrandTone::hexFor(0.95, min(0.045, $accent->chroma * 0.35), $accent->hue),
            '--ink' => $ink,
            '--muted' => BrandTone::hexFor(0.45, min(0.025, $primary->chroma * 0.2), $primary->hue),
            '--line' => BrandTone::hexFor(0.88, min(0.02, $primary->chroma * 0.15), $primary->hue),
            // The drawings.
            '--i1' => $primary->hex,
            '--i2' => BrandTone::hexFor(min(0.78, $primary->lightness + 0.09), $primary->chroma * 0.9, $primary->hue),
            '--i3' => BrandTone::hexFor(0.8, $primary->chroma * 0.55, $primary->hue),
            '--i4' => BrandTone::hexFor(0.89, $primary->chroma * 0.32, $primary->hue),
            '--i5' => BrandTone::hexFor(0.95, $primary->chroma * 0.16, $primary->hue),
            '--a1' => $accent->hex,
            '--a2' => BrandTone::hexFor(0.87, $accent->chroma * 0.6, $accent->hue),
            '--a3' => BrandTone::hexFor(0.95, $accent->chroma * 0.28, $accent->hue),
            '--t1' => $companion->hex,
            '--t2' => BrandTone::hexFor(0.8, $companion->chroma * 0.6, $companion->hue),
            '--t3' => BrandTone::hexFor(0.94, $companion->chroma * 0.3, $companion->hue),
            // Purple never becomes a very dark area.
            '--deep' => BrandTone::hexFor($isPurple ? 0.5 : max(0.3, min(0.42, $primary->lightness - 0.14)), $primary->chroma * 0.75, $primary->hue),
        ];
    }

    /** The text colour on the owner's accent. On a middle tone only black is dark enough. */
    private static function readableOn(string $background, string $ink): string
    {
        return match (true) {
            BrandTone::contrast($ink, $background) >= 4.5 => $ink,
            BrandTone::contrast('#FFFFFF', $background) >= 4.5 => '#FFFFFF',
            default => '#000000',
        };
    }
}
