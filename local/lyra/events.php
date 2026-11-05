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
 * Event list of the site or a course.
 *
 * @package    local_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');

use local_lyra\engagement\config;
use local_lyra\engagement\events;

$courseid = optional_param('courseid', (int) SITEID, PARAM_INT);
$course = get_course($courseid);
require_login($courseid === (int) SITEID ? null : $course, true);
if (!config::enabled('events')) {
    throw new moodle_exception('featuredisabled', 'local_lyra');
}
$context = events::context_for($courseid);
$url = new moodle_url('/local/lyra/events.php', $courseid === (int) SITEID ? [] : ['courseid' => $courseid]);
$PAGE->set_url($url);
$PAGE->set_context($context);
$PAGE->set_pagelayout($courseid === (int) SITEID ? 'standard' : 'incourse');
$PAGE->set_pagetype('local-lyra-events');
$title = get_string('events', 'local_lyra');
$PAGE->set_title($courseid === (int) SITEID ? $title : $title . moodle_page::TITLE_SEPARATOR . format_string($course->fullname));
$PAGE->set_heading($courseid === (int) SITEID ? $title : format_string($course->fullname));
if ($courseid === (int) SITEID) {
    $PAGE->navbar->add($title, $url);
}

$upcoming = array_map([events::class, 'export'], events::list($courseid, false, true, 50));
$past = array_map([events::class, 'export'], array_filter(
    events::list($courseid, false, false, 50),
    static fn($event) => $event->timestart + $event->timeduration < time()
));

echo $OUTPUT->header();
if ($courseid !== (int) SITEID) {
    echo $OUTPUT->heading($title);
}
if (events::can_manage($courseid)) {
    echo html_writer::div($OUTPUT->single_button(
        new moodle_url('/local/lyra/event_edit.php', ['courseid' => $courseid]),
        get_string('event_new', 'local_lyra'),
        'get',
        ['type' => single_button::BUTTON_PRIMARY]
    ), 'mb-3');
}
echo $OUTPUT->heading(get_string('events_upcoming', 'local_lyra'), 3);
echo $OUTPUT->render_from_template('local_lyra/events_list', ['variant' => 'list', 'events' => $upcoming,
    'hasevents' => !empty($upcoming), 'emptytext' => get_string('events_none', 'local_lyra')]);
if ($past) {
    echo $OUTPUT->heading(get_string('events_past', 'local_lyra'), 3, 'mt-5');
    echo $OUTPUT->render_from_template('local_lyra/events_list', ['variant' => 'compact', 'events' => array_values($past),
        'hasevents' => true]);
}
echo $OUTPUT->footer();
