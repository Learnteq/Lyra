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
 * Progress overview ("Mein Lernerfolg"): all learning results of a user on one page.
 *
 * @package    local_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');

use local_lyra\engagement\progress;

$userid = optional_param('id', 0, PARAM_INT);
require_login(null, false);
$userid = $userid ?: (int) $USER->id;
if (!progress::can_view($userid)) {
    throw new required_capability_exception(context_system::instance(), 'local/lyra:viewprogress', 'nopermissions', '');
}
$user = core_user::get_user($userid, '*', MUST_EXIST);

$url = new moodle_url('/local/lyra/profile.php', $userid === (int) $USER->id ? [] : ['id' => $userid]);
$PAGE->set_url($url);
$PAGE->set_context(context_user::instance($userid));
$PAGE->set_pagelayout('standard');
$PAGE->set_pagetype('local-lyra-profile');
$PAGE->add_body_class('lyra-progresspage');
$title = $userid === (int) $USER->id ? get_string('progress_title', 'local_lyra')
    : get_string('progress_titleof', 'local_lyra', fullname($user));
$PAGE->set_title($title);
$PAGE->set_heading($title);
$PAGE->navbar->add($title, $url);

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('local_lyra/profile', progress::page_context($user, $OUTPUT));
echo $OUTPUT->footer();
