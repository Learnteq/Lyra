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
 * Login layout for Lyra with three designs: split, centered and fullbg.
 *
 * @package    theme_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

global $SESSION;

$config = get_config('theme_lyra');
$design = in_array($config->logindesign ?? '', ['split', 'centered', 'fullbg'], true) ? $config->logindesign : 'split';
$syscontext = context_system::instance();

// Same precedence as Boost: custom auth instructions replace the welcome copy.
$leftinstructions = !empty($CFG->auth_instructions)
    ? format_text($CFG->auth_instructions, FORMAT_MOODLE, ['context' => $syscontext])
    : null;

$heading = trim((string) ($config->loginheading ?? ''));
$text = trim((string) ($config->logintext ?? ''));
$imageurl = !empty($config->loginimage) ? $PAGE->theme->setting_file_url('loginimage', 'loginimage') : null;

// Login design options.
$option = static function (string $name, array $allowed) use ($config): string {
    $value = (string) ($config->{$name} ?? '');
    return in_array($value, $allowed, true) ? $value : $allowed[0];
};
$options = [
    'card' => $option('logincardstyle', ['elevated', 'flat', 'outlined', 'glass']),
    'position' => $option('logincardposition', ['center', 'start', 'end']),
    'width' => $option('logincardwidth', ['regular', 'narrow', 'wide']),
    'panel' => $option('loginpanelstyle', ['gradient', 'brand', 'dark']),
    'panelwidth' => $option('loginpanelwidth', ['45', '35', '55']),
    'overlay' => $option('loginoverlay', ['medium', 'light', 'strong']),
    'background' => $option('loginbackground', ['subtle', 'canvas', 'gradient']),
];

// Failed attempts in this browser session (never account specific on this page).
$failures = null;
if (($config->loginfailures ?? 1) && !empty($SESSION->lyra_loginfailures)) {
    $count = (int) $SESSION->lyra_loginfailures;
    $threshold = (int) ($CFG->lockoutthreshold ?? 0);
    $failures = [
        'count' => $count,
        'haslockout' => $threshold > 0,
        'threshold' => $threshold,
        'minutes' => max(1, (int) round(((int) ($CFG->lockoutduration ?? 1800)) / 60)),
        'forgoturl' => (new moodle_url('/login/forgot_password.php'))->out(false),
        'warn' => $threshold > 0 && $count >= max(1, $threshold - 2),
    ];
}

$templatecontext = [
    'sitename' => format_string($SITE->shortname, true, ['context' => context_course::instance(SITEID), 'escape' => false]),
    'output' => $OUTPUT,
    'bodyattributes' => $OUTPUT->body_attributes(),
    'lyra' => [
        'design' => $design,
        'split' => $design === 'split',
        'centered' => $design === 'centered',
        'fullbg' => $design === 'fullbg',
        'hasimage' => !empty($imageurl),
        'imageurl' => $imageurl,
        'heading' => $heading !== '' ? format_string($heading, true, ['context' => $syscontext])
            : format_string($SITE->fullname, true, ['context' => $syscontext]),
        'text' => $leftinstructions ?? ($text !== '' ? format_text($text, FORMAT_HTML, ['context' => $syscontext]) : ''),
        'logourl' => $OUTPUT->get_logo_url(null, 120) ? $OUTPUT->get_logo_url(null, 120)->out(false) : '',
        'footer' => ($config->loginshowfooter ?? 1) && $OUTPUT instanceof \theme_lyra\output\core_renderer
            ? $OUTPUT->lyra_footer_context() : null,
        'options' => $options,
        'showlogo' => !empty($config->loginlogo ?? 1),
        'panellogourl' => $OUTPUT->get_logo_url(null, 96) ? $OUTPUT->get_logo_url(null, 96)->out(false) : '',
        'hasfailures' => $failures !== null,
        'failures' => $failures,
        'ticker' => class_exists('\\local_lyra\\api') ? \local_lyra\api::ticker_html() : '',
    ],
];
if ($templatecontext['lyra']['footer']) {
    // The login page shows only the legal row of the footer.
    $templatecontext['lyra']['footer']['compact'] = true;
}

\theme_lyra\local\perks::require_js($PAGE);
echo $OUTPUT->render_from_template('theme_lyra/login', $templatecontext);
