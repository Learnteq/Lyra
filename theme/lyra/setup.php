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
 * Setup wizard for Lyra (logo, preset, colour, header, login).
 *
 * @package    theme_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use theme_lyra\local\colour;
use theme_lyra\local\presets;

$skip = optional_param('skip', 0, PARAM_BOOL);

require_login();
$context = context_system::instance();
require_capability('moodle/site:config', $context);

$url = new moodle_url('/theme/lyra/setup.php');
$PAGE->set_url($url);
$PAGE->set_context($context);
$PAGE->set_pagelayout('admin');
$PAGE->set_title(get_string('setupwizard', 'theme_lyra'));
$PAGE->set_heading(get_string('setupwizard', 'theme_lyra'));

if ($skip) {
    require_sesskey();
    set_config('setupcompleted', 1, 'theme_lyra');
    redirect(new moodle_url('/'));
}

$config = get_config('theme_lyra');
$form = new \theme_lyra\form\setup_form($url, ['preset' => $config->preset ?? presets::DEFAULT]);

// Prepare the logo draft area from the core logo setting.
$draftitemid = file_get_submitted_draft_itemid('logo');
file_prepare_draft_area($draftitemid, $context->id, 'core_admin', 'logo', 0, \theme_lyra\form\setup_form::logo_options());
$form->set_data([
    'logo' => $draftitemid,
    'primary' => $config->primary ?? '',
    'headervariant' => $config->headervariant ?? 'classic',
    'logindesign' => $config->logindesign ?? 'split',
]);

if ($form->is_cancelled()) {
    redirect(new moodle_url('/admin/settings.php', ['section' => 'themesettinglyra']));
} else if ($data = $form->get_data()) {
    $preset = optional_param('preset', presets::DEFAULT, PARAM_ALPHANUMEXT);
    if (!in_array($preset, presets::names(), true)) {
        $preset = presets::DEFAULT;
    }
    set_config('preset', $preset, 'theme_lyra');
    set_config('primary', colour::normalise($data->primary ?? '') ?? '', 'theme_lyra');
    set_config('headervariant', $data->headervariant, 'theme_lyra');
    set_config('logindesign', $data->logindesign, 'theme_lyra');

    // The logo is stored in the core setting so every theme and the mobile app use it.
    file_save_draft_area_files(
        $data->logo,
        $context->id,
        'core_admin',
        'logo',
        0,
        \theme_lyra\form\setup_form::logo_options()
    );
    $files = get_file_storage()->get_area_files($context->id, 'core_admin', 'logo', 0, 'filename', false);
    $file = reset($files);
    set_config('logo', $file ? '/' . $file->get_filename() : '', 'core_admin');
    if ($file) {
        // Reuse the same file as compact logo when none is set yet.
        $fs = get_file_storage();
        if (!$fs->get_area_files($context->id, 'core_admin', 'logocompact', 0, 'filename', false)) {
            $fs->create_file_from_storedfile(['filearea' => 'logocompact'], $file);
            set_config('logocompact', '/' . $file->get_filename(), 'core_admin');
        }
    }
    set_config('setupcompleted', 1, 'theme_lyra');
    theme_reset_all_caches();
    redirect(new moodle_url('/'), get_string('setupdone', 'theme_lyra'), null, \core\output\notification::NOTIFY_SUCCESS);
}

echo $OUTPUT->header();
echo html_writer::tag('p', get_string('setupintro', 'theme_lyra'), ['class' => 'lyra-lead mb-4']);
$form->display();
echo $OUTPUT->footer();
