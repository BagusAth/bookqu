<?php

namespace Tests\Unit\Support;

use App\Models\Tenant;
use App\Support\BrandTone;
use App\Support\CategoryColor;
use App\Support\StorefrontBranding;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class StorefrontBrandingTest extends TestCase
{
    public function test_brand_uses_readable_text_for_light_and_dark_colours(): void
    {
        $light = StorefrontBranding::for(new Tenant(['theme_color' => '#FDE047']));
        $dark = StorefrontBranding::for(new Tenant(['theme_color' => '#382186']));

        // Design A §2.1: white text when it reaches 3:1 on the brand, dark text otherwise.
        $this->assertSame('#17151F', $light['onPrimary']);
        $this->assertSame('#FFFFFF', $dark['onPrimary']);
        $this->assertTrue($light['isLight']);
        $this->assertFalse($dark['isLight']);
        $this->assertStringStartsWith('rgba(23, 21, 31', $light['onPrimarySoft']);
        $this->assertStringStartsWith('rgba(255, 255, 255', $dark['onPrimaryFaint']);
        foreach ([$light, $dark] as $branding) {
            $this->assertNotSame($branding['action'], $branding['actionHover']);
            $this->assertNotSame($branding['light'], $branding['border']);
        }
    }

    public function test_amber_takes_dark_text_because_white_on_it_fails_contrast(): void
    {
        $amber = StorefrontBranding::for(new Tenant(['theme_color' => '#F59E0B']));

        $this->assertSame('#17151F', $amber['onPrimary']);
        $this->assertGreaterThanOrEqual(4.5, $this->contrast($amber['color'], $amber['onPrimary']));
    }

    /** Near-black text on a saturated red or blue looks muddy, so the cover goes slightly darker and keeps white text. */
    public function test_a_mid_tone_brand_keeps_white_text_on_a_slightly_darker_cover(): void
    {
        foreach (['rose', '#F43F5E', '#3B82F6', '#EC4899', '#FF0000'] as $color) {
            $branding = StorefrontBranding::for(new Tenant(['theme_color' => $color]));

            $this->assertSame('#FFFFFF', $branding['onPrimary'], $color);
            $this->assertGreaterThanOrEqual(4.5, $this->contrast('#FFFFFF', $branding['cover']), $color);
            $this->assertLessThanOrEqual(0.12, BrandTone::of($branding['color'])->lightness - BrandTone::of($branding['cover'])->lightness, $color);
        }
        foreach (['#382186', '#F59E0B', '#FDE047'] as $color) {
            $branding = StorefrontBranding::for(new Tenant(['theme_color' => $color]));
            $this->assertSame($color, $branding['cover'], 'A brand whose text already reads is used as chosen.');
        }
    }

    public function test_primary_text_darkens_a_light_brand_so_it_reads_on_white(): void
    {
        $amber = StorefrontBranding::for(new Tenant(['theme_color' => '#F59E0B']));
        $dark = StorefrontBranding::for(new Tenant(['theme_color' => '#0F766E']));

        // The same hue, darkened in OKLCH until it reads on the strong tint.
        $this->assertSame('#955E02', $amber['primaryText']);
        $this->assertGreaterThanOrEqual(4.5, $this->contrast($amber['primaryText'], '#FFFFFF'));
        $this->assertSame('#382186', StorefrontBranding::for(new Tenant(['theme_color' => '#382186']))['primaryText']);
        // A mid-tone brand is darkened just enough to read on the strong tint (design A §8).
        $this->assertNotSame('#0F766E', $dark['primaryText']);
        $this->assertGreaterThanOrEqual(4.5, $this->contrast($dark['primaryText'], '#FFFFFF'));
    }

    /**
     * Design A §8: every text pair on a brand surface reaches 4.5:1, for the owner palette, the test colours and
     * hard mid-tone cases.
     */
    public function test_every_brand_text_pair_meets_wcag_aa(): void
    {
        foreach (['#4F46E5', '#382186', '#0F766E', '#B45309', '#BE123C', '#0369A1', '#111827', '#DC3C61', '#F43F5E', '#3B82F6', '#EC4899', '#F59E0B', '#FDE047', '#22C55E', '#FFFFFF', '#FEFCE8', '#808080', '#000000', '#5746D9', '#F9A8D4', '#38BDF8', '#A3E635', '#FF0000', '#00FFFF'] as $color) {
            $branding = StorefrontBranding::for(new Tenant(['theme_color' => $color]));
            $pairs = [
                'on-primary on primary' => [$branding['onPrimary'], $branding['cover']],
                'button text on button' => [$branding['onAction'], $branding['action']],
                'button text on hover' => [$branding['onAction'], $branding['actionHover']],
                'soft text on primary' => [$this->flatten($branding['onPrimarySoft'], $branding['cover']), $branding['cover']],
                'on-primary on faint chip' => [$branding['onPrimary'], $this->flatten($branding['onPrimaryFaint'], $branding['cover'])],
                'primary text on white' => [$branding['primaryText'], '#FFFFFF'],
                'primary text on tint' => [$branding['primaryText'], $branding['tint']],
                'primary text on strong tint' => [$branding['primaryText'], $branding['tintStrong']],
            ];
            foreach ($pairs as $name => [$text, $background]) {
                $this->assertGreaterThanOrEqual(4.5, $this->contrast($text, $background), "{$color}: {$name}");
            }
        }
    }

    public function test_a_button_stands_out_on_white_and_keeps_the_hue_of_the_brand(): void
    {
        foreach (['#5746D9', '#0F766E', '#F59E0B', '#FDE047', '#22C55E', '#F9A8D4', '#38BDF8', '#A3E635', '#FF0000'] as $color) {
            $branding = StorefrontBranding::for(new Tenant(['theme_color' => $color]));

            $this->assertSame($color, $branding['color'], 'The chosen colour itself is kept.');
            $this->assertLessThanOrEqual(8, BrandTone::of($color)->hueDistance(BrandTone::of($branding['cover'])), $color);
            $this->assertGreaterThanOrEqual(3, $this->contrast($branding['action'], '#FFFFFF'), $color);
            $this->assertLessThanOrEqual(35, BrandTone::of($color)->hueDistance(BrandTone::of($branding['action'])), $color);
        }
    }

    public function test_a_white_or_grey_brand_gets_a_dark_button_and_a_closed_cover(): void
    {
        foreach (['#FFFFFF', '#FEFCE8', '#808080', '#D1D5DB'] as $color) {
            $this->assertSame('#17151F', StorefrontBranding::for(new Tenant(['theme_color' => $color]))['action'], $color);
        }
        $this->assertSame('#D5D3DC', StorefrontBranding::for(new Tenant(['theme_color' => '#FFFFFF']))['coverEdge']);
        $this->assertSame('#111827', StorefrontBranding::for(new Tenant(['theme_color' => '#111827']))['action']);
    }

    /** An `rgba()` layer over a hex colour, as hex. */
    private function flatten(string $layer, string $base): string
    {
        preg_match('/rgba\((\d+), (\d+), (\d+), ([\d.]+)\)/', $layer, $m);
        $alpha = (float) $m[4];
        $channels = [hexdec(substr($base, 1, 2)), hexdec(substr($base, 3, 2)), hexdec(substr($base, 5, 2))];

        return sprintf('#%02X%02X%02X', ...array_map(fn (int $i): int => (int) round((int) $m[$i + 1] * $alpha + $channels[$i] * (1 - $alpha)), [0, 1, 2]));
    }

    public function test_tints_mix_the_brand_over_white(): void
    {
        $branding = StorefrontBranding::for(new Tenant(['theme_color' => '#382186']));

        $this->assertSame('#EDEBF4', $branding['tint']);
        $this->assertSame('#DFDBEC', $branding['tintStrong']);
    }

    /**
     * @param  array{control: string, tile: string, area: string, chip: string, card: string, cardSmall: string}  $shape
     */
    #[DataProvider('buttonStyles')]
    public function test_button_style_sets_every_control_and_card_radius(string $style, array $shape): void
    {
        $this->assertSame($shape, StorefrontBranding::for(new Tenant(['button_style' => $style]))['shape']);
    }

    /** @return array<string, array{string, array<string, string>}> */
    public static function buttonStyles(): array
    {
        return [
            'pill' => ['pill', ['control' => '9999px', 'tile' => '9999px', 'area' => '20px', 'chip' => '9999px', 'card' => '24px', 'cardSmall' => '18px']],
            'rounded' => ['rounded', ['control' => '12px', 'tile' => '14px', 'area' => '12px', 'chip' => '10px', 'card' => '18px', 'cardSmall' => '12px']],
            'square' => ['square', ['control' => '4px', 'tile' => '4px', 'area' => '4px', 'chip' => '4px', 'card' => '6px', 'cardSmall' => '4px']],
        ];
    }

    /**
     * @param  array{card: string, raised: string}  $surface
     */
    #[DataProvider('cardStyles')]
    public function test_card_style_sets_the_card_and_raised_surfaces(string $style, array $surface): void
    {
        $this->assertSame($surface, StorefrontBranding::for(new Tenant(['card_style' => $style]))['surface']);
    }

    /** @return array<string, array{string, array<string, string>}> */
    public static function cardStyles(): array
    {
        return [
            'elevated' => ['elevated', ['card' => '0 1px 2px rgba(23, 21, 31, 0.05), 0 6px 18px rgba(23, 21, 31, 0.06)', 'raised' => '0 16px 40px rgba(23, 21, 31, 0.14)']],
            'outline' => ['outline', ['card' => '0 0 0 1.5px #D5D3DC', 'raised' => '0 0 0 1.5px #D5D3DC']],
            'soft' => ['soft', ['card' => 'none', 'raised' => '0 1px 0 rgba(23, 21, 31, 0.04)']],
        ];
    }

    public function test_legacy_and_unknown_shapes_fall_back(): void
    {
        $this->assertSame(StorefrontBranding::SHAPES['pill'], StorefrontBranding::for(new Tenant(['button_style' => 'rounded-full']))['shape']);
        $this->assertSame(StorefrontBranding::SURFACES['outline'], StorefrontBranding::for(new Tenant(['card_style' => 'bordered']))['surface']);

        $unknown = StorefrontBranding::for(new Tenant(['button_style' => 'blob;}', 'card_style' => 'glass', 'font_family' => 'Comic"}']));
        $this->assertSame(StorefrontBranding::SHAPES['rounded'], $unknown['shape']);
        $this->assertSame(StorefrontBranding::SURFACES['elevated'], $unknown['surface']);
        $this->assertSame(StorefrontBranding::DEFAULT_FONT, $unknown['font']);
    }

    public function test_legacy_colours_share_the_category_palette_and_unknown_values_fall_back(): void
    {
        foreach (CategoryColor::keys() as $color) {
            $this->assertSame(strtoupper(CategoryColor::hex($color)), StorefrontBranding::for(new Tenant(['theme_color' => $color]))['color']);
        }

        $fallback = StorefrontBranding::for(new Tenant(['theme_color' => 'invalid']));
        $this->assertSame(StorefrontBranding::DEFAULT_COLOR, $fallback['color']);
        $this->assertSame(StorefrontBranding::DEFAULT_COLOR, $fallback['primaryText']);
    }

    public function test_each_template_is_recognised_from_the_three_saved_settings(): void
    {
        foreach (StorefrontBranding::TEMPLATES as $key => $template) {
            $tenant = new Tenant([
                'theme_color' => '#0F766E',
                'button_style' => $template['button_style'],
                'card_style' => $template['card_style'],
                'font_family' => $template['font_family'],
            ]);

            $this->assertSame($key, StorefrontBranding::templateFor($tenant));
        }

        $this->assertSame(['modern', 'rapi', 'tegas'], array_keys(StorefrontBranding::TEMPLATES));
    }

    public function test_a_mixed_or_legacy_look_is_custom_unless_it_normalises_to_a_template(): void
    {
        $this->assertSame('custom', StorefrontBranding::templateFor(new Tenant(['button_style' => 'pill', 'card_style' => 'outline', 'font_family' => 'Inter'])));
        $this->assertSame('custom', StorefrontBranding::templateFor(new Tenant(['button_style' => 'square', 'card_style' => 'soft', 'font_family' => 'Lora'])));
        // Legacy names normalise first: rounded-full = pill, shadow = elevated; an unknown font falls back to Plus Jakarta Sans.
        $this->assertSame('modern', StorefrontBranding::templateFor(new Tenant(['button_style' => 'rounded-full', 'card_style' => 'shadow', 'font_family' => 'Comic'])));
    }

    private function contrast(string $first, string $second): float
    {
        $luminance = function (string $hex): float {
            $channels = array_map(function (int $value): float {
                $scaled = $value / 255;

                return $scaled <= 0.04045 ? $scaled / 12.92 : (($scaled + 0.055) / 1.055) ** 2.4;
            }, [hexdec(substr($hex, 1, 2)), hexdec(substr($hex, 3, 2)), hexdec(substr($hex, 5, 2))]);

            return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
        };
        $values = [$luminance($first), $luminance($second)];

        return (max($values) + 0.05) / (min($values) + 0.05);
    }
}
