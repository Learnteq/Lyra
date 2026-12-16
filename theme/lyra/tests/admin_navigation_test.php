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
 * The theme settings can be found in the site administration.
 *
 * @package    theme_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversNothing]
final class admin_navigation_test extends \advanced_testcase {
    /**
     * The Appearance tab is built without the settings themselves; the main page has to be in that tree.
     */
    public function test_settings_page_is_listed(): void {
        global $CFG;
        require_once($CFG->libdir . '/adminlib.php');
        $this->resetAfterTest();
        $this->setAdminUser();

        foreach ([false, true] as $fulltree) {
            $themes = admin_get_root(true, $fulltree)->locate('themes');
            $names = [];
            foreach ($themes->children as $child) {
                $names[] = $child->name;
            }
            $lyra = array_values(preg_grep('/lyra/', $names));
            $this->assertSame(['themesettinglyra', 'theme_lyra_customizer', 'theme_lyra_fonts'], $lyra);
        }

        $page = admin_get_root()->locate('themesettinglyra');
        $this->assertNotEmpty($page->get_tabs(), 'The full tree carries the settings');
    }
}
