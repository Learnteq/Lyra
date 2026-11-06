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

namespace tiny_lyra;

/**
 * Tests for tiny_lyra.
 *
 * @package    tiny_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(plugininfo::class)]
final class plugininfo_test extends \advanced_testcase {
    /**
     * Enabled with the capability, buttons and menu items.
     */
    public function test_plugininfo(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $context = \context_course::instance($course->id);
        $this->setUser($this->getDataGenerator()->create_and_enrol($course, 'editingteacher'));
        $this->assertTrue(plugininfo::is_enabled($context, [], []));
        $this->assertSame(['tiny_lyra/tiny_lyra'], plugininfo::get_available_buttons());
        $this->assertSame(['tiny_lyra/tiny_lyra'], plugininfo::get_available_menuitems());
        $this->setUser(0);
        $this->assertFalse(plugininfo::is_enabled($context, [], []));
    }
}
