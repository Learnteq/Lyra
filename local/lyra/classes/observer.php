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

namespace local_lyra;

/**
 * Event observers of the Lyra builder.
 *
 * @package    local_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class observer {
    /**
     * Purge rendered sections when course or category data change.
     *
     * @param \core\event\base $event Event.
     */
    public static function purge_sections(\core\event\base $event): void {
        \cache::make('local_lyra', 'sections')->purge();
    }

    /**
     * Remove the course welcome and the events of a deleted course (the calendar entries are
     * removed by Moodle itself).
     *
     * @param \core\event\course_deleted $event Event.
     */
    public static function course_deleted(\core\event\course_deleted $event): void {
        global $DB;
        $courseid = (int) $event->objectid;
        $DB->delete_records('local_lyra_welcome', ['courseid' => $courseid]);
        $DB->delete_records_select(
            'local_lyra_eventresponse',
            'eventid IN (SELECT id FROM {local_lyra_event} WHERE courseid = ?)',
            [$courseid]
        );
        $DB->delete_records('local_lyra_event', ['courseid' => $courseid]);
    }

    /**
     * Remove personal engagement data of a deleted user.
     *
     * @param \core\event\user_deleted $event Event.
     */
    public static function user_deleted(\core\event\user_deleted $event): void {
        global $DB;
        $DB->delete_records('local_lyra_activity', ['userid' => $event->objectid]);
        $DB->delete_records('local_lyra_eventresponse', ['userid' => $event->objectid]);
        $DB->delete_records('local_lyra_formsub', ['userid' => $event->objectid]);
    }
}
