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

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/cohort/lib.php');

/**
 * Tests for section visibility rules.
 *
 * @package    local_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(visibility::class)]
final class visibility_test extends \advanced_testcase {
    /**
     * Audience, time window and language.
     */
    public function test_audience_time_language(): void {
        $this->resetAfterTest();
        $loggedin = visibility::normalise(['audience' => 'loggedin']);
        $guests = visibility::normalise(['audience' => 'guests']);
        $this->setUser(0);
        $this->assertFalse(visibility::is_visible($loggedin));
        $this->assertTrue(visibility::is_visible($guests));
        $this->setUser($this->getDataGenerator()->create_user());
        $this->assertTrue(visibility::is_visible($loggedin));
        $this->assertFalse(visibility::is_visible($guests));

        $window = visibility::normalise(['from' => 1000, 'until' => 2000]);
        $this->assertFalse(visibility::is_visible($window, 999));
        $this->assertTrue(visibility::is_visible($window, 1500));
        $this->assertFalse(visibility::is_visible($window, 2001));

        $this->assertTrue(visibility::is_visible(visibility::normalise(['langs' => ['en']])));
        $this->assertFalse(visibility::is_visible(visibility::normalise(['langs' => ['de']])));
        $this->assertFalse(visibility::is_restricted(visibility::normalise([])));
    }

    /**
     * Roles (assigned anywhere) and cohorts.
     */
    public function test_roles_and_cohorts(): void {
        $this->resetAfterTest();
        $gen = $this->getDataGenerator();
        $teacher = $gen->create_user();
        $student = $gen->create_user();
        $course = $gen->create_course();
        $gen->enrol_user($teacher->id, $course->id, 'editingteacher');
        $gen->enrol_user($student->id, $course->id, 'student');
        $cohort = $gen->create_cohort();
        cohort_add_member($cohort->id, $student->id);

        $teachers = visibility::normalise(['roles' => ['editingteacher']]);
        $members = visibility::normalise(['cohorts' => [$cohort->id]]);
        $this->setUser($teacher);
        visibility::reset_caches();
        $this->assertTrue(visibility::is_visible($teachers));
        $this->assertFalse(visibility::is_visible($members));
        $this->setUser($student);
        visibility::reset_caches();
        $this->assertFalse(visibility::is_visible($teachers));
        $this->assertTrue(visibility::is_visible($members));
    }
}
