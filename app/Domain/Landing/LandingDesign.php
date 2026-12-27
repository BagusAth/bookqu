<?php

declare(strict_types=1);

namespace App\Domain\Landing;

/**
 * The settings of a landing page (D-036, FR-PUBLIC-007): one template, a theme and an ordered list of sections. Every
 * allowed value lives here. Settings from a form or the database pass `normalize()`, so an unknown value becomes the
 * default of the template and nothing the owner typed can reach a class name or a style.
 *
 * @phpstan-type LandingSection array{id: string, type: string, visible: bool, layout: string, tone: string, content: array<string, mixed>}
 * @phpstan-type LandingTheme array{colors: array{primary: ?string, accent: ?string, companion: ?string}, font: string, corners: string, button: string, motion: bool}
 * @phpstan-type LandingSettings array{version: int, template: string, theme: LandingTheme, sections: list<LandingSection>}
 */
final class LandingDesign
{
    public const int VERSION = 1;

    public const int MAX_FREE_SECTIONS = 3;

    public const int MAX_QUESTIONS = 8;

    public const int STEPS = 3;

    /** The opening section always comes first and is always visible. */
    public const string OPENING = 'hero';

    public const string FREE = 'free';

    public const string COLOR_PATTERN = '/^#[0-9A-Fa-f]{6}$/';

    /** @var array<string, array{label: string, note: string, font: string, corners: string, button: string, sections: list<string>, hidden: list<string>}> */
    public const array TEMPLATES = [
        'arena' => [
            'label' => 'Arena', 'note' => 'Tegas dan bertenaga', 'font' => 'bold', 'corners' => 'square', 'button' => 'solid',
            'sections' => ['hero', 'services', 'about', 'steps', 'gallery', 'hours', 'reviews', 'promo', 'faq', 'team', 'location', 'closing'], 'hidden' => ['team'],
        ],
        'etalase' => [
            'label' => 'Etalase', 'note' => 'Seperti depan toko', 'font' => 'sign', 'corners' => 'rounded', 'button' => 'raised',
            'sections' => ['hero', 'services', 'team', 'about', 'steps', 'reviews', 'hours', 'promo', 'faq', 'gallery', 'location', 'closing'], 'hidden' => ['gallery'],
        ],
        'teduh' => [
            'label' => 'Teduh', 'note' => 'Tenang dan lembut', 'font' => 'calm', 'corners' => 'pill', 'button' => 'solid',
            'sections' => ['hero', 'about', 'services', 'steps', 'hours', 'gallery', 'reviews', 'faq', 'team', 'promo', 'location', 'closing'], 'hidden' => ['team', 'promo'],
        ],
        'bingkai' => [
            'label' => 'Bingkai', 'note' => 'Gambar jadi bintang', 'font' => 'creative', 'corners' => 'square', 'button' => 'solid',
            'sections' => ['hero', 'about', 'services', 'gallery', 'steps', 'team', 'reviews', 'hours', 'faq', 'promo', 'location', 'closing'], 'hidden' => ['promo'],
        ],
    ];

    /** @var array<string, array{label: string, heading: string, body: string}> Both families of a pair come from Google Fonts. */
    public const array FONTS = [
        'bold' => ['label' => 'Tegas', 'heading' => 'Barlow Condensed', 'body' => 'Barlow'],
        'sign' => ['label' => 'Papan nama', 'heading' => 'Lilita One', 'body' => 'Nunito Sans'],
        'calm' => ['label' => 'Tenang', 'heading' => 'Philosopher', 'body' => 'Mulish'],
        'creative' => ['label' => 'Kreatif', 'heading' => 'Bricolage Grotesque', 'body' => 'Instrument Sans'],
        'neat' => ['label' => 'Rapi', 'heading' => 'Plus Jakarta Sans', 'body' => 'Plus Jakarta Sans'],
        'classic' => ['label' => 'Klasik', 'heading' => 'Lora', 'body' => 'Inter'],
    ];

    /** @var array<string, string> */
    public const array CORNERS = ['square' => 'Kotak', 'rounded' => 'Membulat', 'pill' => 'Pil'];

    /** @var array<string, string> */
    public const array BUTTONS = ['solid' => 'Penuh', 'outline' => 'Garis', 'raised' => 'Timbul'];

    /** @var array<string, string> */
    public const array TONES = ['auto' => 'Otomatis', 'plain' => 'Putih', 'soft' => 'Lembut', 'companion' => 'Pendamping', 'brand' => 'Merek'];

    /** @var array<string, array{label: string, layouts: array<string, string>}> The first layout is the template's own. */
    public const array SECTIONS = [
        'hero' => ['label' => 'Pembuka', 'layouts' => ['signature' => 'Khas', 'split' => 'Belah dua', 'center' => 'Di tengah']],
        'services' => ['label' => 'Layanan', 'layouts' => ['signature' => 'Khas', 'cards' => 'Kartu', 'list' => 'Daftar harga']],
        'about' => ['label' => 'Tentang', 'layouts' => ['signature' => 'Khas', 'picture' => 'Dengan gambar', 'statement' => 'Kalimat besar']],
        'steps' => ['label' => 'Cara booking', 'layouts' => ['signature' => 'Khas', 'row' => 'Sebaris']],
        'gallery' => ['label' => 'Galeri', 'layouts' => ['signature' => 'Khas', 'grid' => 'Kotak-kotak', 'slide' => 'Geser']],
        'hours' => ['label' => 'Jam buka', 'layouts' => ['signature' => 'Khas', 'table' => 'Tabel']],
        'reviews' => ['label' => 'Ulasan', 'layouts' => ['signature' => 'Khas', 'cards' => 'Kartu', 'single' => 'Satu besar']],
        'team' => ['label' => 'Tim', 'layouts' => ['signature' => 'Khas', 'row' => 'Sebaris']],
        'promo' => ['label' => 'Promo', 'layouts' => ['signature' => 'Khas']],
        'faq' => ['label' => 'Tanya jawab', 'layouts' => ['signature' => 'Khas']],
        'location' => ['label' => 'Lokasi dan kontak', 'layouts' => ['signature' => 'Di samping', 'wide' => 'Lebar']],
        'closing' => ['label' => 'Penutup', 'layouts' => ['signature' => 'Khas']],
        'free' => ['label' => 'Teks dan gambar', 'layouts' => ['left' => 'Gambar di kiri', 'right' => 'Gambar di kanan']],
    ];

    /**
     * Longest texts per section, in characters. An empty text means the ready-made one is shown.
     *
     * @var array<string, array<string, int>>
     */
    public const array TEXTS = [
        'hero' => ['title' => 60, 'text' => 140, 'button' => 24],
        'services' => ['title' => 60],
        'about' => ['title' => 60, 'text' => 600],
        'steps' => ['title' => 60],
        'gallery' => ['title' => 60],
        'hours' => ['title' => 60],
        'reviews' => ['title' => 60],
        'team' => ['title' => 60],
        'faq' => ['title' => 60],
        'location' => ['title' => 60],
        'closing' => ['title' => 60, 'text' => 140],
        'free' => ['title' => 60, 'text' => 600],
    ];

    /** @var array<string, array{title: int, text: int}> */
    public const array PAIRS = ['steps' => ['title' => 40, 'text' => 120], 'faq' => ['title' => 100, 'text' => 400]];

    /** @var array<string, int> How many images from the media gallery a section takes. */
    public const array IMAGES = ['hero' => 5, 'about' => 1, 'gallery' => 8, 'location' => 1, 'free' => 1];

    public const int MAX_SERVICES = 6;

    /** @return LandingSettings */
    public static function default(string $template): array
    {
        return self::normalize(['template' => $template]);
    }

    /**
     * @param  array<array-key, mixed>  $input
     * @return LandingSettings
     */
    public static function normalize(array $input): array
    {
        $template = self::pick($input['template'] ?? null, self::TEMPLATES, 'arena');
        $preset = self::TEMPLATES[$template];
        $theme = is_array($input['theme'] ?? null) ? $input['theme'] : [];
        $colors = is_array($theme['colors'] ?? null) ? $theme['colors'] : [];

        return [
            'version' => self::VERSION,
            'template' => $template,
            'theme' => [
                'colors' => [
                    'primary' => self::color($colors['primary'] ?? null),
                    'accent' => self::color($colors['accent'] ?? null),
                    'companion' => self::color($colors['companion'] ?? null),
                ],
                'font' => self::pick($theme['font'] ?? null, self::FONTS, $preset['font']),
                'corners' => self::pick($theme['corners'] ?? null, self::CORNERS, $preset['corners']),
                'button' => self::pick($theme['button'] ?? null, self::BUTTONS, $preset['button']),
                'motion' => ($theme['motion'] ?? true) !== false,
            ],
            'sections' => self::sections(is_array($input['sections'] ?? null) ? $input['sections'] : [], $template),
        ];
    }

    /**
     * Another template for the same page: texts, images and colours stay. Font, corners, button, and the order and
     * visibility of the sections follow the new template only where the owner kept those of the former one.
     *
     * @param  LandingSettings  $design
     * @return LandingSettings
     */
    public static function withTemplate(array $design, string $template): array
    {
        if (! array_key_exists($template, self::TEMPLATES)) {
            return $design;
        }

        $former = self::TEMPLATES[$design['template']];
        foreach (['font', 'corners', 'button'] as $key) {
            if ($design['theme'][$key] === $former[$key]) {
                $design['theme'][$key] = self::TEMPLATES[$template][$key];
            }
        }
        $arrangement = fn (array $sections): array => array_map(fn (array $section): array => [$section['id'], $section['visible']], $sections);
        if ($arrangement($design['sections']) === $arrangement(self::default($design['template'])['sections'])) {
            $sections = array_column($design['sections'], null, 'id');
            $design['sections'] = array_map(fn (array $section): array => ['visible' => $section['visible']] + $sections[$section['id']], self::default($template)['sections']);
        }
        $design['template'] = $template;

        return self::normalize($design);
    }

    /**
     * The records of the business the design points at.
     *
     * @param  array<array-key, mixed>  $design
     * @return array{images: list<int>, services: list<int>, vouchers: list<int>}
     */
    public static function references(array $design): array
    {
        $found = ['images' => [], 'services' => [], 'vouchers' => []];
        foreach (self::normalize($design)['sections'] as $section) {
            array_push($found['images'], ...($section['content']['images'] ?? []));
            array_push($found['services'], ...($section['content']['serviceIds'] ?? []));
            array_push($found['vouchers'], ...array_filter([$section['content']['voucherId'] ?? null]));
        }

        return array_map(fn (array $ids): array => array_values(array_unique($ids)), $found);
    }

    /**
     * The design with only these records left in it.
     *
     * @param  array<array-key, mixed>  $design
     * @param  array{images: list<int>, services: list<int>, vouchers: list<int>}  $allowed
     * @return LandingSettings
     */
    public static function keepReferences(array $design, array $allowed): array
    {
        $design = self::normalize($design);
        foreach ($design['sections'] as $index => $section) {
            $content = $section['content'];
            foreach (['images' => 'images', 'serviceIds' => 'services'] as $key => $kind) {
                if (isset($content[$key])) {
                    $content[$key] = array_values(array_intersect($content[$key], $allowed[$kind]));
                }
            }
            if (isset($content['voucherId']) && ! in_array($content['voucherId'], $allowed['vouchers'], true)) {
                $content['voucherId'] = null;
            }
            $design['sections'][$index]['content'] = $content;
        }

        return $design;
    }

    /**
     * Known sections in the given order, each once, the opening first; sections the page misses join it hidden,
     * before the location. A design without sections takes the order of its template.
     *
     * @param  array<array-key, mixed>  $input
     * @return list<LandingSection>
     */
    private static function sections(array $input, string $template): array
    {
        $preset = self::TEMPLATES[$template];
        if ($input === []) {
            $input = array_map(fn (string $type): array => ['type' => $type, 'visible' => ! in_array($type, $preset['hidden'], true)], $preset['sections']);
        }

        $sections = [];
        // Ids of free sections stay with their section when the owner moves it.
        $freeIds = array_map(fn (int $number): string => self::FREE.'-'.$number, range(1, self::MAX_FREE_SECTIONS));
        foreach ($input as $section) {
            $type = is_array($section) ? ($section['type'] ?? null) : null;
            if (! is_string($type) || ! array_key_exists($type, self::SECTIONS)) {
                continue;
            }
            $id = $type;
            if ($type === self::FREE) {
                $open = array_values(array_diff($freeIds, array_keys($sections)));
                if ($open === []) {
                    continue;
                }
                $id = in_array($section['id'] ?? null, $open, true) ? (string) $section['id'] : $open[0];
            }
            $sections[$id] ??= self::section($id, $type, $section);
        }

        $missing = [];
        foreach ($preset['sections'] as $type) {
            if (! isset($sections[$type])) {
                $missing[$type] = self::section($type, $type, ['visible' => $type === self::OPENING]);
            }
        }

        $opening = $sections[self::OPENING] ?? $missing[self::OPENING];
        $opening['visible'] = true;
        unset($sections[self::OPENING], $missing[self::OPENING]);
        $position = array_search('location', array_keys($sections), true);
        $position = $position === false ? count($sections) : (int) $position;

        return [
            $opening,
            ...array_values(array_slice($sections, 0, $position)),
            ...array_values($missing),
            ...array_values(array_slice($sections, $position)),
        ];
    }

    /**
     * @param  array<array-key, mixed>  $input
     * @return LandingSection
     */
    private static function section(string $id, string $type, array $input): array
    {
        $layouts = self::SECTIONS[$type]['layouts'];

        return [
            'id' => $id,
            'type' => $type,
            'visible' => ($input['visible'] ?? true) !== false,
            'layout' => self::pick($input['layout'] ?? null, $layouts, (string) array_key_first($layouts)),
            'tone' => self::pick($input['tone'] ?? null, self::TONES, 'auto'),
            'content' => self::content($type, is_array($input['content'] ?? null) ? $input['content'] : []),
        ];
    }

    /**
     * @param  array<array-key, mixed>  $input
     * @return array<string, mixed>
     */
    private static function content(string $type, array $input): array
    {
        $content = [];
        foreach (self::TEXTS[$type] ?? [] as $key => $limit) {
            $content[$key] = self::text($input[$key] ?? null, $limit);
        }
        if (isset(self::IMAGES[$type])) {
            $content['images'] = self::ids($input['images'] ?? null, self::IMAGES[$type]);
        }
        if (isset(self::PAIRS[$type])) {
            $content['items'] = self::pairs($type, $input['items'] ?? null);
        }
        if ($type === 'services') {
            $content['serviceIds'] = self::ids($input['serviceIds'] ?? null, self::MAX_SERVICES);
        }
        if ($type === 'promo') {
            $content['voucherId'] = self::ids([$input['voucherId'] ?? null], 1)[0] ?? null;
        }

        return $content;
    }

    /**
     * Null means the ready-made items. The three steps keep their places.
     *
     * @return list<array{title: string, text: string}>|null
     */
    private static function pairs(string $type, mixed $input): ?array
    {
        if (! is_array($input)) {
            return null;
        }

        $items = [];
        foreach (array_slice(array_values($input), 0, $type === 'steps' ? self::STEPS : self::MAX_QUESTIONS) as $item) {
            $item = is_array($item) ? $item : [];
            $items[] = [
                'title' => self::text($item['title'] ?? null, self::PAIRS[$type]['title']),
                'text' => self::text($item['text'] ?? null, self::PAIRS[$type]['text']),
            ];
        }

        return $type === 'steps' ? array_pad($items, self::STEPS, ['title' => '', 'text' => '']) : $items;
    }

    /** @return list<int> */
    private static function ids(mixed $input, int $limit): array
    {
        $ids = array_filter(array_map(fn (mixed $id): int => is_numeric($id) ? (int) $id : 0, is_array($input) ? $input : []), fn (int $id): bool => $id > 0);

        return array_slice(array_values(array_unique($ids)), 0, $limit);
    }

    private static function text(mixed $value, int $limit): string
    {
        return is_string($value) ? trim(mb_substr(trim($value), 0, $limit)) : '';
    }

    private static function color(mixed $value): ?string
    {
        return is_string($value) && preg_match(self::COLOR_PATTERN, $value) === 1 ? strtoupper($value) : null;
    }

    /** @param array<string, mixed> $allowed */
    private static function pick(mixed $value, array $allowed, string $default): string
    {
        return is_string($value) && array_key_exists($value, $allowed) ? $value : $default;
    }
}
