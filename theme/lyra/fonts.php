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
 * Font library: preview all shipped and uploaded fonts and choose them for headings and body text.
 *
 * @package    theme_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use theme_lyra\local\fonts;
use theme_lyra\local\tokens;

admin_externalpage_setup('theme_lyra_fonts');
$context = context_system::instance();

$use = optional_param('use', '', PARAM_ALPHAEXT);
$font = optional_param('font', '', PARAM_ALPHANUMEXT);
if ($use !== '' && $font !== '') {
    require_sesskey();
    if (!in_array($use, ['headingfont', 'bodyfont'], true) || !fonts::exists($font)) {
        throw new moodle_exception('invalidparameter', 'debug');
    }
    $old = (string) get_config('theme_lyra', $use);
    set_config($use, $font, 'theme_lyra');
    add_to_config_log($use, $old, $font, 'theme_lyra');
    redirect($PAGE->url, get_string('fonts_applied', 'theme_lyra'), null, \core\output\notification::NOTIFY_SUCCESS);
}

$tokens = tokens::resolve();
$preset = \theme_lyra\local\presets::get(get_config('theme_lyra', 'preset') ?: \theme_lyra\local\presets::DEFAULT);
$items = [];
$add = static function (string $key, string $name, string $category, string $license) use (&$items, $tokens, $preset) {
    $items[] = [
        'key' => $key,
        'name' => $name,
        'category' => get_string('fontcategory_' . $category, 'theme_lyra'),
        'categorykey' => $category,
        'stack' => $key === 'system' ? tokens::SYSTEM_STACK : (fonts::stack($key)
            ?? tokens::font_stacks(['headingfont' => $key, 'bodyfont' => $key])['heading']),
        'license' => $license,
        'isheading' => $tokens['headingfont'] === $key,
        'isbody' => $tokens['bodyfont'] === $key,
        'isdefault' => in_array($key, [$preset['headingfont'] ?? '', $preset['bodyfont'] ?? ''], true),
        'headingurl' => (new moodle_url('/theme/lyra/fonts.php', ['use' => 'headingfont', 'font' => $key,
            'sesskey' => sesskey()]))->out(false),
        'bodyurl' => (new moodle_url('/theme/lyra/fonts.php', ['use' => 'bodyfont', 'font' => $key,
            'sesskey' => sesskey()]))->out(false),
    ];
};
$add('brand', get_string('font_brand', 'theme_lyra'), 'display', $CFG->wwwroot . '/theme/lyra/fonts/OFL-Poppins.txt');
$add('display', get_string('font_display', 'theme_lyra'), 'serif', $CFG->wwwroot . '/theme/lyra/fonts/OFL-Fraunces.txt');
$add(
    'text',
    get_string('font_text', 'theme_lyra'),
    'readable',
    $CFG->wwwroot . '/theme/lyra/fonts/OFL-AtkinsonHyperlegibleNext.txt'
);
$add('system', get_string('font_system', 'theme_lyra'), 'sans', '');
foreach (fonts::LIBRARY as $key => $def) {
    $add('lib-' . $key, $def['name'], $def['category'], $CFG->wwwroot . '/theme/lyra/fonts/library/OFL-' . $key . '.txt');
}
foreach (fonts::uploaded() as $key => $def) {
    $add($key, $def['name'], 'uploaded', '');
}

$categories = [];
foreach (array_unique(array_column($items, 'categorykey')) as $category) {
    $categories[] = ['key' => $category, 'label' => get_string('fontcategory_' . $category, 'theme_lyra')];
}

// Load every library and uploaded font on this page only, for the samples.
echo $OUTPUT->header();
echo html_writer::tag('style', fonts::fontface(array_column($items, 'key')));
echo $OUTPUT->render_from_template('theme_lyra/fonts', [
    'fonts' => $items,
    'categories' => $categories,
    'uploadurl' => (new moodle_url('/admin/settings.php', ['section' => 'themesettinglyra'], 'admin-fontlibrary'))->out(false),
    'customizerurl' => (new moodle_url('/theme/lyra/customizer.php'))->out(false),
]);
echo $OUTPUT->footer();
