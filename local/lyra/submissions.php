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
 * Submissions of the form sections of a page: list, CSV or other download, delete.
 *
 * @package    local_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_lyra\engagement\forms;
use local_lyra\local\page_manager;

$pageid = required_param('id', PARAM_INT);
$uid = optional_param('uid', '', PARAM_ALPHANUMEXT);
$download = optional_param('download', '', PARAM_ALPHA);
$delete = optional_param('delete', 0, PARAM_INT);
$deleteall = optional_param('deleteall', 0, PARAM_BOOL);

$page = page_manager::get($pageid);
$url = new moodle_url('/local/lyra/submissions.php', ['id' => $pageid] + ($uid ? ['uid' => $uid] : []));
admin_externalpage_setup('local_lyra_pages', '', null, $url);
$context = context::instance_by_id($page->contextid);
require_capability('local/lyra:viewsubmissions', $context);
$PAGE->set_title(get_string('submissions', 'local_lyra'));

$sections = forms::sections($pageid);
if (!$uid && $sections) {
    $uid = (string) array_key_first($sections);
    $url->param('uid', $uid);
}

if ($delete && confirm_sesskey()) {
    $DB->delete_records('local_lyra_formsub', ['id' => $delete, 'pageid' => $pageid]);
    redirect($url, get_string('deleted'), null, \core\output\notification::NOTIFY_SUCCESS);
}
if ($deleteall && $uid) {
    if (optional_param('confirm', 0, PARAM_BOOL) && confirm_sesskey()) {
        $DB->delete_records('local_lyra_formsub', ['pageid' => $pageid, 'sectionuid' => $uid]);
        redirect($url, get_string('deleted'), null, \core\output\notification::NOTIFY_SUCCESS);
    }
    echo $OUTPUT->header();
    echo $OUTPUT->confirm(
        get_string('submissions_deleteall', 'local_lyra'),
        new moodle_url($url, ['deleteall' => 1, 'confirm' => 1, 'sesskey' => sesskey()]),
        $url
    );
    echo $OUTPUT->footer();
    die();
}

$records = $uid ? $DB->get_records('local_lyra_formsub', ['pageid' => $pageid, 'sectionuid' => $uid], 'timecreated DESC')
    : [];
// Columns: all labels that occur, in the order of first appearance.
$columns = [];
foreach ($records as $record) {
    foreach (json_decode($record->data, true) ?: [] as $answer) {
        $columns[$answer['label']] = true;
    }
}
$columns = array_keys($columns);
$rows = [];
foreach ($records as $record) {
    $answers = array_column(json_decode($record->data, true) ?: [], 'value', 'label');
    $row = ['date' => userdate($record->timecreated, get_string('strftimedatetimeshort', 'langconfig'))];
    $user = $record->userid ? core_user::get_user($record->userid) : null;
    $row['user'] = $user ? fullname($user) : get_string('submissions_visitor', 'local_lyra');
    foreach ($columns as $column) {
        $row[$column] = $answers[$column] ?? '';
    }
    $row['id'] = $record->id;
    $rows[] = $row;
}

if ($download) {
    $headers = array_merge([get_string('date'), get_string('user')], $columns);
    $data = array_map(static fn($row) => array_values(array_diff_key($row, ['id' => 1])), $rows);
    \core\dataformat::download_data('lyra-form-' . $page->slug . '-' . date('Y-m-d'), $download, $headers, $data);
    die();
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('submissionsof', 'local_lyra', format_string($page->title)));
if (!$sections) {
    echo $OUTPUT->notification(get_string('submissions_noforms', 'local_lyra'), \core\output\notification::NOTIFY_INFO);
    echo $OUTPUT->footer();
    die();
}
if (count($sections) > 1) {
    $select = new single_select(
        new moodle_url('/local/lyra/submissions.php', ['id' => $pageid]),
        'uid',
        array_map('format_string', $sections),
        $uid,
        null
    );
    $select->set_label(get_string('submissions_form', 'local_lyra'));
    echo $OUTPUT->render($select);
}
echo html_writer::tag('p', count($rows) === 1 ? get_string('submissions_count_one', 'local_lyra')
    : get_string('submissions_count', 'local_lyra', count($rows)));
if ($rows) {
    echo $OUTPUT->download_dataformat_selector(
        get_string('download'),
        $url->out_omit_querystring(),
        'download',
        ['id' => $pageid, 'uid' => $uid]
    );
    $table = new html_table();
    $table->head = array_merge([get_string('date'), get_string('user')], array_map('s', $columns), ['']);
    $table->attributes['class'] = 'generaltable lyra-submissions';
    foreach ($rows as $row) {
        $cells = [s($row['date']), s($row['user'])];
        foreach ($columns as $column) {
            $cells[] = nl2br(s($row[$column]));
        }
        $cells[] = $OUTPUT->action_icon(
            new moodle_url($url, ['delete' => $row['id'], 'sesskey' => sesskey()]),
            new pix_icon('t/delete', get_string('delete')),
            new confirm_action(get_string('submissions_deleteone', 'local_lyra'))
        );
        $table->data[] = $cells;
    }
    echo html_writer::div(html_writer::table($table), 'table-responsive');
    echo $OUTPUT->single_button(new moodle_url($url, ['deleteall' => 1]), get_string('submissions_deleteallbutton', 'local_lyra'));
}
echo $OUTPUT->footer();
