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
 * Edit the welcome message of a course.
 *
 * @package    local_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');

$courseid = required_param('id', PARAM_INT);
$course = get_course($courseid);
require_login($course);
$context = context_course::instance($course->id);
require_capability('local/lyra:managewelcome', $context);

$url = new moodle_url('/local/lyra/welcome.php', ['id' => $course->id]);
$PAGE->set_url($url);
$PAGE->set_pagelayout('incourse');
$PAGE->set_title(get_string('coursewelcome', 'local_lyra'));
$PAGE->set_heading(format_string($course->fullname, true, ['context' => $context]));

$record = $DB->get_record('local_lyra_welcome', ['courseid' => $course->id]);
$form = new \local_lyra\form\welcome_form($url, ['context' => $context]);
if ($record) {
    $form->set_data([
        'enabled' => $record->enabled,
        'title' => $record->title,
        'content_editor' => ['text' => $record->content, 'format' => $record->contentformat],
        'frequency' => $record->frequency,
    ]);
}
if ($form->is_cancelled()) {
    redirect(new moodle_url('/course/view.php', ['id' => $course->id]));
} else if ($data = $form->get_data()) {
    $new = (object) [
        'courseid' => $course->id,
        'enabled' => empty($data->enabled) ? 0 : 1,
        'title' => $data->title,
        'content' => $data->content_editor['text'],
        'contentformat' => $data->content_editor['format'],
        'frequency' => $data->frequency,
        'timemodified' => time(),
        'usermodified' => $USER->id,
    ];
    if ($record) {
        $new->id = $record->id;
        $changed = $record->content !== $new->content || $record->title !== $new->title;
        $new->revision = $record->revision + ($changed && !empty($data->showagain) ? 1 : 0);
        $DB->update_record('local_lyra_welcome', $new);
    } else {
        $new->revision = 1;
        $DB->insert_record('local_lyra_welcome', $new);
    }
    redirect(
        new moodle_url('/course/view.php', ['id' => $course->id]),
        get_string('changessaved'),
        null,
        \core\output\notification::NOTIFY_SUCCESS
    );
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('coursewelcome', 'local_lyra'));
if (!\local_lyra\engagement\config::enabled('coursewelcome')) {
    echo $OUTPUT->notification(get_string('coursewelcome_sitedisabled', 'local_lyra'), \core\output\notification::NOTIFY_WARNING);
}
$form->display();
echo $OUTPUT->footer();
