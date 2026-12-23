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

use stdClass;

/**
 * Lyra events: Moodle calendar events (site or course) with location, online link,
 * capacity, invitations and responses (yes, maybe, no).
 *
 * The date, title and description live in the core calendar, so events also appear in the
 * Moodle calendar, the timeline and calendar exports.
 *
 * @package    local_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class events {
    /** @var string[] Response states a user can choose. */
    public const RESPONSES = ['yes', 'maybe', 'no'];

    /**
     * Context of an event scope.
     *
     * @param int $courseid Course id (SITEID for site events).
     * @return \context
     */
    public static function context_for(int $courseid): \context {
        return $courseid === (int) SITEID ? \context_system::instance() : \context_course::instance($courseid);
    }

    /**
     * Whether the current user may create and manage events in a scope.
     *
     * @param int $courseid Course id.
     * @return bool
     */
    public static function can_manage(int $courseid): bool {
        return config::enabled('events') && has_capability('moodle/calendar:manageentries', self::context_for($courseid));
    }

    /**
     * Whether the current user may see an event.
     *
     * @param stdClass $event Record from get().
     * @return bool
     */
    public static function can_view(stdClass $event): bool {
        if (!config::enabled('events') || !$event->visible) {
            return false;
        }
        if ((int) $event->courseid === (int) SITEID) {
            return true;
        }
        $context = \context_course::instance($event->courseid, IGNORE_MISSING);
        return $context && (is_enrolled($context, null, '', true) || has_capability('moodle/course:view', $context));
    }

    /**
     * Create or update an event.
     *
     * @param stdClass $data name, description, descriptionformat, timestart, duration (minutes), location,
     *                       onlineurl, capacity, rsvp, courseid.
     * @param int $id Lyra event id to update (0 = create).
     * @return int Lyra event id.
     */
    public static function save(stdClass $data, int $id = 0): int {
        global $CFG, $DB, $USER;
        require_once($CFG->dirroot . '/calendar/lib.php');
        $courseid = (int) $data->courseid;
        $properties = (object) [
            'name' => clean_param($data->name, PARAM_TEXT),
            'description' => $data->description ?? '',
            'format' => $data->descriptionformat ?? FORMAT_HTML,
            'courseid' => $courseid,
            'groupid' => 0,
            'userid' => $USER->id,
            'modulename' => '',
            'instance' => 0,
            'eventtype' => $courseid === (int) SITEID ? 'site' : 'course',
            'timestart' => (int) $data->timestart,
            'timeduration' => max(0, (int) $data->duration) * MINSECS,
            'visible' => 1,
        ];
        $now = time();
        $local = (object) [
            'courseid' => $courseid,
            'location' => clean_param($data->location ?? '', PARAM_TEXT),
            'onlineurl' => \local_lyra\local\schema::clean_url((string) ($data->onlineurl ?? '')) ?? '',
            'capacity' => max(0, (int) ($data->capacity ?? 0)),
            'rsvp' => empty($data->rsvp) ? 0 : 1,
            'timemodified' => $now,
            'usermodified' => $USER->id,
        ];
        if ($id) {
            $existing = $DB->get_record('local_lyra_event', ['id' => $id], '*', MUST_EXIST);
            $calendarevent = \calendar_event::load($existing->calendareventid);
            $calendarevent->update($properties, false);
            $local->id = $id;
            $DB->update_record('local_lyra_event', $local);
            return $id;
        }
        $calendarevent = \calendar_event::create($properties, false);
        $local->calendareventid = $calendarevent->id;
        $local->timecreated = $now;
        return (int) $DB->insert_record('local_lyra_event', $local);
    }

    /**
     * Event with calendar data.
     *
     * @param int $id Lyra event id.
     * @return stdClass|null
     */
    public static function get(int $id): ?stdClass {
        global $DB;
        return $DB->get_record_sql("SELECT le.*, e.name, e.description, e.format, e.timestart, e.timeduration, e.visible
              FROM {local_lyra_event} le JOIN {event} e ON e.id = le.calendareventid
             WHERE le.id = ?", [$id]) ?: null;
    }

    /**
     * Delete an event with calendar entry and responses.
     *
     * @param int $id Lyra event id.
     */
    public static function delete(int $id): void {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/calendar/lib.php');
        $event = $DB->get_record('local_lyra_event', ['id' => $id], '*', MUST_EXIST);
        if ($DB->record_exists('event', ['id' => $event->calendareventid])) {
            \calendar_event::load($event->calendareventid)->delete();
        }
        $DB->delete_records('local_lyra_eventresponse', ['eventid' => $id]);
        $DB->delete_records('local_lyra_event', ['id' => $id]);
    }

    /**
     * Event observer: the calendar entry of a Lyra event was deleted in Moodle.
     *
     * @param \core\event\calendar_event_deleted $event Event.
     */
    public static function calendar_deleted(\core\event\calendar_event_deleted $event): void {
        global $DB;
        foreach ($DB->get_records('local_lyra_event', ['calendareventid' => $event->objectid], '', 'id') as $record) {
            $DB->delete_records('local_lyra_eventresponse', ['eventid' => $record->id]);
            $DB->delete_records('local_lyra_event', ['id' => $record->id]);
        }
    }

    /**
     * Event observer: a course reset deletes calendar entries without an event for each of them.
     *
     * @param \core\event\course_reset_ended $event Event.
     */
    public static function course_reset(\core\event\course_reset_ended $event): void {
        global $DB;
        $records = $DB->get_records_sql(
            'SELECT e.id
               FROM {local_lyra_event} e
          LEFT JOIN {event} c ON c.id = e.calendareventid
              WHERE e.courseid = ? AND c.id IS NULL',
            [$event->courseid]
        );
        foreach ($records as $record) {
            $DB->delete_records('local_lyra_eventresponse', ['eventid' => $record->id]);
            $DB->delete_records('local_lyra_event', ['id' => $record->id]);
        }
    }

    /**
     * Events for listings: of one course and/or site events, visible to the current user.
     *
     * @param int|null $courseid Course id (null = all courses the user is enrolled in).
     * @param bool $includesite Include site events.
     * @param bool $upcoming Only events that have not ended.
     * @param int $limit Limit.
     * @return stdClass[]
     */
    public static function list(?int $courseid, bool $includesite = true, bool $upcoming = true, int $limit = 20): array {
        global $DB, $USER;
        if (!config::enabled('events')) {
            return [];
        }
        $courseids = $courseid !== null ? [$courseid] : (isloggedin() && !isguestuser()
            ? array_keys(enrol_get_my_courses('id')) : []);
        if ($includesite) {
            $courseids[] = (int) SITEID;
        }
        $courseids = array_values(array_unique(array_map('intval', $courseids)));
        if (!$courseids) {
            return [];
        }
        [$insql, $params] = $DB->get_in_or_equal($courseids, SQL_PARAMS_NAMED);
        $where = "le.courseid $insql AND e.visible = 1";
        if ($upcoming) {
            $where .= ' AND e.timestart + e.timeduration >= :now';
            $params['now'] = time();
        }
        $order = $upcoming ? 'e.timestart ASC' : 'e.timestart DESC';
        $records = $DB->get_records_sql("SELECT le.*, e.name, e.description, e.format, e.timestart, e.timeduration, e.visible
              FROM {local_lyra_event} le JOIN {event} e ON e.id = le.calendareventid
             WHERE $where ORDER BY $order", $params, 0, $limit * 2);
        return array_slice(array_values(array_filter($records, [self::class, 'can_view'])), 0, $limit);
    }

    /**
     * Counts of responses.
     *
     * @param int $eventid Lyra event id.
     * @return array<string, int>
     */
    public static function counts(int $eventid): array {
        global $DB;
        $counts = ['invited' => 0, 'yes' => 0, 'maybe' => 0, 'no' => 0];
        foreach (
            $DB->get_records_sql_menu(
                'SELECT status, COUNT(1) FROM {local_lyra_eventresponse} WHERE eventid = ? GROUP BY status',
                [$eventid]
            ) as $status => $count
        ) {
            $counts[$status] = (int) $count;
        }
        return $counts;
    }

    /**
     * Store the response of a user. "yes" is refused when the event is full.
     *
     * @param stdClass $event Event.
     * @param int $userid User.
     * @param string $status yes, maybe or no.
     * @return bool False when the event is full.
     */
    public static function respond(stdClass $event, int $userid, string $status): bool {
        global $DB;
        if (!in_array($status, self::RESPONSES, true)) {
            throw new \coding_exception('Invalid response');
        }
        $record = $DB->get_record('local_lyra_eventresponse', ['eventid' => $event->id, 'userid' => $userid]);
        if (
            $status === 'yes' && $event->capacity && (!$record || $record->status !== 'yes')
                && self::counts($event->id)['yes'] >= $event->capacity
        ) {
            return false;
        }
        if ($record) {
            $DB->update_record('local_lyra_eventresponse', (object) ['id' => $record->id, 'status' => $status,
                'timemodified' => time()]);
        } else {
            $DB->insert_record('local_lyra_eventresponse', (object) ['eventid' => $event->id, 'userid' => $userid,
                'status' => $status, 'invitedby' => 0, 'timecreated' => time(), 'timemodified' => time()]);
        }
        return true;
    }

    /**
     * Keep the people the current user may see in a course with separate groups.
     *
     * @param int $courseid Course, or the site course.
     * @param int[] $userids Users.
     * @return int[] The users of the own groups, or all without separate groups or with access to all groups.
     */
    public static function in_my_groups(int $courseid, array $userids): array {
        global $CFG, $USER;
        require_once($CFG->libdir . '/grouplib.php');
        $userids = array_values(array_map('intval', $userids));
        if ($courseid === (int) SITEID) {
            return $userids;
        }
        $course = get_course($courseid);
        $context = \context_course::instance($courseid);
        if (groups_get_course_groupmode($course) != SEPARATEGROUPS || has_capability('moodle/site:accessallgroups', $context)) {
            return $userids;
        }
        $mine = [(int) $USER->id => true];
        foreach (groups_get_all_groups($courseid, $USER->id) as $group) {
            foreach (groups_get_members($group->id, 'u.id') as $member) {
                $mine[(int) $member->id] = true;
            }
        }
        return array_values(array_filter($userids, static fn($userid) => isset($mine[$userid])));
    }

    /**
     * Invite users and send them a Moodle notification.
     *
     * @param stdClass $event Event.
     * @param int[] $userids Users.
     * @return int Number of new invitations.
     */
    public static function invite(stdClass $event, array $userids): int {
        global $DB, $USER;
        $count = 0;
        $url = new \core\url('/local/lyra/event.php', ['id' => $event->id]);
        foreach (array_unique(array_map('intval', $userids)) as $userid) {
            if ($userid <= 0 || $DB->record_exists('local_lyra_eventresponse', ['eventid' => $event->id, 'userid' => $userid])) {
                continue;
            }
            $user = \core_user::get_user($userid);
            if (!$user || $user->deleted || $user->suspended) {
                continue;
            }
            $DB->insert_record('local_lyra_eventresponse', (object) ['eventid' => $event->id, 'userid' => $userid,
                'status' => 'invited', 'invitedby' => $USER->id, 'timecreated' => time(), 'timemodified' => time()]);
            $a = (object) [
                'name' => format_string($event->name),
                'date' => userdate($event->timestart, get_string('strftimedaydatetime', 'langconfig'), $user->timezone),
                'url' => $url->out(false),
                'inviter' => fullname($USER),
            ];
            $message = new \core\message\message();
            $message->component = 'local_lyra';
            $message->name = 'eventinvitation';
            $message->userfrom = \core_user::get_noreply_user();
            $message->userto = $user;
            $message->subject = get_string('invitation_subject', 'local_lyra', $a);
            $message->fullmessage = get_string('invitation_body', 'local_lyra', $a);
            $message->fullmessageformat = FORMAT_PLAIN;
            $message->fullmessagehtml = '';
            $message->smallmessage = get_string('invitation_subject', 'local_lyra', $a);
            $message->notification = 1;
            $message->contexturl = $url->out(false);
            $message->contexturlname = format_string($event->name);
            $message->courseid = (int) $event->courseid;
            message_send($message);
            $count++;
        }
        return $count;
    }

    /**
     * iCalendar file of an event.
     *
     * @param stdClass $event Event.
     * @return string
     */
    public static function ics(stdClass $event): string {
        $escape = static fn(string $s): string => str_replace(["\\", ';', ',', "\n"], ["\\\\", '\\;', '\\,', '\\n'], $s);
        $host = parse_url((new \core\url('/'))->out(false), PHP_URL_HOST);
        $url = (new \core\url('/local/lyra/event.php', ['id' => $event->id]))->out(false);
        $lines = [
            'BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//Lyra by Learnteq//Moodle//EN', 'BEGIN:VEVENT',
            'UID:lyra-event-' . $event->id . '@' . $host,
            'DTSTAMP:' . gmdate('Ymd\THis\Z'),
            'DTSTART:' . gmdate('Ymd\THis\Z', $event->timestart),
            'DTEND:' . gmdate('Ymd\THis\Z', $event->timestart + max($event->timeduration, HOURSECS)),
            'SUMMARY:' . $escape(format_string($event->name)),
            'DESCRIPTION:' . $escape(trim(html_to_text(format_text($event->description, $event->format), 0, false)) . "\n" . $url),
            'LOCATION:' . $escape((string) ($event->location ?: $event->onlineurl)),
            'URL:' . $url,
            'END:VEVENT', 'END:VCALENDAR',
        ];
        return implode("\r\n", $lines) . "\r\n";
    }

    /**
     * Template context of an event card.
     *
     * @param stdClass $event Event.
     * @return array
     */
    public static function export(stdClass $event): array {
        global $DB, $USER;
        $context = self::context_for((int) $event->courseid);
        $counts = self::counts((int) $event->id);
        $mine = isloggedin() && !isguestuser()
            ? (string) $DB->get_field('local_lyra_eventresponse', 'status', ['eventid' => $event->id, 'userid' => $USER->id])
            : '';
        $end = $event->timestart + $event->timeduration;
        $responses = [];
        foreach (self::RESPONSES as $status) {
            $responses[] = ['status' => $status, 'label' => get_string('rsvp_' . $status, 'local_lyra'),
                'selected' => $mine === $status];
        }
        return [
            'id' => $event->id,
            'name' => format_string($event->name, true, ['context' => $context]),
            'url' => (new \core\url('/local/lyra/event.php', ['id' => $event->id]))->out(false),
            'day' => userdate($event->timestart, '%d'),
            'month' => userdate($event->timestart, '%b'),
            'date' => userdate($event->timestart, get_string('strftimedaydatetime', 'langconfig')),
            'dateonly' => userdate($event->timestart, get_string('strftimedaydate', 'langconfig')),
            'time' => userdate($event->timestart, get_string('strftimetime', 'langconfig'))
                . ($event->timeduration ? ' - ' . userdate($end, get_string('strftimetime', 'langconfig')) : ''),
            'datetime' => date('c', $event->timestart),
            'past' => $end < time(),
            'course' => (int) $event->courseid === (int) SITEID ? '' : format_string(get_course($event->courseid)->fullname),
            'location' => s($event->location),
            'hasonline' => !empty($event->onlineurl),
            'onlineurl' => $event->onlineurl,
            'rsvp' => (bool) $event->rsvp && isloggedin() && !isguestuser(),
            'responses' => $responses,
            'mine' => $mine,
            'myresponse' => $mine ? get_string('rsvp_' . $mine, 'local_lyra') : '',
            'invited' => $mine === 'invited',
            'yes' => $counts['yes'],
            'hascapacity' => (int) $event->capacity > 0,
            'capacity' => (int) $event->capacity,
            'spots' => max(0, (int) $event->capacity - $counts['yes']),
            'full' => $event->capacity && $counts['yes'] >= $event->capacity,
        ];
    }

    /**
     * Template context of an event list (section, block and events page).
     *
     * @param string $scope site, mine or course.
     * @param int $courseid Course for the course scope (0 = current course).
     * @param int $limit Limit.
     * @param string $variant list, cards or compact.
     * @param bool $showlink Link to the full list.
     * @return array
     */
    public static function list_context(
        string $scope,
        int $courseid,
        int $limit,
        string $variant = 'list',
        bool $showlink = true
    ): array {
        global $PAGE;
        if ($scope === 'course') {
            $courseid = $courseid ?: (int) $PAGE->course->id;
            $records = self::list($courseid, false, true, $limit);
        } else if ($scope === 'mine') {
            $courseid = (int) SITEID;
            $records = self::list(null, true, true, $limit);
        } else {
            $courseid = (int) SITEID;
            $records = self::list(SITEID, false, true, $limit);
        }
        $events = array_map([self::class, 'export'], $records);
        return [
            'variant' => in_array($variant, ['list', 'cards', 'compact'], true) ? $variant : 'list',
            'events' => $events,
            'hasevents' => !empty($events),
            'emptytext' => get_string('events_none', 'local_lyra'),
            'viewallurl' => $showlink && config::enabled('events')
                ? (new \core\url('/local/lyra/events.php', $courseid === (int) SITEID ? [] : ['courseid' => $courseid]))->out(false)
                : '',
        ];
    }
}
