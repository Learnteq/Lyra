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
 * Styleguide: all components with the current design tokens (for administrators and designers).
 *
 * @package    theme_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');

require_login();
$context = context_system::instance();
require_capability('moodle/site:config', $context);

$PAGE->set_url(new moodle_url('/theme/lyra/styleguide.php'));
$PAGE->set_context($context);
$PAGE->set_pagelayout('standard');
$PAGE->set_pagetype('theme-lyra-styleguide');
$PAGE->set_title(get_string('styleguide', 'theme_lyra'));
$PAGE->set_heading(get_string('styleguide', 'theme_lyra'));
$PAGE->navbar->add(get_string('styleguide', 'theme_lyra'));

$swatches = [];
foreach (
    ['brand', 'primary', 'on-primary', 'primary-subtle', 'accent', 'accent-strong', 'ink', 'ink-muted', 'canvas', 'surface',
        'surface-2', 'line', 'link', 'focus'] as $token
) {
    $swatches[] = ['token' => '--lyra-' . $token];
}
$steps = [];
foreach (['5', '4', '3', '2', '1', '0', 'n1'] as $step) {
    $steps[] = ['step' => $step];
}

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('theme_lyra/styleguide', [
    'swatches' => $swatches,
    'steps' => $steps,
    'customizerurl' => (new moodle_url('/theme/lyra/customizer.php'))->out(false),
    'progress' => [['value' => 25], ['value' => 60], ['value' => 100]],
]);
echo $OUTPUT->footer();
