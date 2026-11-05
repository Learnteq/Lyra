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

namespace local_lyra\local;

/**
 * Section style options (spacing, background, width, alignment, anchor, responsive visibility).
 *
 * @package    local_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class style {
    /** @var array<string, string[]> Option => allowed values (first is the default). */
    public const OPTIONS = [
        'spacing' => ['m', 'none', 's', 'l', 'xl'],
        'background' => ['none', 'surface', 'subtle', 'brand', 'dark'],
        'width' => ['contained', 'wide', 'narrow'],
        'align' => ['start', 'center'],
    ];

    /** @var string[] Breakpoints a section can be hidden on. */
    public const BREAKPOINTS = ['sm', 'md', 'lg'];

    /**
     * Normalise a style array.
     *
     * @param mixed $raw Raw style.
     * @return array Clean style.
     */
    public static function normalise($raw): array {
        $raw = is_array($raw) ? $raw : [];
        $out = [];
        foreach (self::OPTIONS as $key => $values) {
            $out[$key] = in_array($raw[$key] ?? null, $values, true) ? $raw[$key] : $values[0];
        }
        $anchor = strtolower((string) ($raw['anchor'] ?? ''));
        $out['anchor'] = preg_match('/^[a-z][a-z0-9-]{0,40}$/', $anchor) ? $anchor : '';
        $hide = is_array($raw['hide'] ?? null) ? $raw['hide'] : [];
        $out['hide'] = array_values(array_intersect(self::BREAKPOINTS, $hide));
        return $out;
    }

    /**
     * CSS classes for the section wrapper.
     *
     * @param array $style Normalised style.
     * @return string Class list.
     */
    public static function classes(array $style): string {
        $classes = [
            'lyra-space-' . $style['spacing'],
            'lyra-bg-' . $style['background'],
            'lyra-width-' . $style['width'],
            'lyra-align-' . $style['align'],
        ];
        foreach ($style['hide'] as $breakpoint) {
            $classes[] = 'lyra-hide-' . $breakpoint;
        }
        return implode(' ', $classes);
    }
}
