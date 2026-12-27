<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Tenant;

/**
 * The look of a business's public booking page (owner-portal.md §8.9 Tampilan, FR-PUBLIC-003, D-009).
 * One list of allowed values for the owner form and the storefront, and one normaliser for the
 * storefront: stored values reach a `<style>` block, so anything unknown falls back to the default
 * instead of being written into CSS.
 */
final class StorefrontBranding
{
    public const DEFAULT_COLOR = '#5746D9';

    public const DEFAULT_FONT = 'Plus Jakarta Sans';

    /** @var array<string, array{label: string, radius: string}> */
    public const BUTTON_STYLES = [
        'pill' => ['label' => 'Pil', 'radius' => '9999px'],
        'rounded' => ['label' => 'Membulat', 'radius' => '0.75rem'],
        'square' => ['label' => 'Kotak', 'radius' => '0.25rem'],
    ];

    /** @var array<string, array{label: string, shadow: string, border: string}> */
    public const CARD_STYLES = [
        'elevated' => ['label' => 'Terangkat', 'shadow' => '0 10px 15px -3px rgba(0, 0, 0, 0.08), 0 4px 6px -4px rgba(0, 0, 0, 0.05)', 'border' => '1px solid #E2E8F0'],
        'outline' => ['label' => 'Garis tepi', 'shadow' => 'none', 'border' => '2px solid #CBD5E1'],
        'soft' => ['label' => 'Lembut', 'shadow' => 'none', 'border' => '1px solid #F1F5F9'],
    ];

    /**
     * Ready-made looks in Halaman Booking → Tampilan (D-028, design A §3.4). A template only fills the three
     * settings; the brand colour stays the business's. Nothing new is stored: the current template is
     * recognised from the saved values.
     *
     * @var array<string, array{label: string, button_style: string, card_style: string, font_family: string}>
     */
    public const TEMPLATES = [
        'modern' => ['label' => 'Modern', 'button_style' => 'pill', 'card_style' => 'elevated', 'font_family' => 'Plus Jakarta Sans'],
        'rapi' => ['label' => 'Rapi', 'button_style' => 'rounded', 'card_style' => 'outline', 'font_family' => 'Inter'],
        'tegas' => ['label' => 'Tegas', 'button_style' => 'square', 'card_style' => 'soft', 'font_family' => 'Outfit'],
    ];

    public const CUSTOM_TEMPLATE = 'custom';

    /** @var list<string> Google Fonts families offered to every plan. */
    public const FONTS = ['Plus Jakarta Sans', 'Inter', 'Poppins', 'Outfit', 'Nunito', 'Lora'];

    /** Values saved before the redesign map to the new names. */
    private const LEGACY_BUTTONS = ['rounded-full' => 'pill', 'rounded-md' => 'rounded', 'rounded-lg' => 'rounded', 'rounded-none' => 'square'];

    private const LEGACY_CARDS = ['bordered' => 'outline', 'flat' => 'soft', 'shadow' => 'elevated'];

    public const COLOR_PATTERN = '/^#[0-9A-Fa-f]{6}$/';

    /**
     * A brand on which white reaches this contrast takes white text; its cover is darkened a little until that text
     * reads. Near-black on a saturated red or blue passes the formula but looks muddy (design A §2.1).
     */
    public const MIN_WHITE_ON_BRAND = 3.0;

    public const TEXT_ON_LIGHT = '#17151F';

    /**
     * Corner radii of customer controls and cards per button style (design A §3.1). Card corners follow the
     * button style so they match.
     *
     * @var array<string, array{control: string, tile: string, area: string, chip: string, card: string, cardSmall: string}>
     */
    public const SHAPES = [
        'pill' => ['control' => '9999px', 'tile' => '9999px', 'area' => '20px', 'chip' => '9999px', 'card' => '24px', 'cardSmall' => '18px'],
        'rounded' => ['control' => '12px', 'tile' => '14px', 'area' => '12px', 'chip' => '10px', 'card' => '18px', 'cardSmall' => '12px'],
        'square' => ['control' => '4px', 'tile' => '4px', 'area' => '4px', 'chip' => '4px', 'card' => '6px', 'cardSmall' => '4px'],
    ];

    /**
     * Shadows of customer surfaces per card style (design A §3.2). Outlines are drawn as a box-shadow ring so
     * switching style never shifts the layout.
     *
     * @var array<string, array{card: string, raised: string}>
     */
    public const SURFACES = [
        'elevated' => ['card' => '0 1px 2px rgba(23, 21, 31, 0.05), 0 6px 18px rgba(23, 21, 31, 0.06)', 'raised' => '0 16px 40px rgba(23, 21, 31, 0.14)'],
        'outline' => ['card' => '0 0 0 1.5px #D5D3DC', 'raised' => '0 0 0 1.5px #D5D3DC'],
        'soft' => ['card' => 'none', 'raised' => '0 1px 0 rgba(23, 21, 31, 0.04)'],
    ];

    /**
     * Safe values for the storefront `<style>` block (design A §2–§3). `color` is what the
     * owner chose. `cover` is the header colour: the chosen colour, or a slightly darker tone of it when that lets
     * white text read; the `onPrimary*` texts sit on it. `action` is the button colour:
     * the same hue, darkened when needed so a button stands out on white and its text reads. `primaryText`
     * and the tints belong to white surfaces.
     *
     * @return array{color: string, cover: string, light: string, border: string, onPrimary: string, onPrimarySoft: string, onPrimaryFaint: string, onPrimaryLine: string, coverEdge: string, action: string, actionHover: string, onAction: string, primaryText: string, tint: string, tintStrong: string, pictureWash: string, isLight: bool, font: string, buttonStyle: string, buttonRadius: string, cardStyle: string, cardShadow: string, cardBorder: string, shape: array{control: string, tile: string, area: string, chip: string, card: string, cardSmall: string}, surface: array{card: string, raised: string}, pattern: string}
     */
    public static function for(Tenant $tenant): array
    {
        $stored = strtolower(trim($tenant->theme_color ?? ''));
        // Legacy names share the category palette. Unknown values keep the storefront default.
        $color = strtoupper(match (true) {
            preg_match(self::COLOR_PATTERN, $stored) === 1 => $stored,
            in_array($stored, CategoryColor::keys(), true) => CategoryColor::hex($stored),
            default => self::DEFAULT_COLOR,
        });
        $brand = BrandTone::of($color);
        $isLight = BrandTone::contrast('#FFFFFF', $color) < self::MIN_WHITE_ON_BRAND;
        $cover = $isLight ? $color : $brand->darkenedTo('#FFFFFF', self::MIN_CONTRAST)->hex;
        $useWhite = ! $isLight;
        $font = in_array($tenant->font_family, self::FONTS, true) ? (string) $tenant->font_family : self::DEFAULT_FONT;
        $button = self::buttonStyle($tenant->button_style);
        $card = self::cardStyle($tenant->card_style);
        $onPrimary = $useWhite ? '#FFFFFF' : self::TEXT_ON_LIGHT;
        // Design A §8: every text pair stays at 4.5:1 or more, also for mid-tone brands (BQ-165 session 8).
        $soft = $useWhite ? [255, 255, 255, 0.86] : [23, 21, 31, 0.80];
        $faint = $useWhite ? [255, 255, 255, 0.14] : [23, 21, 31, 0.10];
        // When the chip layer would wash the text out, it shades the other way instead (darker under white text,
        // lighter under dark text).
        if (BrandTone::contrast($onPrimary, self::blend($faint, $cover)) < self::MIN_CONTRAST) {
            $faint = $useWhite ? [23, 21, 31, 0.16] : [255, 255, 255, 0.24];
        }
        if (BrandTone::contrast(self::blend($soft, $cover), $cover) < self::MIN_CONTRAST) {
            $soft[3] = 1.0;
        }
        [$action, $actionHover, $onAction] = self::action($brand);
        $tint = self::tint($brand, $action, 0.91, 1.07);
        $tintStrong = self::tint($brand, $action, 0.84, 1.16);

        return [
            'color' => $color,
            'cover' => $cover,
            'light' => self::mix($color, 255, 0.90),
            'border' => self::mix($color, 255, 0.72),
            'onPrimary' => $onPrimary,
            'onPrimarySoft' => self::rgba($soft),
            'onPrimaryFaint' => self::rgba($faint),
            'onPrimaryLine' => $useWhite ? 'rgba(255, 255, 255, 0.24)' : 'rgba(23, 21, 31, 0.18)',
            // A white cover would melt into the page; a thin line closes it.
            'coverEdge' => BrandTone::contrast($cover, '#FFFFFF') < 1.15 ? '#D5D3DC' : 'transparent',
            'action' => $action->hex,
            'actionHover' => $actionHover->hex,
            'onAction' => $onAction,
            'primaryText' => $action->darkenedTo($tintStrong, self::MIN_CONTRAST)->hex,
            'tint' => $tint,
            'tintStrong' => $tintStrong,
            // The drawings are indigo: next to another brand they take on its hue, so the page has one main colour.
            'pictureWash' => $brand->chroma >= 0.08 && $brand->hueDistance(BrandTone::of(self::DEFAULT_COLOR)) <= 25 ? '0' : '0.78',
            'isLight' => $isLight,
            'font' => $font,
            'buttonStyle' => $button,
            'buttonRadius' => self::BUTTON_STYLES[$button]['radius'],
            'cardStyle' => $card,
            'cardShadow' => self::CARD_STYLES[$card]['shadow'],
            'cardBorder' => self::CARD_STYLES[$card]['border'],
            'shape' => self::SHAPES[$button],
            'surface' => self::SURFACES[$card],
            'pattern' => HeaderPattern::resolve($tenant->header_pattern, $tenant->jenisbisnis, $tenant->namabisnis),
        ];
    }

    /**
     * The colours of `for()` as CSS variables, for the storefront and for the preview in Halaman Booking, so
     * both always show the same colours.
     *
     * @param  array{cover: string, onPrimary: string, onPrimarySoft: string, onPrimaryFaint: string, onPrimaryLine: string, coverEdge: string, action: string, actionHover: string, onAction: string, primaryText: string, tint: string, tintStrong: string, pictureWash: string, ...}  $branding
     */
    public static function colorStyle(array $branding): string
    {
        $variables = [
            '--sf-cover' => $branding['cover'],
            '--sf-on-cover' => $branding['onPrimary'],
            '--sf-cover-edge' => $branding['coverEdge'],
            '--sf-on-primary-soft' => $branding['onPrimarySoft'],
            '--sf-on-primary-faint' => $branding['onPrimaryFaint'],
            '--sf-on-primary-line' => $branding['onPrimaryLine'],
            '--sf-primary' => $branding['action'],
            '--sf-primary-hover' => $branding['actionHover'],
            '--sf-on-primary' => $branding['onAction'],
            '--sf-picture-wash' => $branding['pictureWash'],
            '--sf-primary-text' => $branding['primaryText'],
            '--sf-tint' => $branding['tint'],
            '--sf-tint-strong' => $branding['tintStrong'],
        ];

        return implode(' ', array_map(fn (string $name, string $value): string => "{$name}: {$value};", array_keys($variables), $variables));
    }

    /** What the owner should know about the chosen colour, in one sentence. */
    public static function colorNote(string $color): string
    {
        $branding = self::for(new Tenant(['theme_color' => $color]));

        return match (true) {
            $branding['cover'] !== $branding['color'] => 'Sampul dan tombol memakai versi yang sedikit lebih tua supaya tulisan putihnya mudah dibaca.',
            $branding['action'] === $branding['color'] => 'Dipakai apa adanya di sampul dan tombol. Tulisannya mudah dibaca.',
            default => 'Sampul memakai warna ini. Tombol dan tulisan memakai versi yang lebih tua supaya mudah dibaca.',
        };
    }

    /** WCAG AA for normal text (design A §8). */
    private const MIN_CONTRAST = 4.5;

    /** A button against the white card it sits on; WCAG asks 3:1, the margin keeps it 3:1 on the page grey too. */
    private const MIN_SURFACE_CONTRAST = 3.3;

    /**
     * The button colour, its hover and its text.
     *
     * @return array{BrandTone, BrandTone, string}
     */
    private static function action(BrandTone $brand): array
    {
        if ($brand->isNeutral()) {
            // A grey button reads as disabled and a white one disappears, so only a near-black brand keeps its own.
            $action = BrandTone::contrast($brand->hex, '#FFFFFF') >= 7 ? $brand : BrandTone::of(self::TEXT_ON_LIGHT);

            return [$action, $action->at($action->lightness + 0.1), '#FFFFFF'];
        }

        // Yellow dark enough for white text is brown. It stops at gold and carries dark text instead.
        if ($brand->hue >= 65 && $brand->hue <= 115 && BrandTone::contrast($brand->hex, '#FFFFFF') < self::MIN_CONTRAST) {
            // Lemon turns olive on the way down, so it leans to gold as yellow paint does in shadow.
            $action = ($brand->hue > 85 ? $brand->turnedTo(85) : $brand)->darkenedTo('#FFFFFF', self::MIN_SURFACE_CONTRAST);
            $hover = $action->at($action->lightness - 0.03);
            if (BrandTone::contrast($hover->hex, self::TEXT_ON_LIGHT) >= self::MIN_CONTRAST) {
                return [$action, $hover, self::TEXT_ON_LIGHT];
            }
        }

        $action = $brand->darkenedTo('#FFFFFF', self::MIN_CONTRAST);

        return [$action, $action->at($action->lightness + ($action->lightness < 0.3 ? 0.1 : -0.06)), '#FFFFFF'];
    }

    /** A light wash of the brand that still shows on a white card: paler brands are mixed in more strongly. */
    private static function tint(BrandTone $brand, BrandTone $action, float $white, float $minContrast): string
    {
        $source = $brand->isNeutral() ? $action->hex : $brand->hex;
        for ($ratio = $white; $ratio >= 0.4; $ratio -= 0.03) {
            $tint = self::mix($source, 255, $ratio);
            if (BrandTone::contrast($tint, '#FFFFFF') >= $minContrast) {
                return $tint;
            }
        }

        return self::mix($action->hex, 255, $white);
    }

    /** A translucent layer over a colour, as hex. @param array{int, int, int, float} $layer */
    private static function blend(array $layer, string $base): string
    {
        $channels = array_map(
            fn (int $over, int $under): int => (int) round($over * $layer[3] + $under * (1 - $layer[3])),
            [$layer[0], $layer[1], $layer[2]],
            self::rgb($base),
        );

        return sprintf('#%02X%02X%02X', ...$channels);
    }

    /** @param array{int, int, int, float} $layer */
    private static function rgba(array $layer): string
    {
        return sprintf('rgba(%d, %d, %d, %s)', $layer[0], $layer[1], $layer[2], rtrim(rtrim(number_format($layer[3], 2, '.', ''), '0'), '.'));
    }

    /** @return array{int, int, int} */
    private static function rgb(string $hex): array
    {
        return [(int) hexdec(substr($hex, 1, 2)), (int) hexdec(substr($hex, 3, 2)), (int) hexdec(substr($hex, 5, 2))];
    }

    private static function mix(string $color, int $target, float $ratio): string
    {
        $mixed = array_map(fn (int $channel): int => (int) round($channel + ($target - $channel) * $ratio), self::rgb($color));

        return sprintf('#%02X%02X%02X', ...$mixed);
    }

    /** The template matching the tenant's saved look, or `custom`. */
    public static function templateFor(Tenant $tenant): string
    {
        $font = in_array($tenant->font_family, self::FONTS, true) ? (string) $tenant->font_family : self::DEFAULT_FONT;

        return self::templateKey(self::buttonStyle($tenant->button_style), self::cardStyle($tenant->card_style), $font);
    }

    /** The template whose three settings equal these values, or `custom`. */
    public static function templateKey(?string $buttonStyle, ?string $cardStyle, ?string $fontFamily): string
    {
        foreach (self::TEMPLATES as $key => $template) {
            if ($template['button_style'] === $buttonStyle && $template['card_style'] === $cardStyle && $template['font_family'] === $fontFamily) {
                return $key;
            }
        }

        return self::CUSTOM_TEMPLATE;
    }

    public static function buttonStyle(?string $value): string
    {
        $value = self::LEGACY_BUTTONS[$value ?? ''] ?? $value;

        return array_key_exists((string) $value, self::BUTTON_STYLES) ? (string) $value : 'rounded';
    }

    public static function cardStyle(?string $value): string
    {
        $value = self::LEGACY_CARDS[$value ?? ''] ?? $value;

        return array_key_exists((string) $value, self::CARD_STYLES) ? (string) $value : 'elevated';
    }
}
