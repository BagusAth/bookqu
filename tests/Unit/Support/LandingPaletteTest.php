<?php

declare(strict_types=1);

namespace Tests\Unit\Support;

use App\Support\BrandTone;
use App\Support\LandingPalette;
use PHPUnit\Framework\TestCase;

/** D-036: whatever colours the owner picks, the text of the landing page stays readable. */
class LandingPaletteTest extends TestCase
{
    private const array PAIRS = [
        ['--on-field', '--field'], ['--on-action', '--action'], ['--on-accent', '--accent'], ['--ink', '--soft'], ['--ink', '--soft-strong'],
        ['--muted', '--soft'], ['--brand-text', '--soft-strong'], ['--accent-text', '--soft'],
    ];

    public function test_every_text_pair_reaches_wcag_aa(): void
    {
        $colors = ['#FFFFFF', '#000000', '#808080', '#FFFF00', '#00FF00', '#00FFFF', '#FF0000', '#0000FF', '#FF00FF', '#F7E34B', '#5746D9', '#8FD3C7', '#C97B12'];
        foreach (LandingPalette::PALETTES as $palette) {
            array_push($colors, $palette['primary'], $palette['accent'], $palette['companion']);
        }

        foreach (array_unique($colors) as $primary) {
            foreach ([$primary, '#FFC53D', '#17907F'] as $accent) {
                $variables = LandingPalette::variables(['primary' => $primary, 'accent' => $accent, 'companion' => $primary]);
                foreach ($variables as $name => $hex) {
                    $this->assertMatchesRegularExpression('/^#[0-9A-Fa-f]{6}$/', $hex, $name);
                }
                foreach (self::PAIRS as [$text, $background]) {
                    $this->assertGreaterThanOrEqual(4.5, BrandTone::contrast($variables[$text], $variables[$background]), "$text on $background for $primary and $accent");
                }
            }
        }
    }

    public function test_the_brand_colour_leads_until_the_owner_picks_colours(): void
    {
        $none = ['primary' => null, 'accent' => null, 'companion' => null];

        $this->assertSame(['primary' => '#0A75B5', 'accent' => '#FFB703', 'companion' => '#E85D4A'], LandingPalette::resolve($none, '#0a75b5'));
        $this->assertSame('#112233', LandingPalette::resolve(['primary' => '#112233'] + $none, '#0a75b5')['primary']);
    }
}
