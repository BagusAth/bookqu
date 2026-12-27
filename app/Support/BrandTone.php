<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Lighter and darker versions of a business colour with the same hue, worked out in OKLCH. Mixing with black
 * turns yellow into olive and pink into grey-brown; here the colour keeps its share of the strongest chroma the
 * screen can show at the new lightness, so a darkened brand stays recognisable.
 */
final class BrandTone
{
    private function __construct(
        public readonly string $hex,
        public readonly float $lightness,
        public readonly float $chroma,
        public readonly float $hue,
    ) {}

    public static function of(string $hex): self
    {
        [$red, $green, $blue] = array_map(self::linear(...), self::channels($hex));
        $long = (0.4122214708 * $red + 0.5363325363 * $green + 0.0514459929 * $blue) ** (1 / 3);
        $medium = (0.2119034982 * $red + 0.6806995451 * $green + 0.1073969566 * $blue) ** (1 / 3);
        $short = (0.0883024619 * $red + 0.2817188376 * $green + 0.6299787005 * $blue) ** (1 / 3);
        $a = 1.9779984951 * $long - 2.4285922050 * $medium + 0.4505937099 * $short;
        $b = 0.0259040371 * $long + 0.7827717662 * $medium - 0.8086757660 * $short;

        return new self(
            strtoupper($hex),
            0.2104542553 * $long + 0.7936177850 * $medium - 0.0040720468 * $short,
            hypot($a, $b),
            fmod(rad2deg(atan2($b, $a)) + 360, 360),
        );
    }

    /** White, grey, black, and pale colours that only read as off-white: no hue to build a button from. */
    public function isNeutral(): bool
    {
        return $this->chroma < 0.03 || ($this->lightness > 0.94 && $this->chroma < 0.05);
    }

    /** The same hue at another lightness (0–1). */
    public function at(float $lightness): self
    {
        $lightness = max(0.0, min(1.0, $lightness));
        $share = min(1.0, $this->chroma / max(0.0001, self::maxChroma($this->lightness, $this->hue)));

        return self::of(self::toHex($lightness, $share * self::maxChroma($lightness, $this->hue), $this->hue));
    }

    /** A colour from its parts; the chroma is lowered to the strongest the screen can show. */
    public static function hexFor(float $lightness, float $chroma, float $hue): string
    {
        $lightness = max(0.0, min(1.0, $lightness));

        return self::toHex($lightness, min(max(0.0, $chroma), self::maxChroma($lightness, $hue)), $hue);
    }

    /** The same lightness and strength in a neighbouring hue. */
    public function turnedTo(float $hue): self
    {
        $share = min(1.0, $this->chroma / max(0.0001, self::maxChroma($this->lightness, $this->hue)));

        return self::of(self::toHex($this->lightness, $share * self::maxChroma($this->lightness, $hue), $hue));
    }

    /** The first darker tone that reaches the contrast ratio against a background. */
    public function darkenedTo(string $background, float $ratio): self
    {
        $tone = $this;
        for ($lightness = $this->lightness; self::contrast($tone->hex, $background) < $ratio && $lightness > 0; $lightness -= 0.005) {
            $tone = $this->at($lightness);
        }

        return $tone;
    }

    /** Distance between two hues in degrees (0–180). */
    public function hueDistance(self $other): float
    {
        $distance = abs($this->hue - $other->hue);

        return min($distance, 360 - $distance);
    }

    /** WCAG contrast ratio of two hex colours. */
    public static function contrast(string $first, string $second): float
    {
        $values = [self::luminance($first), self::luminance($second)];

        return (max($values) + 0.05) / (min($values) + 0.05);
    }

    public static function luminance(string $hex): float
    {
        [$red, $green, $blue] = array_map(self::linear(...), self::channels($hex));

        return 0.2126 * $red + 0.7152 * $green + 0.0722 * $blue;
    }

    private static function maxChroma(float $lightness, float $hue): float
    {
        [$low, $high] = [0.0, 0.4];
        for ($step = 0; $step < 18; $step++) {
            $middle = ($low + $high) / 2;
            $channels = self::linearChannels($lightness, $middle, $hue);
            $fits = min($channels) >= -0.0005 && max($channels) <= 1.0005;
            [$low, $high] = $fits ? [$middle, $high] : [$low, $middle];
        }

        return $low;
    }

    /** @return array{float, float, float} */
    private static function linearChannels(float $lightness, float $chroma, float $hue): array
    {
        $a = $chroma * cos(deg2rad($hue));
        $b = $chroma * sin(deg2rad($hue));
        $long = ($lightness + 0.3963377774 * $a + 0.2158037573 * $b) ** 3;
        $medium = ($lightness - 0.1055613458 * $a - 0.0638541728 * $b) ** 3;
        $short = ($lightness - 0.0894841775 * $a - 1.2914855480 * $b) ** 3;

        return [
            4.0767416621 * $long - 3.3077115913 * $medium + 0.2309699292 * $short,
            -1.2684380046 * $long + 2.6097574011 * $medium - 0.3413193965 * $short,
            -0.0041960863 * $long - 0.7034186147 * $medium + 1.7076147010 * $short,
        ];
    }

    private static function toHex(float $lightness, float $chroma, float $hue): string
    {
        return sprintf('#%02X%02X%02X', ...array_map(function (float $value): int {
            $value = max(0.0, min(1.0, $value));

            return (int) round(255 * ($value <= 0.0031308 ? $value * 12.92 : 1.055 * $value ** (1 / 2.4) - 0.055));
        }, self::linearChannels($lightness, $chroma, $hue)));
    }

    /** @return array{int, int, int} */
    private static function channels(string $hex): array
    {
        return [(int) hexdec(substr($hex, 1, 2)), (int) hexdec(substr($hex, 3, 2)), (int) hexdec(substr($hex, 5, 2))];
    }

    private static function linear(int $channel): float
    {
        $scaled = $channel / 255;

        return $scaled <= 0.04045 ? $scaled / 12.92 : (($scaled + 0.055) / 1.055) ** 2.4;
    }
}
