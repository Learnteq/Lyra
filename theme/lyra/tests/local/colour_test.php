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
 * Tests for the colour helpers.
 *
 * @package    theme_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(colour::class)]
final class colour_test extends \basic_testcase {
    /**
     * Normalisation accepts short and long hex and rejects everything else.
     */
    public function test_normalise(): void {
        $this->assertSame('#aabbcc', colour::normalise('#ABC'));
        $this->assertSame('#1f4e79', colour::normalise('1F4E79'));
        $this->assertNull(colour::normalise('red'));
        $this->assertNull(colour::normalise('#12345'));
        $this->assertNull(colour::normalise('rgb(1,2,3)'));
        $this->assertNull(colour::normalise(null));
    }

    /**
     * Contrast ratios match the WCAG reference values.
     */
    public function test_contrast(): void {
        $this->assertSame(21.0, colour::contrast('#000000', '#ffffff'));
        $this->assertSame(1.0, colour::contrast('#777777', '#777777'));
        // Reference value for #767676 on white is 4.54:1.
        $this->assertEqualsWithDelta(4.54, colour::contrast('#767676', '#ffffff'), 0.01);
    }

    /**
     * The more readable foreground is picked.
     */
    public function test_readable_on(): void {
        $this->assertSame('#ffffff', colour::readable_on('#1f4e79'));
        $this->assertSame('#101418', colour::readable_on('#f4b400'));
    }

    /**
     * ensure_contrast() always reaches the requested ratio.
     */
    public function test_ensure_contrast(): void {
        foreach (['#f4b400', '#e8803a', '#88c0ff', '#ffffff'] as $colour) {
            $adjusted = colour::ensure_contrast($colour, '#fbfaf7', colour::AA_TEXT);
            $this->assertGreaterThanOrEqual(colour::AA_TEXT, colour::contrast($adjusted, '#fbfaf7'), $colour);
        }
        foreach (['#1f4e79', '#000000'] as $colour) {
            $adjusted = colour::ensure_contrast($colour, '#0f1620', colour::AA_TEXT);
            $this->assertGreaterThanOrEqual(colour::AA_TEXT, colour::contrast($adjusted, '#0f1620'), $colour);
        }
        // Colours that already pass are returned unchanged.
        $this->assertSame('#1f4e79', colour::ensure_contrast('#1f4e79', '#ffffff'));
    }

    /**
     * Mixing and RGB conversion.
     */
    public function test_mix_and_rgb(): void {
        $this->assertSame('#808080', colour::mix('#000000', '#ffffff', 0.5025));
        $this->assertSame('31, 78, 121', colour::rgb_list('#1f4e79'));
        $this->expectException(\coding_exception::class);
        colour::to_rgb('nope');
    }

    /**
     * satisfy() finds a variant that meets several targets or reports that none exists.
     */
    public function test_satisfy(): void {
        $link = colour::satisfy('#117dd6', [['#f6f9fc', 4.5], ['#ffffff', 4.5], ['#141b23', 3.0]]);
        $this->assertNotNull($link);
        $this->assertGreaterThanOrEqual(4.5, colour::contrast($link, '#ffffff'));
        $this->assertGreaterThanOrEqual(3.0, colour::contrast($link, '#141b23'));
        // Impossible: 5:1 to white and 5:1 to black at the same time (the maximum for both is about 4.58).
        $this->assertNull(colour::satisfy('#777777', [['#ffffff', 5.0], ['#000000', 5.0]]));
    }
}
