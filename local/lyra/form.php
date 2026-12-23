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
 * Receives submissions of Lyra form sections and returns to the page.
 *
 * @package    local_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// Forms on public landing pages must work for visitors; login is checked per form below.
// phpcs:ignore moodle.Files.RequireLogin.Missing
require(__DIR__ . '/../../config.php');

use local_lyra\engagement\config;
use local_lyra\engagement\forms;
use local_lyra\local\page_manager;

$pageid = required_param('pageid', PARAM_INT);
$uid = required_param('uid', PARAM_ALPHANUMEXT);
require_sesskey();

$page = page_manager::get($pageid);
$PAGE->set_context(context::instance_by_id($page->contextid));
$PAGE->set_url(new moodle_url('/local/lyra/form.php'));
$back = new moodle_url('/local/lyra/page.php', ['slug' => $page->slug]);
if (in_array((int) $pageid, \local_lyra\api::frontpage_ids(), true)) {
    $back = new moodle_url('/', ['redirect' => 0]);
}
$section = config::enabled('forms') ? forms::find($pageid, $uid) : null;
if (!$section) {
    throw new moodle_exception('pagenotfound', 'local_lyra');
}
$back->set_anchor($section['style']['anchor'] ?: $uid);
if (($page->requirelogin || $section['settings']['requirelogin'] || !empty($CFG->forcelogin))) {
    require_login(null, false);
}
if (forms::login_missing($section)) {
    redirect(get_login_url());
}

$SESSION->lyra_form = $SESSION->lyra_form ?? [];
$input = optional_param_array('f', [], PARAM_RAW);
// Honeypot or too fast: answer like a success so that bots learn nothing.
if (optional_param('website', '', PARAM_RAW) !== '' || !forms::token_valid($uid, optional_param('t', '', PARAM_RAW))) {
    $SESSION->lyra_form[$uid] = ['success' => true];
    redirect($back);
}
if (!forms::rate_ok($pageid, $uid)) {
    $SESSION->lyra_form[$uid] = ['failed' => get_string('form_ratelimit', 'local_lyra'), 'values' => $input];
    redirect($back);
}
[$answers, $errors] = forms::validate($section['settings'], $input, (bool) optional_param('consent', 0, PARAM_BOOL));
if ($errors) {
    $SESSION->lyra_form[$uid] = ['errors' => $errors, 'values' => $input];
    redirect($back);
}
forms::submit($pageid, $section, $answers);
$SESSION->lyra_form[$uid] = ['success' => true];
redirect($back);
