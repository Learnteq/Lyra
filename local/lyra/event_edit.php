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
 * Create, edit or delete a Lyra event.
 *
 * @package    local_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');

use local_lyra\engagement\events;

$id = optional_param('id', 0, PARAM_INT);
$delete = optional_param('delete', 0, PARAM_BOOL);
$event = $id ? events::get($id) : null;
if ($id && !$event) {
    throw new moodle_exception('eventnotfound', 'local_lyra');
}
$courseid = $event ? (int) $event->courseid : (int) optional_param('courseid', SITEID, PARAM_INT);
$course = get_course($courseid);
require_login($courseid === (int) SITEID ? null : $course, false);
$context = events::context_for($courseid);
if (!events::can_manage($courseid)) {
    throw new required_capability_exception($context, 'moodle/calendar:manageentries', 'nopermissions', '');
}
$listurl = new moodle_url('/local/lyra/events.php', $courseid === (int) SITEID ? [] : ['courseid' => $courseid]);
$PAGE->set_url(new moodle_url('/local/lyra/event_edit.php', $id ? ['id' => $id] : ['courseid' => $courseid]));
$PAGE->set_context($context);
$PAGE->set_pagelayout($courseid === (int) SITEID ? 'admin' : 'incourse');
$title = $event ? get_string('event_edit', 'local_lyra') : get_string('event_new', 'local_lyra');
$PAGE->set_title($title);
$PAGE->set_heading($courseid === (int) SITEID ? get_string('events', 'local_lyra') : format_string($course->fullname));
$PAGE->navbar->add(get_string('events', 'local_lyra'), $listurl);
$PAGE->navbar->add($title);

if ($event && $delete) {
    if (optional_param('confirm', 0, PARAM_BOOL) && confirm_sesskey()) {
        events::delete($event->id);
        redirect($listurl, get_string('event_deleted', 'local_lyra'), null, \core\output\notification::NOTIFY_SUCCESS);
    }
    echo $OUTPUT->header();
    echo $OUTPUT->confirm(
        get_string('event_deleteconfirm', 'local_lyra', format_string($event->name)),
        new moodle_url($PAGE->url, ['delete' => 1, 'confirm' => 1, 'sesskey' => sesskey()]),
        new moodle_url('/local/lyra/event.php', ['id' => $event->id])
    );
    echo $OUTPUT->footer();
    die();
}

$form = new \local_lyra\form\event_form(null, ['context' => $context]);
if ($event) {
    $form->set_data([
        'id' => $event->id, 'courseid' => $courseid, 'name' => $event->name, 'timestart' => $event->timestart,
        'duration' => (int) round($event->timeduration / MINSECS), 'location' => $event->location,
        'onlineurl' => $event->onlineurl, 'rsvp' => $event->rsvp, 'capacity' => $event->capacity,
        'description_editor' => ['text' => $event->description, 'format' => $event->format],
    ]);
} else {
    $form->set_data(['courseid' => $courseid]);
}
if ($form->is_cancelled()) {
    redirect($event ? new moodle_url('/local/lyra/event.php', ['id' => $event->id]) : $listurl);
}
if ($data = $form->get_data()) {
    $data->courseid = $courseid;
    $data->description = $data->description_editor['text'];
    $data->descriptionformat = $data->description_editor['format'];
    $newid = events::save($data, $event ? (int) $event->id : 0);
    redirect(
        new moodle_url('/local/lyra/event.php', ['id' => $newid]),
        get_string('event_saved', 'local_lyra'),
        null,
        \core\output\notification::NOTIFY_SUCCESS
    );
}

echo $OUTPUT->header();
echo $OUTPUT->heading($title);
$form->display();
echo $OUTPUT->footer();
