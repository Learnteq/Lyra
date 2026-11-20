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
 * Course information page for visitors and people who are not enrolled yet: description,
 * teachers, key facts, outline, upcoming events and the enrolment options.
 *
 * @package    local_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// Course information is public when the site allows it; require_login() is called below when needed.
// phpcs:ignore moodle.Files.RequireLogin.Missing
require(__DIR__ . '/../../config.php');

use local_lyra\engagement\catalogue;

$id = required_param('id', PARAM_INT);
$course = get_course($id);
if (!empty($CFG->forcelogin)) {
    require_login(null, true);
}
if (!catalogue::enabled() || (int) $course->id === (int) SITEID || !core_course_category::can_view_course_info($course)) {
    throw new moodle_exception('coursehidden');
}
$context = context_course::instance($course->id);
$element = new core_course_list_element($course);
$access = catalogue::access((int) $course->id);

$PAGE->set_url(new moodle_url('/local/lyra/course.php', ['id' => $course->id]));
$PAGE->set_context($context);
$PAGE->set_course($course);
$PAGE->set_pagelayout('standard');
$PAGE->set_pagetype('local-lyra-course');
$PAGE->set_title($element->get_formatted_name());
$PAGE->set_heading($element->get_formatted_name());
$PAGE->add_body_class('lyra-coursepage');
$PAGE->set_secondary_navigation(false);
$PAGE->set_show_course_index(false);
$PAGE->navbar->ignore_active();
if (catalogue::enabled()) {
    $PAGE->navbar->add(get_string('catalogue', 'local_lyra'), new moodle_url('/local/lyra/catalogue.php'));
}
$PAGE->navbar->add($element->get_formatted_name());
\local_lyra\api::set_meta_description(html_to_text(format_text(
    $course->summary,
    $course->summaryformat,
    ['context' => $context]
), 0, false));

$card = catalogue::card($element, $PAGE->get_renderer('core'));
$teachers = [];
foreach ($element->get_course_contacts() as $contact) {
    $user = core_user::get_user($contact['user']->id);
    $teachers[] = [
        'name' => $contact['username'],
        'role' => $contact['rolename'],
        'picture' => $user ? $OUTPUT->user_picture($user, ['size' => 64, 'link' => false, 'alttext' => false]) : '',
    ];
}

// Outline: section names and the number of visible activities (no content).
$outline = [];
$modinfo = get_fast_modinfo($course, -1);
foreach ($modinfo->get_section_info_all() as $section) {
    if (!$section->visible || $section->is_delegated()) {
        continue;
    }
    $count = 0;
    foreach ($modinfo->sections[$section->section] ?? [] as $cmid) {
        $cm = $modinfo->get_cm($cmid);
        if ($cm->visible && !$cm->deletioninprogress && $cm->modname !== 'subsection') {
            $count++;
        }
    }
    if ($count === 0) {
        continue;
    }
    $outline[] = ['name' => get_section_name($course, $section), 'count' => $count];
}

$facts = [];
if ($course->startdate) {
    $facts[] = ['name' => get_string('startdate'),
        'value' => userdate($course->startdate, get_string('strftimedate', 'langconfig'))];
}
if ($course->enddate) {
    $facts[] = ['name' => get_string('enddate'), 'value' => userdate($course->enddate, get_string('strftimedate', 'langconfig'))];
}
foreach ($card['fields'] as $field) {
    $facts[] = $field;
}
if ($course->enablecompletion) {
    $facts[] = ['name' => get_string('completion', 'completion'), 'value' => get_string('coursepage_completion', 'local_lyra')];
}
if (!empty($course->lang)) {
    $languages = get_string_manager()->get_list_of_translations();
    $facts[] = ['name' => get_string('language'), 'value' => $languages[$course->lang] ?? $course->lang];
}

$actions = [];
if ($access['enrolled'] || has_capability('moodle/course:view', $context)) {
    $actions[] = ['label' => get_string('coursepage_open', 'local_lyra'), 'url' => course_get_url($course)->out(false),
        'primary' => true];
} else if ($access['self'] || $access['paid']) {
    $actions[] = ['label' => $access['paid'] ? get_string('coursepage_buy', 'local_lyra', $access['price'])
        : get_string('coursepage_enrol', 'local_lyra'),
        'url' => (new moodle_url('/enrol/index.php', ['id' => $course->id]))->out(false),
        'primary' => true];
}
if (!$access['enrolled'] && $access['guest']) {
    $actions[] = ['label' => get_string('coursepage_guest', 'local_lyra'), 'url' => course_get_url($course)->out(false),
        'primary' => empty($actions)];
}
if (!isloggedin() || isguestuser()) {
    $actions[] = ['label' => get_string('coursepage_login', 'local_lyra'), 'url' => get_login_url(), 'primary' => empty($actions)];
}

$events = \local_lyra\engagement\config::enabled('events')
    ? array_map(
        [\local_lyra\engagement\events::class, 'export'],
        \local_lyra\engagement\events::list((int) $course->id, false, true, 3)
    )
    : [];

echo $OUTPUT->header();
// The page values win over the card values: the card has 'teachers' as a comma separated string.
echo $OUTPUT->render_from_template('local_lyra/coursepage', array_merge($card, [
    'description' => $element->has_summary()
        ? format_text($course->summary, $course->summaryformat, ['context' => $context, 'overflowdiv' => true]) : '',
    'teachers' => $teachers,
    'hasteachers' => !empty($teachers),
    'outline' => $outline,
    'hasoutline' => !empty($outline),
    'facts' => $facts,
    'hasfacts' => !empty($facts),
    'actions' => $actions,
    'hasactions' => !empty($actions),
    'noenrol' => empty($actions),
    'events' => $events,
    'hasevents' => !empty($events),
]));
echo $OUTPUT->footer();
