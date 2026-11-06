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
 * Live customizer: change colours, fonts, shapes and effects with an instant preview of real pages.
 *
 * @package    theme_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');

use theme_lyra\local\customizer;

require_login();
$context = context_system::instance();
require_capability('moodle/site:config', $context);

$PAGE->set_url(new moodle_url('/theme/lyra/customizer.php'));
$PAGE->set_context($context);
$PAGE->set_pagelayout('embedded');
$PAGE->set_pagetype('theme-lyra-customizer');
$PAGE->add_body_class('lyra-editorpage');
$PAGE->set_title(get_string('customizer', 'theme_lyra'));

$targets = [
    ['label' => get_string('customizer_target_home', 'theme_lyra'), 'url' => (new moodle_url('/', ['redirect' => 0]))->out(false)],
    ['label' => get_string('customizer_target_dashboard', 'theme_lyra'), 'url' => (new moodle_url('/my/'))->out(false)],
    ['label' => get_string('customizer_target_courses', 'theme_lyra'), 'url' => (new moodle_url('/course/index.php'))->out(false)],
];
$course = $DB->get_records_select('course', 'id <> ?', [SITEID], 'id DESC', 'id', 0, 1);
if ($course) {
    $targets[] = ['label' => get_string('customizer_target_course', 'theme_lyra'),
        'url' => (new moodle_url('/course/view.php', ['id' => reset($course)->id]))->out(false)];
}
$targets[] = ['label' => get_string('customizer_target_styleguide', 'theme_lyra'),
    'url' => (new moodle_url('/theme/lyra/styleguide.php'))->out(false)];

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('theme_lyra/customizer', [
    'groups' => customizer::fields(),
    'targets' => $targets,
    'firsturl' => $targets[0]['url'],
    'backurl' => (new moodle_url('/admin/settings.php', ['section' => 'themesettinglyra']))->out(false),
]);
echo $OUTPUT->footer();
