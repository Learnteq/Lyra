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
 * Expert editor: edit the draft document of a page as JSON, validate, preview and publish.
 *
 * The visual customizer (drag and drop, live preview) replaces this page in Phase 3; the
 * expert editor stays available for bulk changes and support.
 *
 * @package    local_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_lyra\local\document;
use local_lyra\local\page_manager;
use local_lyra\local\registry;

$id = required_param('id', PARAM_INT);
admin_externalpage_setup('local_lyra_pages', '', null, new moodle_url('/local/lyra/edit.php', ['id' => $id]));
$context = context_system::instance();
require_capability('local/lyra:design', $context);
$page = page_manager::get($id);
$PAGE->set_title(format_string($page->title));

$form = new \local_lyra\form\document_form(
    new moodle_url('/local/lyra/edit.php', ['id' => $id]),
    ['canpublish' => has_capability('local/lyra:publish', $context)]
);
$draft = page_manager::get_draft($id);
$form->set_data(['document' => $draft->document]);

if ($form->is_cancelled()) {
    redirect(new moodle_url('/local/lyra/manage.php'));
} else if ($data = $form->get_data()) {
    $dropped = page_manager::save_draft($id, $data->document, (string) ($data->note ?? ''));
    $message = get_string('draftsaved', 'local_lyra');
    if ($dropped) {
        $message .= ' ' . get_string('droppedtypes', 'local_lyra', s(implode(', ', array_unique($dropped))));
    }
    if (!empty($data->publish) && has_capability('local/lyra:publish', $context)) {
        page_manager::publish($id, (string) ($data->note ?? ''));
        $message = get_string('published', 'local_lyra');
    }
    redirect(new moodle_url('/local/lyra/edit.php', ['id' => $id]), $message, null, \core\output\notification::NOTIFY_SUCCESS);
}

// Reference of the available section types and their settings.
$types = [];
foreach (registry::get_types() as $type => $class) {
    $types[] = [
        'type' => $type,
        'name' => $class::get_name(),
        'variants' => implode(', ', $class::get_variants()),
        'properties' => implode(', ', array_keys($class::get_schema()['properties'] ?? [])),
    ];
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('editpageheading', 'local_lyra', format_string($page->title)));
echo html_writer::div(
    html_writer::link(
        new moodle_url('/local/lyra/page.php', ['slug' => $page->slug, 'preview' => 1]),
        get_string('previewdraft', 'local_lyra'),
        ['class' => 'btn btn-secondary', 'target' => '_blank']
    ) . ' ' .
    html_writer::link(
        new moodle_url('/local/lyra/manage.php', ['action' => 'meta', 'id' => $id]),
        get_string('editpagemeta', 'local_lyra'),
        ['class' => 'btn btn-link']
    ),
    'mb-3'
);
echo $OUTPUT->notification(get_string('experteditor_info', 'local_lyra'), \core\output\notification::NOTIFY_INFO);
$form->display();
echo $OUTPUT->render_from_template('local_lyra/section_reference', ['types' => $types]);
echo $OUTPUT->footer();
