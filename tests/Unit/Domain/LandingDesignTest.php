<?php

declare(strict_types=1);

namespace Tests\Unit\Domain;

use App\Domain\Landing\LandingDesign;
use PHPUnit\Framework\TestCase;

/** D-036: the settings of a landing page never carry a value outside the allowed ones. */
class LandingDesignTest extends TestCase
{
    public function test_unknown_values_fall_back_to_the_template_and_texts_are_cut(): void
    {
        $design = LandingDesign::normalize([
            'template' => 'teduh',
            'theme' => ['colors' => ['primary' => 'red;}body{display:none', 'accent' => '#ffb703'], 'font' => 'x"', 'corners' => 'pill', 'button' => ['solid'], 'motion' => false],
            'sections' => [
                ['type' => 'hero', 'visible' => false, 'layout' => 'diagonal', 'tone' => 'n-x', 'content' => ['title' => str_repeat('a', 90), 'images' => ['7', '7', 'x', -1, 9]]],
                ['type' => 'iklan'],
                'bukan bagian',
            ],
        ]);

        $this->assertSame(['primary' => null, 'accent' => '#FFB703', 'companion' => null], $design['theme']['colors']);
        $this->assertSame(['calm', 'pill', 'solid', false], [$design['theme']['font'], $design['theme']['corners'], $design['theme']['button'], $design['theme']['motion']]);
        $hero = $design['sections'][0];
        $this->assertSame([true, 'signature', 'auto', 60, [7, 9]], [$hero['visible'], $hero['layout'], $hero['tone'], mb_strlen($hero['content']['title']), $hero['content']['images']]);
        $this->assertEqualsCanonicalizing(array_diff(array_keys(LandingDesign::SECTIONS), ['free']), array_column($design['sections'], 'id'));
        $this->assertSame($design, LandingDesign::normalize($design), 'A checked design stays the same.');
    }

    public function test_free_sections_keep_their_id_when_moved_and_stop_at_the_limit(): void
    {
        $sections = array_map(fn (string $id): array => ['id' => $id, 'type' => 'free', 'content' => ['title' => $id]], ['free-3', 'free-1', 'free-9', 'free-2']);

        $free = array_values(array_filter(LandingDesign::normalize(['sections' => $sections])['sections'], fn (array $section): bool => $section['type'] === 'free'));

        $this->assertSame(['free-3', 'free-1', 'free-2'], array_column($free, 'id'));
        $this->assertCount(LandingDesign::MAX_FREE_SECTIONS, $free);
    }

    public function test_another_template_keeps_the_content_and_what_the_owner_changed(): void
    {
        $design = LandingDesign::default('arena');
        $design['theme']['font'] = 'neat';
        $design['theme']['colors']['primary'] = '#0B76B8';
        $design['sections'][0]['content']['title'] = 'Judul saya';

        $changed = LandingDesign::withTemplate($design, 'etalase');

        $this->assertSame(['neat', 'rounded', 'raised', '#0B76B8'], [$changed['theme']['font'], $changed['theme']['corners'], $changed['theme']['button'], $changed['theme']['colors']['primary']]);
        $this->assertSame('Judul saya', $changed['sections'][0]['content']['title']);
        $this->assertSame(LandingDesign::TEMPLATES['etalase']['sections'], array_column($changed['sections'], 'id'), 'An untouched order follows the template.');

        $design['sections'] = [$design['sections'][0], ...array_reverse(array_slice($design['sections'], 1))];
        $this->assertSame(array_column($design['sections'], 'id'), array_column(LandingDesign::withTemplate($design, 'etalase')['sections'], 'id'), 'The order of the owner stays.');
        $this->assertSame($design, LandingDesign::withTemplate($design, 'neon'));
    }
}
