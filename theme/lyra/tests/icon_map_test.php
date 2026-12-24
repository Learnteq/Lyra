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

namespace theme_lyra;

/**
 * Every icon of the Font Awesome map has an SVG file, which sites with the standard icon system show.
 *
 * @package    theme_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversNothing]
final class icon_map_test extends \advanced_testcase {
    /**
     * Moodle checks the same for all plugins of a site (core\output\plugin_checks_test).
     */
    public function test_icons_have_svg_files(): void {
        $map = component_callback('theme_lyra', 'get_fontawesome_icon_map');
        $this->assertNotEmpty($map);
        $dir = \core_component::get_component_directory('theme_lyra');
        foreach (array_keys($map) as $icon) {
            [$component, $name] = explode(':', $icon, 2);
            $this->assertSame('theme_lyra', $component);
            $this->assertFileExists($dir . '/pix/' . $name . '.svg', 'No SVG file for the icon ' . $icon);
        }
    }
}
