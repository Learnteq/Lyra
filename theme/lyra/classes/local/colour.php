<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace theme_lyra\local;

/**
 * Small, dependency free colour helpers (parsing, WCAG contrast, mixing).
 *
 * @package    theme_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class colour {
    /** @var float Minimum WCAG 2.2 AA contrast ratio for normal text. */
    public const AA_TEXT = 4.5;

    /** @var float Minimum WCAG 2.2 AA contrast ratio for large text and UI components. */
    public const AA_UI = 3.0;

    /** @var float WCAG 2.2 AAA contrast ratio for normal text (used for body text). */
    public const AAA_TEXT = 7.0;

    /** @var float Contrast Lyra uses for secondary (muted) text, above the AA minimum. */
    public const MUTED_TEXT = 5.5;

    /** @var float Minimum contrast between links and surrounding text when links are not underlined (WCAG technique G183). */
    public const LINK_TO_TEXT = 3.0;

    /**
     * Normalise a hex colour to the six digit lower case form.
     *
     * @param string|null $value Any of #rgb, #rrggbb, rgb, rrggbb.
     * @return string|null The normalised colour (#rrggbb) or null when invalid.
     */
    public static function normalise(?string $value): ?string {
        $value = strtolower(trim((string) $value));
        $value = ltrim($value, '#');
        if (preg_match('/^[0-9a-f]{3}$/', $value)) {
            $value = $value[0] . $value[0] . $value[1] . $value[1] . $value[2] . $value[2];
        }
        if (!preg_match('/^[0-9a-f]{6}$/', $value)) {
            return null;
        }
        return '#' . $value;
    }

    /**
     * Convert a hex colour to an RGB triplet.
     *
     * @param string $hex A colour accepted by {@see normalise()}.
     * @return int[] [r, g, b] in the range 0..255.
     * @throws \coding_exception When the colour is invalid.
     */
    public static function to_rgb(string $hex): array {
        $norm = self::normalise($hex);
        if ($norm === null) {
            throw new \coding_exception('Invalid colour: ' . s($hex));
        }
        return [
            hexdec(substr($norm, 1, 2)),
            hexdec(substr($norm, 3, 2)),
            hexdec(substr($norm, 5, 2)),
        ];
    }

    /**
     * Format an RGB triplet the way Bootstrap expects it in *-rgb variables.
     *
     * @param string $hex Colour.
     * @return string For example "31, 78, 121".
     */
    public static function rgb_list(string $hex): string {
        return implode(', ', self::to_rgb($hex));
    }

    /**
     * Convert an RGB triplet back to hex.
     *
     * @param array $rgb [r, g, b].
     * @return string #rrggbb
     */
    public static function from_rgb(array $rgb): string {
        $out = '#';
        foreach ($rgb as $channel) {
            $out .= str_pad(dechex((int) max(0, min(255, round($channel)))), 2, '0', STR_PAD_LEFT);
        }
        return $out;
    }

    /**
     * Relative luminance according to WCAG 2.2.
     *
     * @param string $hex Colour.
     * @return float 0 (black) .. 1 (white).
     */
    public static function luminance(string $hex): float {
        $lin = array_map(static function (int $c): float {
            $c = $c / 255;
            return $c <= 0.04045 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
        }, self::to_rgb($hex));
        return 0.2126 * $lin[0] + 0.7152 * $lin[1] + 0.0722 * $lin[2];
    }

    /**
     * WCAG contrast ratio between two colours.
     *
     * @param string $a First colour.
     * @param string $b Second colour.
     * @return float Ratio between 1 and 21, rounded to two decimals.
     */
    public static function contrast(string $a, string $b): float {
        $la = self::luminance($a);
        $lb = self::luminance($b);
        $ratio = (max($la, $lb) + 0.05) / (min($la, $lb) + 0.05);
        return round($ratio, 2);
    }

    /**
     * Pick the more readable of two foreground colours for a background.
     *
     * @param string $background Background colour.
     * @param string $light Light candidate.
     * @param string $dark Dark candidate.
     * @return string The candidate with the higher contrast.
     */
    public static function readable_on(string $background, string $light = '#ffffff', string $dark = '#101418'): string {
        return self::contrast($background, $light) >= self::contrast($background, $dark) ? $light : $dark;
    }

    /**
     * Mix two colours in sRGB.
     *
     * @param string $a First colour.
     * @param string $b Second colour.
     * @param float $weight Share of $b, 0..1.
     * @return string Mixed colour.
     */
    public static function mix(string $a, string $b, float $weight): string {
        $ra = self::to_rgb($a);
        $rb = self::to_rgb($b);
        $out = [];
        for ($i = 0; $i < 3; $i++) {
            $out[] = $ra[$i] * (1 - $weight) + $rb[$i] * $weight;
        }
        return self::from_rgb($out);
    }

    /**
     * Darken or lighten a colour step by step until it reaches a contrast target.
     *
     * Used to derive an accessible "strong" variant of a decorative accent colour.
     *
     * @param string $colour Starting colour.
     * @param string $background Background it must contrast with.
     * @param float $target Target ratio.
     * @return string Adjusted colour (unchanged when it already passes).
     */
    public static function ensure_contrast(string $colour, string $background, float $target = self::AA_TEXT): string {
        $colour = self::normalise($colour) ?? '#000000';
        $towards = self::luminance($background) > 0.4 ? '#000000' : '#ffffff';
        $step = 0;
        $current = $colour;
        while (self::contrast($current, $background) < $target && $step < 20) {
            $step++;
            $current = self::mix($colour, $towards, $step * 0.05);
        }
        return $current;
    }

    /**
     * Find the variant of a colour closest to the original that meets several contrast targets.
     *
     * The colour is mixed towards black and towards white in 2 % steps; the first step that
     * satisfies every target wins, preferring the direction that needs fewer steps.
     *
     * @param string $colour Starting colour.
     * @param array $targets List of [backgroundcolour, minimumratio].
     * @return string|null Matching colour, or null when no variant meets all targets.
     */
    public static function satisfy(string $colour, array $targets): ?string {
        $colour = self::normalise($colour) ?? '#000000';
        $passes = static function (string $candidate) use ($targets): bool {
            foreach ($targets as [$background, $min]) {
                if (self::contrast($candidate, $background) < $min) {
                    return false;
                }
            }
            return true;
        };
        if ($passes($colour)) {
            return $colour;
        }
        for ($step = 1; $step <= 50; $step++) {
            foreach (['#000000', '#ffffff'] as $towards) {
                $candidate = self::mix($colour, $towards, $step * 0.02);
                if ($passes($candidate)) {
                    return $candidate;
                }
            }
        }
        return null;
    }
}
