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
 * Visual editor of a Lyra page: section list with drag and drop, settings panel, live preview.
 *
 * @package    local_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');
require_once($CFG->dirroot . '/cohort/lib.php');

use local_lyra\local\document;
use local_lyra\local\editor_data;
use local_lyra\local\page_manager;

$id = required_param('id', PARAM_INT);
$page = page_manager::get($id);
$context = context::instance_by_id($page->contextid);
require_login(null, false);
require_capability('local/lyra:design', $context);

$url = new moodle_url('/local/lyra/edit.php', ['id' => $id]);
$PAGE->set_url($url);
$PAGE->set_context($context);
$PAGE->set_pagelayout('embedded');
$PAGE->set_pagetype('local-lyra-editor');
$PAGE->add_body_class('lyra-editorpage');
$title = get_string('editpageheading', 'local_lyra', format_string($page->title));
$PAGE->set_title($title);

$document = document::normalise(page_manager::get_draft($id)->document);
$data = [
    'page' => [
        'id' => (int) $page->id,
        'title' => format_string($page->title),
        'contextid' => (int) $context->id,
        'canpublish' => has_capability('local/lyra:publish', $context),
        'published' => !empty($page->publishedrevid),
    ],
    'document' => $document,
    'version' => page_manager::draft_version($id),
    'types' => editor_data::types($context),
    'patterns' => editor_data::patterns(),
    'style' => editor_data::style_options(),
    'visibility' => editor_data::visibility_options(),
    'demoimages' => editor_data::demo_images(),
    'icons' => editor_data::icons($OUTPUT),
    'categories' => editor_data::categories(),
    'ai' => \local_lyra\local\ai::available() ? ['presets' => array_map(static fn($p) => ['value' => $p,
        'label' => get_string('ai_preset_' . $p, 'local_lyra')], \local_lyra\local\ai::PRESETS)] : null,
];

$templatecontext = [
    'title' => format_string($page->title),
    'backurl' => (new moodle_url('/local/lyra/manage.php'))->out(false),
    'previewurl' => (new moodle_url('/local/lyra/preview.php', ['id' => $id]))->out(false),
    'pageurl' => (new moodle_url('/local/lyra/page.php', ['slug' => $page->slug, 'preview' => 1]))->out(false),
    'experturl' => (new moodle_url('/local/lyra/expert.php', ['id' => $id]))->out(false),
    'metaurl' => (new moodle_url('/local/lyra/manage.php', ['action' => 'meta', 'id' => $id]))->out(false),
    'revisionsurl' => (new moodle_url('/local/lyra/revisions.php', ['id' => $id]))->out(false),
    'canpublish' => has_capability('local/lyra:publish', $context),
    'data' => json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP),
];

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('local_lyra/editor', $templatecontext);
echo $OUTPUT->footer();
