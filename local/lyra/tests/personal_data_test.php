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

/**
 * Personal data and grades: regressions of the second security review.
 *
 * @package    local_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_lyra;

use local_lyra\engagement\activity;
use local_lyra\engagement\events;
use local_lyra\engagement\gamification;
use local_lyra\engagement\progress;
use local_lyra\privacy\provider;

/**
 * Personal data and grades.
 */
#[\PHPUnit\Framework\Attributes\CoversNothing]
final class personal_data_test extends \advanced_testcase {
    /**
     * A graded assignment in a course with one student.
     *
     * @param array $course Course settings.
     * @param int $hidden Number of further, hidden graded items.
     * @return array [course, student]
     */
    private function graded(array $course, int $hidden = 0): array {
        $generator = $this->getDataGenerator();
        $record = $generator->create_course($course);
        $student = $generator->create_and_enrol($record, 'student');
        for ($i = 0; $i <= $hidden; $i++) {
            $item = $generator->create_grade_item(['courseid' => $record->id, 'grademax' => 100]);
            $generator->create_grade_grade(['itemid' => $item->id, 'userid' => $student->id, 'finalgrade' => 80]);
            if ($i > 0) {
                \grade_item::fetch(['id' => $item->id])->set_hidden(1);
            }
        }
        grade_regrade_final_grades($record->id);
        return [$record, $student];
    }

    /**
     * A course event with a time in the future.
     *
     * @param int $courseid Course.
     * @return int Lyra event id.
     */
    private function event(int $courseid): int {
        return events::save((object) ['courseid' => $courseid, 'name' => 'Meeting', 'timestart' => time() + DAYSECS,
            'duration' => 60]);
    }

    /**
     * The celebration preference cannot be set from outside, and only completed courses are celebrated.
     */
    public function test_celebration_cannot_name_other_courses(): void {
        $this->resetAfterTest();
        set_config('gamificationenabled', 1, 'local_lyra');
        $hidden = $this->getDataGenerator()->create_course(['fullname' => 'Secret course', 'visible' => 0]);
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);

        $this->assertFalse(\core_user::can_edit_preference(gamification::CELEBRATE, $user));
        set_user_preference(gamification::CELEBRATE, $hidden->id);
        $this->assertNull(gamification::celebration());
    }

    /**
     * A course that does not show its gradebook to students has no grade on the progress page.
     */
    public function test_grade_respects_show_gradebook_setting(): void {
        $this->resetAfterTest();
        [$course, $student] = $this->graded(['showgrades' => 0]);
        $this->setUser($student);
        $this->assertNull(progress::course_grade((int) $course->id, (int) $student->id));

        $this->setAdminUser();
        [$open, $other] = $this->graded(['showgrades' => 1]);
        $this->setUser($other);
        $this->assertSame(80, progress::course_grade((int) $open->id, (int) $other->id));
    }

    /**
     * A total that contains hidden grades would give them away.
     */
    public function test_grade_total_with_hidden_items_is_not_shown(): void {
        $this->resetAfterTest();
        [$course, $student] = $this->graded(['showgrades' => 1], 1);
        $this->setUser($student);
        $this->assertNull(progress::course_grade((int) $course->id, (int) $student->id));
    }

    /**
     * Students do not see courses that are hidden from them.
     */
    public function test_progress_leaves_out_hidden_courses(): void {
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $open = $generator->create_course();
        $hidden = $generator->create_course(['visible' => 0]);
        $student = $generator->create_user();
        $generator->enrol_user($student->id, $open->id, 'student');
        $generator->enrol_user($student->id, $hidden->id, 'student');
        $this->setUser($student);

        $this->assertEquals([$open->id], array_column(progress::courses((int) $student->id), 'id'));
    }

    /**
     * An active day is only recorded for the person who acted.
     */
    public function test_activity_of_others_does_not_count(): void {
        global $DB;
        $this->resetAfterTest();
        set_config('gamificationenabled', 1, 'local_lyra');
        $generator = $this->getDataGenerator();
        $course = $generator->create_course(['enablecompletion' => 1]);
        $student = $generator->create_and_enrol($course, 'student');
        $page = $generator->create_module('page', ['course' => $course->id]);
        $this->setAdminUser();

        activity::record(\core\event\course_module_completion_updated::create([
            'objectid' => 1,
            'context' => \context_module::instance($page->cmid),
            'relateduserid' => $student->id,
            'other' => ['relateduserid' => $student->id, 'overrideby' => null, 'completionstate' => 1],
        ]));
        $this->assertSame(0, $DB->count_records('local_lyra_activity', ['userid' => $student->id]));
    }

    /**
     * Deleting the calendar entry in Moodle removes the Lyra event and its responses.
     */
    public function test_deleted_calendar_entry_removes_the_event(): void {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/calendar/lib.php');
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $student = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $id = $this->event((int) $course->id);
        events::invite(events::get($id), [(int) $student->id]);

        \calendar_event::load((int) $DB->get_field('local_lyra_event', 'calendareventid', ['id' => $id]))->delete();
        $this->assertSame(0, $DB->count_records('local_lyra_event'));
        $this->assertSame(0, $DB->count_records('local_lyra_eventresponse'));
    }

    /**
     * Responses are exported even without calendar entry, and so are the invitations somebody sent.
     */
    public function test_export_covers_invitations_and_orphaned_responses(): void {
        global $DB;
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $teacher = $generator->create_and_enrol($course, 'editingteacher');
        $student = $generator->create_and_enrol($course, 'student');
        $this->setAdminUser();
        $id = $this->event((int) $course->id);
        $this->setUser($teacher);
        events::invite(events::get($id), [(int) $student->id]);
        $DB->delete_records('event', ['id' => $DB->get_field('local_lyra_event', 'calendareventid', ['id' => $id])]);
        $context = \context_course::instance($course->id);
        $path = [get_string('privacy:path', 'local_lyra'), get_string('privacy:path:events', 'local_lyra')];

        foreach (['responses' => $student, 'invitations' => $teacher] as $key => $user) {
            \core_privacy\local\request\writer::reset();
            provider::export_user_data(new \core_privacy\local\request\approved_contextlist($user, 'local_lyra', [$context->id]));
            $data = \core_privacy\local\request\writer::with_context($context)->get_data($path);
            $this->assertNotEmpty($data->$key ?? null, $key);
        }
    }

    /**
     * The privacy metadata names the calendar and the AI subsystem.
     */
    public function test_metadata_names_calendar_and_ai(): void {
        $collection = provider::get_metadata(new \core_privacy\local\metadata\collection('local_lyra'));
        $names = array_map(static fn($item) => $item->get_name(), $collection->get_collection());
        $this->assertContains('core_calendar', $names);
        $this->assertContains('core_ai', $names);
    }
}
