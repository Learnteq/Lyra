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

namespace local_lyra\engagement;

/**
 * Tests for Lyra events: calendar integration, visibility, responses with capacity, invitations, ICS.
 *
 * @package    local_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(events::class)]
final class events_test extends \advanced_testcase {
    /**
     * Create an event.
     *
     * @param int $courseid Course.
     * @param int $capacity Capacity.
     * @param int $offset Seconds from now.
     * @return \stdClass
     */
    private function create_event(int $courseid, int $capacity = 0, int $offset = DAYSECS): \stdClass {
        $id = events::save((object) ['courseid' => $courseid, 'name' => 'Kick off', 'description' => '<p>Agenda</p>',
            'descriptionformat' => FORMAT_HTML, 'timestart' => time() + $offset, 'duration' => 90, 'location' => 'Room 2',
            'onlineurl' => 'https://meet.example.org/x', 'capacity' => $capacity, 'rsvp' => 1]);
        return events::get($id);
    }

    /**
     * Events are stored in the core calendar and listed per scope.
     */
    public function test_save_list_delete(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        set_config('eventsenabled', 1, 'local_lyra');
        $course = $this->getDataGenerator()->create_course();
        $site = $this->create_event((int) SITEID);
        $coursevent = $this->create_event((int) $course->id);
        $this->assertSame('site', $DB->get_field('event', 'eventtype', ['id' => $site->calendareventid]));
        $this->assertSame('course', $DB->get_field('event', 'eventtype', ['id' => $coursevent->calendareventid]));
        $this->assertEquals(90 * MINSECS, $coursevent->timeduration);

        $this->assertCount(1, events::list((int) SITEID, false));
        $this->assertCount(1, events::list((int) $course->id, false));
        $this->assertCount(2, events::list((int) $course->id, true));

        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        $this->assertTrue(events::can_view($site));
        $this->assertFalse(events::can_view($coursevent));
        $this->assertFalse(events::can_manage((int) SITEID));
        $this->getDataGenerator()->enrol_user($user->id, $course->id, 'student');
        $this->assertTrue(events::can_view($coursevent));
        $this->assertCount(2, events::list(null, true));

        $this->setAdminUser();
        events::delete((int) $coursevent->id);
        $this->assertFalse($DB->record_exists('event', ['id' => $coursevent->calendareventid]));
        $this->assertNull(events::get((int) $coursevent->id));

        set_config('eventsenabled', 0, 'local_lyra');
        $this->assertSame([], events::list((int) SITEID));
    }

    /**
     * Responses respect the capacity; invitations create a notification.
     */
    public function test_respond_and_invite(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        set_config('eventsenabled', 1, 'local_lyra');
        $event = $this->create_event((int) SITEID, 1);
        [$a, $b] = [$this->getDataGenerator()->create_user(), $this->getDataGenerator()->create_user()];

        $sink = $this->redirectMessages();
        $this->assertSame(2, events::invite($event, [$a->id, $b->id, $a->id]));
        $this->assertSame(0, events::invite($event, [$a->id]));
        $this->assertCount(2, $sink->get_messages());
        $this->assertSame(2, events::counts((int) $event->id)['invited']);

        $this->assertTrue(events::respond($event, (int) $a->id, 'yes'));
        $this->assertFalse(events::respond($event, (int) $b->id, 'yes'), 'Full');
        $this->assertTrue(events::respond($event, (int) $b->id, 'maybe'));
        $this->assertTrue(events::respond($event, (int) $a->id, 'yes'), 'Same answer again');
        $this->assertTrue(events::respond($event, (int) $a->id, 'no'));
        $this->assertTrue(events::respond($event, (int) $b->id, 'yes'), 'Place free again');
        $counts = events::counts((int) $event->id);
        $this->assertSame([1, 0, 1], [$counts['yes'], $counts['maybe'], $counts['no']]);

        $this->expectException(\coding_exception::class);
        events::respond($event, (int) $a->id, 'perhaps');
    }

    /**
     * Calendar file and template export.
     */
    public function test_ics_and_export(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        set_config('eventsenabled', 1, 'local_lyra');
        $event = $this->create_event((int) SITEID, 10);
        $ics = events::ics($event);
        $this->assertStringContainsString("BEGIN:VEVENT\r\n", $ics);
        $this->assertStringContainsString('SUMMARY:Kick off', $ics);
        $this->assertStringContainsString('LOCATION:Room 2', $ics);
        $this->assertStringContainsString('DTSTART:' . gmdate('Ymd\THis\Z', (int) $event->timestart), $ics);

        $data = events::export($event);
        $this->assertSame(10, $data['spots']);
        $this->assertTrue($data['hascapacity']);
        $this->assertFalse($data['past']);
        $this->assertSame('', $data['course']);
        $this->assertCount(3, $data['responses']);

        $context = events::list_context('site', 0, 3);
        $this->assertTrue($context['hasevents']);
        $this->assertStringContainsString('/local/lyra/events.php', $context['viewallurl']);
    }
}
