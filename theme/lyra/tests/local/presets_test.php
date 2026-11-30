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
 * Accessibility guarantees of the bundled presets.
 *
 * @package    theme_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(presets::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(tokens::class)]
final class presets_test extends \advanced_testcase {
    /**
     * Data provider: every preset in both colour modes.
     *
     * @return array
     */
    public static function preset_mode_provider(): array {
        $cases = [];
        foreach (array_keys(presets::definitions()) as $name) {
            $cases[$name . ' light'] = [$name, ''];
            $cases[$name . ' dark'] = [$name, 'dark'];
        }
        return $cases;
    }

    /**
     * Every preset defines every key with a valid value.
     */
    public function test_presets_are_complete(): void {
        $this->assertContains(presets::DEFAULT, presets::names());
        $this->assertGreaterThanOrEqual(5, count(presets::names()));
        foreach (presets::names() as $name) {
            $tokens = presets::get($name);
            foreach (tokens::COLOUR_KEYS as $key) {
                $this->assertNotNull(colour::normalise($tokens[$key]), "$name/$key");
            }
            $this->assertContains($tokens['typescale'], tokens::TYPESCALES);
            $this->assertArrayHasKey($tokens['density'], tokens::DENSITY);
            // Built in or library fonts (the studio preset uses a library font).
            $this->assertTrue(fonts::exists($tokens['headingfont']), "$name/headingfont");
            $this->assertTrue(fonts::exists($tokens['bodyfont']), "$name/bodyfont");
        }
        // Unknown names fall back to the default preset.
        $this->assertSame(presets::get(presets::DEFAULT), presets::get('doesnotexist'));
    }

    /**
     * Text, links and button labels meet WCAG 2.2 AA in every preset and mode.
     *
     * @param string $name Preset.
     * @param string $mode '' or 'dark'.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('preset_mode_provider')]
    public function test_preset_contrast(string $name, string $mode): void {
        $t = presets::get($name);
        $roles = tokens::colour_roles(
            $t['primary' . $mode],
            $t['accent' . $mode],
            $t['ink' . $mode],
            $t['canvas' . $mode],
            $t['surface' . $mode]
        );
        $canvas = $roles['lyra-canvas'];
        $surface = $roles['lyra-surface'];
        // Body text AAA, muted text above AA, links AA.
        $this->assertGreaterThanOrEqual(7.0, colour::contrast($roles['lyra-ink'], $canvas), 'ink on canvas');
        $this->assertGreaterThanOrEqual(7.0, colour::contrast($roles['lyra-ink'], $surface), 'ink on surface');
        $this->assertGreaterThanOrEqual(5.5, colour::contrast($roles['lyra-ink-muted'], $canvas), 'muted on canvas');
        $this->assertGreaterThanOrEqual(5.5, colour::contrast($roles['lyra-ink-muted'], $surface), 'muted on surface');
        $this->assertGreaterThanOrEqual(4.5, colour::contrast($roles['lyra-link'], $canvas), 'link on canvas');
        $this->assertGreaterThanOrEqual(4.5, colour::contrast($roles['lyra-link'], $surface), 'link on surface');
        // Links are not underlined: they stand out from body text by 3:1 (WCAG technique G183) or
        // by a bolder weight (G182).
        $this->assertSame('none', $roles['lyra-link-decoration']);
        if ($roles['lyra-link-weight'] === 'inherit') {
            $this->assertGreaterThanOrEqual(3.0, colour::contrast($roles['lyra-link'], $roles['lyra-ink']), 'link vs text');
        }
        $this->assertGreaterThanOrEqual(
            4.5,
            colour::contrast($roles['lyra-link-subtle'], $roles['lyra-primary-subtle']),
            'link on tinted background'
        );
        $this->assertGreaterThanOrEqual(4.5, colour::contrast($roles['lyra-accent-strong'], $canvas), 'accent text');
        $this->assertGreaterThanOrEqual(
            4.5,
            colour::contrast($roles['lyra-on-primary'], $roles['lyra-primary']),
            'button label on primary'
        );
        $this->assertGreaterThanOrEqual(3.0, colour::contrast($roles['lyra-line-strong'], $canvas), 'field borders');
        $this->assertGreaterThanOrEqual(3.0, colour::contrast($roles['lyra-focus'], $canvas), 'focus ring');
    }
}
