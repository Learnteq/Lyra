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
 * Preview canvas of the visual editor (loaded in an iframe): the draft rendered in preview mode.
 * The editor replaces single sections live through the fragment API.
 *
 * @package    local_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');

use local_lyra\local\document;
use local_lyra\local\page_manager;
use local_lyra\local\render_context;

$id = required_param('id', PARAM_INT);
$page = page_manager::get($id);
$context = context::instance_by_id($page->contextid);
require_login(null, false);
require_capability('local/lyra:design', $context);

$PAGE->set_url(new moodle_url('/local/lyra/preview.php', ['id' => $id]));
$PAGE->set_context($context);
$PAGE->set_pagelayout('embedded');
$PAGE->set_pagetype('local-lyra-preview');
$PAGE->add_body_class('lyra-builderpage lyra-previewcanvas');
$PAGE->set_title(format_string($page->title));

/** @var \local_lyra\output\renderer $renderer */
$renderer = $PAGE->get_renderer('local_lyra');
$document = document::normalise(page_manager::get_draft($id)->document);
$html = $renderer->render_document($document, new render_context($context, 0, '', false, true, 'page', (int) $page->id), true);

echo $OUTPUT->header();
echo html_writer::div($html, 'lyra-page', ['data-region' => 'lyra-page']);
echo $OUTPUT->footer();
