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
 * Revision history of a page with rollback.
 *
 * @package    local_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_lyra\local\page_manager;

$id = required_param('id', PARAM_INT);
$rollback = optional_param('rollback', 0, PARAM_INT);
$url = new moodle_url('/local/lyra/revisions.php', ['id' => $id]);
admin_externalpage_setup('local_lyra_pages', '', null, $url);
$context = context_system::instance();
require_capability('local/lyra:design', $context);
$page = page_manager::get($id);

if ($rollback) {
    require_sesskey();
    $revision = $DB->get_record('local_lyra_revision', ['id' => $rollback, 'pageid' => $id], '*', MUST_EXIST);
    page_manager::rollback($revision->id);
    redirect(
        new moodle_url('/local/lyra/edit.php', ['id' => $id]),
        get_string('rolledback', 'local_lyra'),
        null,
        \core\output\notification::NOTIFY_SUCCESS
    );
}

$rows = [];
foreach (page_manager::get_revisions($id) as $revision) {
    $user = $revision->usercreated ? core_user::get_user($revision->usercreated) : null;
    $rows[] = [
        'status' => get_string('status_' . $revision->status, 'local_lyra'),
        'isdraft' => $revision->status === page_manager::DRAFT,
        'ispublished' => $revision->status === page_manager::PUBLISHED,
        'note' => s($revision->note),
        'user' => $user ? fullname($user) : '',
        'time' => userdate($revision->timemodified, get_string('strftimedatetimeshort', 'langconfig')),
        'rollbackurl' => $revision->status !== page_manager::DRAFT
            ? (new moodle_url($url, ['rollback' => $revision->id, 'sesskey' => sesskey()]))->out(false) : '',
    ];
}
echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('revisionsof', 'local_lyra', format_string($page->title)));
echo $OUTPUT->render_from_template('local_lyra/revisions', ['revisions' => $rows]);
echo $OUTPUT->footer();
