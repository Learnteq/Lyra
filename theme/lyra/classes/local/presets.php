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
 * Skins (presets): named sets of design token values.
 *
 * A preset only supplies default values. Every value can be overridden in the
 * theme settings; an empty setting means "use the preset value".
 *
 * @package    theme_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class presets {
    /** @var string The preset used on new installations. */
    public const DEFAULT = 'learnteq';

    /**
     * All token keys a preset may define, with the neutral fallback values.
     *
     * @return array<string, string>
     */
    public static function base(): array {
        return [
            'primary' => '#2b4f81',
            'accent' => '#d9822b',
            'ink' => '#172030',
            'canvas' => '#fafaf8',
            'surface' => '#ffffff',
            'primarydark' => '#94b6e6',
            'accentdark' => '#f0a35e',
            'inkdark' => '#e6eaf0',
            'canvasdark' => '#10151d',
            'surfacedark' => '#171e28',
            'headingfont' => 'display',
            'bodyfont' => 'text',
            'radius' => '12',
            'density' => 'comfortable',
            'shadow' => 'soft',
            'typescale' => '1.25',
            'buttonstyle' => 'solid',
            'buttonhover' => 'darken',
            'buttonsize' => 'regular',
            'buttontransform' => 'none',
            'buttonweight' => '600',
            'linkeffect' => 'rect',
            'cardhover' => 'none',
            'accentline' => '0',
            'radiusbutton' => '',
            'radiusfield' => '',
            'radiuscard' => '',
            'radiuschip' => '',
            'radiusmenu' => '',
            'radiusimage' => '',
        ];
    }

    /**
     * Definitions of the bundled presets.
     *
     * The Learnteq preset uses the brand colours and the house font (Poppins) of learnteq.de.
     *
     * @return array<string, array<string, string>>
     */
    public static function definitions(): array {
        return [
            'learnteq' => [
                // Brand values from learnteq.de (Elementor global colours and typography, 2026-11-05).
                'primary' => '#117dd6',
                'accent' => '#2be19e',
                'ink' => '#141b23',
                'canvas' => '#f6f9fc',
                'surface' => '#ffffff',
                'primarydark' => '#5aaef0',
                'accentdark' => '#2be19e',
                'inkdark' => '#e5edf7',
                'canvasdark' => '#0c1022',
                'surfacedark' => '#141b2e',
                'headingfont' => 'brand',
                'bodyfont' => 'brand',
                // Style of the Learnteq logo: generous rounding (about a fifth of the height),
                // the mint to blue gradient, confident Poppins weights.
                'radius' => '16',
                'radiusbutton' => '12',
                'radiusfield' => '10',
                'radiuscard' => '22',
                'density' => 'comfortable',
                'shadow' => 'soft',
                'typescale' => '1.25',
                'buttonstyle' => 'gradient',
                'buttonhover' => 'lift',
                'linkeffect' => 'rect',
                'cardhover' => 'lift',
                'accentline' => '1',
            ],
            'university' => [
                'primary' => '#23395b',
                'accent' => '#b08d57',
                'ink' => '#1a1f29',
                'canvas' => '#f7f6f2',
                'surface' => '#ffffff',
                'primarydark' => '#9fb5d9',
                'accentdark' => '#d5b27c',
                'inkdark' => '#e9e7e1',
                'canvasdark' => '#12151b',
                'surfacedark' => '#1a1e26',
                'headingfont' => 'display',
                'radius' => '6',
                'density' => 'airy',
                'shadow' => 'soft',
                'typescale' => '1.333',
            ],
            'academy' => [
                'primary' => '#0e6e6e',
                'accent' => '#3d4fe0',
                'ink' => '#162022',
                'canvas' => '#f5f7f8',
                'surface' => '#ffffff',
                'primarydark' => '#6fcfcf',
                'accentdark' => '#9aa5ff',
                'inkdark' => '#e3ecee',
                'canvasdark' => '#0d1415',
                'surfacedark' => '#152022',
                'headingfont' => 'text',
                'radius' => '8',
                'density' => 'compact',
                'shadow' => 'lifted',
                'typescale' => '1.2',
            ],
            'school' => [
                'primary' => '#6a3fb5',
                'accent' => '#f4b400',
                'ink' => '#221a33',
                'canvas' => '#fffdf8',
                'surface' => '#ffffff',
                'primarydark' => '#c4a8f5',
                'accentdark' => '#ffd25e',
                'inkdark' => '#efe9f8',
                'canvasdark' => '#15111d',
                'surfacedark' => '#1e1829',
                'headingfont' => 'text',
                'radius' => '18',
                'density' => 'comfortable',
                'shadow' => 'lifted',
                'typescale' => '1.25',
            ],
            'marketplace' => [
                'primary' => '#c0392b',
                'accent' => '#1b998b',
                'ink' => '#1f1a1a',
                'canvas' => '#faf8f6',
                'surface' => '#ffffff',
                'primarydark' => '#ff9b8f',
                'accentdark' => '#5fd3c4',
                'inkdark' => '#f1ebea',
                'canvasdark' => '#161212',
                'surfacedark' => '#201a1a',
                'headingfont' => 'display',
                'radius' => '14',
                'density' => 'comfortable',
                'shadow' => 'lifted',
                'typescale' => '1.25',
            ],
            'studio' => [
                // Calm product look: warm neutral surfaces, very round panels, near black buttons,
                // bold tight headings (heading weight and spacing: scss/lyra/_presets.scss).
                'primary' => '#272b35',
                'accent' => '#4a6cf7',
                'ink' => '#1f232c',
                'canvas' => '#f4f3f0',
                'surface' => '#ffffff',
                'primarydark' => '#e8eaf0',
                'accentdark' => '#8fa2ff',
                'inkdark' => '#ecebe7',
                'canvasdark' => '#131418',
                'surfacedark' => '#1c1e24',
                'headingfont' => 'lib-figtree',
                'bodyfont' => 'lib-figtree',
                'radius' => '16',
                'radiusbutton' => '12',
                'radiusfield' => '12',
                'radiuscard' => '32',
                'radiusimage' => '24',
                'density' => 'airy',
                'shadow' => 'none',
                'typescale' => '1.25',
                'buttonstyle' => 'solid',
                'buttonhover' => 'lift',
                'linkeffect' => 'underline',
                'cardhover' => 'border',
            ],
        ];
    }

    /**
     * Names of all presets.
     *
     * @return string[]
     */
    public static function names(): array {
        return array_keys(self::definitions());
    }

    /**
     * Resolve a preset to a full token map.
     *
     * @param string|null $name Preset name; unknown names resolve to the default preset.
     * @return array<string, string>
     */
    public static function get(?string $name): array {
        $definitions = self::definitions();
        if (!isset($definitions[$name])) {
            $name = self::DEFAULT;
        }
        return array_merge(self::base(), $definitions[$name]);
    }

    /**
     * Options for admin select settings and the setup wizard.
     *
     * @return array<string, string> name => localised label
     */
    public static function choices(): array {
        $choices = [];
        foreach (self::names() as $name) {
            $choices[$name] = get_string('preset_' . $name, 'theme_lyra');
        }
        return $choices;
    }
}
