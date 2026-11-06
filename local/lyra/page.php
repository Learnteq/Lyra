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
 * Public landing page built with Lyra: /local/lyra/page.php?slug=...
 *
 * @package    local_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// Public landing pages may be visible without login; require_login() is called below when the
// site or the page requires it.
// phpcs:ignore moodle.Files.RequireLogin.Missing
require(__DIR__ . '/../../config.php');

use local_lyra\local\document;
use local_lyra\local\page_manager;
use local_lyra\local\render_context;

$slug = required_param('slug', PARAM_ALPHANUMEXT);
$preview = optional_param('preview', 0, PARAM_BOOL);

// Friendly "not found" page with status 404 (no error trace, a way back, not indexed).
$notfound = static function (): void {
    global $OUTPUT, $PAGE, $SITE;
    http_response_code(404);
    $PAGE->set_url(new moodle_url('/local/lyra/page.php'));
    $PAGE->set_context(context_system::instance());
    $PAGE->set_pagelayout('standard');
    $PAGE->set_title(get_string('pagenotfound_title', 'local_lyra'));
    $PAGE->set_heading(format_string($SITE->fullname));
    \local_lyra\api::set_noindex();
    echo $OUTPUT->header();
    echo $OUTPUT->heading(get_string('pagenotfound_title', 'local_lyra'));
    echo html_writer::tag('p', get_string('pagenotfound', 'local_lyra'));
    echo html_writer::link(new moodle_url('/'), get_string('pagenotfound_home', 'local_lyra'), ['class' => 'btn btn-primary']);
    echo $OUTPUT->footer();
    die();
};

$page = page_manager::get_by_slug($slug);
if (!$page) {
    $notfound();
}
$context = context::instance_by_id($page->contextid);
$url = new moodle_url('/local/lyra/page.php', ['slug' => $page->slug]);

if ($page->requirelogin || !empty($CFG->forcelogin) || $preview) {
    require_login(null, false);
}
$candesign = has_capability('local/lyra:design', $context);
if ($preview && !$candesign) {
    $preview = false;
}
$published = \local_lyra\api::get_published($page->id);
if (!$preview && (!$published || !$page->visible)) {
    if ($candesign) {
        redirect(new moodle_url($url, ['preview' => 1]));
    }
    $notfound();
}

$PAGE->set_url($url);
$PAGE->set_context($context);
$PAGE->set_pagelayout('frontpage');
$PAGE->set_pagetype('local-lyra-page');
$PAGE->set_title(format_string($page->title, true, ['context' => $context]));
$PAGE->set_heading(format_string($page->title, true, ['context' => $context]));
$PAGE->add_body_class('lyra-builderpage');
if (!$preview) {
    \local_lyra\api::set_current($page->id);
}

/** @var \local_lyra\output\renderer $renderer */
$renderer = $PAGE->get_renderer('local_lyra');
if ($preview) {
    $document = document::normalise(page_manager::get_draft($page->id)->document);
    $html = $renderer->render_document($document, new render_context($context, 0, '', false, true, 'page', (int) $page->id), true);
} else {
    $html = $renderer->render_document(
        $published['document'],
        new render_context($context, $published['revisionid'], '', false, false, 'page', (int) $page->id),
        true
    );
}

echo $OUTPUT->header();
if ($preview) {
    echo $OUTPUT->notification(get_string('previewnotice', 'local_lyra'), \core\output\notification::NOTIFY_INFO);
}
if ($candesign) {
    echo html_writer::div(html_writer::link(
        new moodle_url('/local/lyra/edit.php', ['id' => $page->id]),
        get_string('editpage', 'local_lyra'),
        ['class' => 'btn btn-secondary btn-sm']
    ), 'lyra-pagetools');
}
echo html_writer::div($html, 'lyra-page', ['data-region' => 'lyra-page']);
echo $OUTPUT->footer();
