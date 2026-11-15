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
 * Tests for the output hook callbacks.
 *
 * @package    theme_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(hook_listener::class)]
final class hook_listener_test extends \advanced_testcase {
    /**
     * The dark mode fallback applies only below Moodle 5.3 and only to known values.
     */
    public function test_dark_mode_fallback(): void {
        global $CFG;
        $this->resetAfterTest();
        $branch = $CFG->branch;
        try {
            $CFG->branch = '500';
            $this->assertSame('off', hook_listener::dark_mode_fallback((object) []));
            $this->assertSame('system', hook_listener::dark_mode_fallback((object) ['darkmodefallback' => 'system']));
            $this->assertSame('dark', hook_listener::dark_mode_fallback((object) ['darkmodefallback' => 'dark']));
            $this->assertSame('off', hook_listener::dark_mode_fallback((object) ['darkmodefallback' => 'purple']));
            $CFG->branch = '503';
            $this->assertSame(
                'off',
                hook_listener::dark_mode_fallback((object) ['darkmodefallback' => 'dark']),
                'Core colour modes win from Moodle 5.3'
            );
        } finally {
            $CFG->branch = $branch;
        }
    }

    /**
     * The setup prompt shows only where administrators start their work.
     */
    public function test_shows_setup_prompt(): void {
        $this->assertTrue(hook_listener::shows_setup_prompt('site-index', 'frontpage'));
        $this->assertTrue(hook_listener::shows_setup_prompt('my-index', 'mydashboard'));
        $this->assertTrue(hook_listener::shows_setup_prompt('admin-search', 'admin'));
        $this->assertTrue(hook_listener::shows_setup_prompt('admin-setting-themesettinglyra', 'admin'));
        $this->assertFalse(hook_listener::shows_setup_prompt('local-lyra-manage', 'admin'), 'Builder page list');
        $this->assertFalse(hook_listener::shows_setup_prompt('course-view-topics', 'course'));
        $this->assertFalse(hook_listener::shows_setup_prompt('site-index', 'embedded'));
    }
}
