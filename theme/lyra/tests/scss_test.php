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
 * The theme style sheet compiles.
 *
 * @package    theme_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversNothing]
final class scss_test extends \advanced_testcase {
    /**
     * A broken SCSS file leaves the site unstyled without failing any other test.
     */
    public function test_scss_compiles(): void {
        $this->resetAfterTest();
        $css = \theme_config::load('lyra')->get_css_content();
        $this->assertStringContainsString('.coursebox:not(.collapsed)', $css);
        $this->assertStringContainsString('max-width:var(--lyra-container', $css, 'Pages are as wide as the header');
    }

    /**
     * On narrow screens the module of a SCORM package is only lower when the button of the contents list is
     * shown above it. Without a contents list an empty strip stayed below the module.
     */
    public function test_scorm_player_without_contents_list_fills_its_height(): void {
        $this->resetAfterTest();
        $css = \theme_config::load('lyra')->get_css_content();
        $this->assertMatchesRegularExpression('/#scorm_toc_toggle:not\(\.disabled\)\s*\+\s*#scorm_content/', $css);
    }
}
