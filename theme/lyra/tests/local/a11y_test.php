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

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/theme/lyra/lib.php');

/**
 * Tests for the personal display preferences.
 *
 * @package    theme_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(a11y::class)]
final class a11y_test extends \advanced_testcase {
    /**
     * Invalid input is normalised to defaults; only non defaults become attributes.
     */
    public function test_normalise_and_attributes(): void {
        $prefs = a11y::normalise('{"textsize":"xl","contrast":"high","font":"comic","evil":"<script>"}');
        $this->assertSame('xl', $prefs['textsize']);
        $this->assertSame('high', $prefs['contrast']);
        $this->assertSame('brand', $prefs['font']);
        $this->assertArrayNotHasKey('evil', $prefs);
        $this->assertSame(['data-lyra-textsize' => 'xl', 'data-lyra-contrast' => 'high'], a11y::attributes($prefs));
        $this->assertSame([], a11y::attributes(a11y::normalise(null)));
    }

    /**
     * Logged in users read their stored preference; the clean callback stores normalised JSON.
     */
    public function test_preference_roundtrip(): void {
        $this->resetAfterTest();
        $this->setUser($this->getDataGenerator()->create_user());
        set_user_preference(a11y::PREFERENCE, theme_lyra_clean_a11y_preference('{"spacing":"wide","links":"nope"}', ''));
        $prefs = a11y::current();
        $this->assertSame('wide', $prefs['spacing']);
        $this->assertSame('auto', $prefs['links']);
        $this->assertSame('preference', a11y::panel_context()['persist']);
    }

    /**
     * The personal colour mode wins over the site setting on Moodle 5.0 to 5.2 and can be switched off.
     */
    public function test_colour_mode(): void {
        global $CFG;
        $this->resetAfterTest();
        $dark = a11y::normalise('{"colourmode":"dark"}');
        $light = a11y::normalise('{"colourmode":"light"}');
        $auto = a11y::normalise('{"colourmode":"purple"}');
        $this->assertSame('auto', $auto['colourmode']);
        if ((int) $CFG->branch >= 503) {
            // Moodle has its own colour modes: Lyra offers no choice.
            $this->assertFalse(a11y::colour_mode_available());
            $this->assertSame('off', a11y::colour_mode('off', $dark));
            $this->assertFalse(a11y::panel_context()['hascolourmodes']);
            return;
        }
        $this->assertTrue(a11y::colour_mode_available());
        $this->assertSame('dark', a11y::colour_mode('off', $dark));
        $this->assertSame('off', a11y::colour_mode('system', $light));
        $this->assertSame('system', a11y::colour_mode('system', $auto));
        $this->assertSame('dark', a11y::colour_mode('dark', $auto));
        $this->assertTrue(a11y::panel_context()['hascolourmodes']);
        // Switched off by the site: the site setting applies to everybody.
        set_config('darkmodeswitch', 0, 'theme_lyra');
        $this->assertFalse(a11y::colour_mode_available());
        $this->assertSame('system', a11y::colour_mode('system', $light));
        $this->assertFalse(a11y::panel_context()['hascolourmodes']);
    }
}
