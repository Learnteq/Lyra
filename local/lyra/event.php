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
 * Event detail: date, place, online link, responses, calendar file, attendees and invitations.
 *
 * @package    local_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');
require_once($CFG->dirroot . '/cohort/lib.php');

use local_lyra\engagement\events;

$id = required_param('id', PARAM_INT);
$action = optional_param('action', '', PARAM_ALPHA);
$event = events::get($id);
if (!$event) {
    throw new moodle_exception('eventnotfound', 'local_lyra');
}
$courseid = (int) $event->courseid;
$course = get_course($courseid);
require_login($courseid === (int) SITEID ? null : $course, true);
if (!events::can_view($event)) {
    throw new moodle_exception('eventnotfound', 'local_lyra');
}
$context = events::context_for($courseid);
$url = new moodle_url('/local/lyra/event.php', ['id' => $id]);
$PAGE->set_url($url);
$PAGE->set_context($context);
$PAGE->set_pagelayout($courseid === (int) SITEID ? 'standard' : 'incourse');
$PAGE->set_pagetype('local-lyra-event');
$name = format_string($event->name, true, ['context' => $context]);
$PAGE->set_title($name);
$PAGE->set_heading($courseid === (int) SITEID ? get_string('events', 'local_lyra') : format_string($course->fullname));
$PAGE->navbar->add(
    get_string('events', 'local_lyra'),
    new moodle_url('/local/lyra/events.php', $courseid === (int) SITEID ? [] : ['courseid' => $courseid])
);
$PAGE->navbar->add($name, $url);
$canmanage = events::can_manage($courseid);

if ($action === 'ics') {
    \core\session\manager::write_close();
    require_once($CFG->libdir . '/filelib.php');
    send_file(events::ics($event), clean_filename($name ?: 'event') . '.ics', 0, 0, true, true, 'text/calendar');
}

if ($action === 'respond' && isloggedin() && !isguestuser() && $event->rsvp) {
    require_sesskey();
    $status = required_param('status', PARAM_ALPHA);
    if (!in_array($status, events::RESPONSES, true)) {
        throw new moodle_exception('invalidparameter', 'debug');
    }
    $ok = events::respond($event, (int) $USER->id, $status);
    redirect(
        $url,
        get_string($ok ? 'rsvp_saved' : 'event_fullmessage', 'local_lyra'),
        null,
        $ok ? \core\output\notification::NOTIFY_SUCCESS : \core\output\notification::NOTIFY_WARNING
    );
}

$inviteform = null;
if ($canmanage) {
    $inviteform = new \local_lyra\form\invite_form($url, ['event' => $event, 'context' => $context]);
    if ($data = $inviteform->get_data()) {
        $userids = array_map('intval', (array) ($data->userids ?? []));
        if (!empty($data->allparticipants) && $courseid !== (int) SITEID) {
            $userids = array_merge($userids, array_keys(get_enrolled_users(
                context_course::instance($courseid),
                '',
                0,
                'u.id',
                null,
                0,
                0,
                true
            )));
        }
        if (!empty($data->cohortid)) {
            $userids = array_merge($userids, $DB->get_fieldset_select(
                'cohort_members',
                'userid',
                'cohortid = ?',
                [$data->cohortid]
            ));
        }
        if ($courseid !== (int) SITEID) {
            // Course events can only be seen by participants: other people are skipped.
            $coursecontext = context_course::instance($courseid);
            $userids = array_filter($userids, static fn($userid) => is_enrolled($coursecontext, $userid, '', true));
            $userids = events::in_my_groups($courseid, $userids);
        }
        $count = events::invite($event, $userids);
        redirect($url, get_string('invite_sent', 'local_lyra', $count), null, \core\output\notification::NOTIFY_SUCCESS);
    }
}

$card = events::export($event);
$card['description'] = format_text($event->description, $event->format, ['context' => $context]);
$card['icsurl'] = (new moodle_url($url, ['action' => 'ics']))->out(false);
$card['actionurl'] = $url->out(false);
$card['sesskey'] = sesskey();
$card['calendarurl'] = (new moodle_url('/calendar/view.php', ['view' => 'day', 'time' => $event->timestart]
    + ($courseid === (int) SITEID ? [] : ['course' => $courseid])))->out(false);
$card['canmanage'] = $canmanage;
if ($canmanage) {
    $card['editurl'] = (new moodle_url('/local/lyra/event_edit.php', ['id' => $id]))->out(false);
    $card['deleteurl'] = (new moodle_url('/local/lyra/event_edit.php', ['id' => $id, 'delete' => 1]))->out(false);
    $groups = [];
    foreach (['yes', 'maybe', 'invited', 'no'] as $status) {
        $people = [];
        $records = $DB->get_records(
            'local_lyra_eventresponse',
            ['eventid' => $id, 'status' => $status],
            'timemodified ASC',
            'userid',
            0,
            500
        );
        $shown = events::in_my_groups($courseid, array_column($records, 'userid'));
        foreach ($records as $record) {
            if (!in_array((int) $record->userid, $shown, true)) {
                continue;
            }
            $user = core_user::get_user($record->userid);
            if ($user && !$user->deleted) {
                $people[] = ['name' => fullname($user), 'picture' => $OUTPUT->user_picture($user, ['size' => 32,
                    'link' => false, 'alttext' => false])];
            }
        }
        $groups[] = ['status' => $status, 'label' => get_string('rsvp_' . $status . '_list', 'local_lyra'),
            'count' => count($people), 'people' => $people, 'haspeople' => !empty($people)];
    }
    $card['groups'] = $groups;
}

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('local_lyra/event', $card);
if ($inviteform) {
    echo $OUTPUT->heading(get_string('invite_heading', 'local_lyra'), 3, 'mt-5');
    $inviteform->display();
}
echo $OUTPUT->footer();
