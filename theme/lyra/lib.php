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
 * Library callbacks for theme_lyra.
 *
 * @package    theme_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Main SCSS: Boost's default preset followed by the Lyra structure layer.
 *
 * Brand values are not compiled in; they are runtime tokens (see \theme_lyra\local\tokens).
 *
 * @param theme_config $theme The theme config object.
 * @return string SCSS.
 */
function theme_lyra_get_main_scss_content($theme): string {
    global $CFG;
    $scss = file_get_contents($CFG->dirroot . '/theme/boost/scss/preset/default.scss');
    $scss .= "\n" . file_get_contents(__DIR__ . '/scss/lyra.scss');
    return $scss;
}

/**
 * SCSS prepended to the main SCSS (Bootstrap variable defaults).
 *
 * @param theme_config $theme The theme config object.
 * @return string SCSS.
 */
function theme_lyra_get_pre_scss($theme): string {
    $scss = file_get_contents(__DIR__ . '/scss/pre.scss');
    if (defined('BEHAT_SITE_RUNNING')) {
        $scss .= "\$behatsite: true;\n";
    }
    if (!empty($theme->settings->scsspre)) {
        $scss .= "\n" . $theme->settings->scsspre;
    }
    return $scss;
}

/**
 * SCSS appended after everything else (admin supplied raw SCSS).
 *
 * @param theme_config $theme The theme config object.
 * @return string SCSS.
 */
function theme_lyra_get_extra_scss($theme): string {
    return !empty($theme->settings->scss) ? (string) $theme->settings->scss : '';
}

/**
 * Fallback CSS used when SCSS compilation is not possible.
 *
 * @return string CSS.
 */
function theme_lyra_get_precompiled_css(): string {
    global $CFG;
    return file_get_contents($CFG->dirroot . '/theme/boost/style/moodle.css');
}

/**
 * Serve files from the theme file areas (login image, fonts, footer logos).
 *
 * @param stdClass $course Course object.
 * @param stdClass $cm Course module object.
 * @param context $context Context.
 * @param string $filearea File area.
 * @param array $args Extra arguments.
 * @param bool $forcedownload Whether to force a download.
 * @param array $options Additional options.
 * @return bool False when the file was not found.
 */
function theme_lyra_pluginfile($course, $cm, $context, $filearea, $args, $forcedownload, array $options = []) {
    $areas = ['loginimage', 'fontheadingfile', 'fontbodyfile', 'footerlogos', 'courseheaderimage', 'fontlibrary'];
    if ($context->contextlevel != CONTEXT_SYSTEM || !in_array($filearea, $areas, true)) {
        send_file_not_found();
    }
    $theme = theme_config::load('lyra');
    if (!array_key_exists('cacheability', $options)) {
        $options['cacheability'] = 'public';
    }
    if ($filearea === 'footerlogos' || $filearea === 'fontlibrary') {
        // Multiple files: serve them directly from the file area.
        $itemid = array_shift($args);
        $filename = array_pop($args);
        $filepath = $args ? '/' . implode('/', $args) . '/' : '/';
        $file = get_file_storage()->get_file($context->id, 'theme_lyra', $filearea, 0, $filepath, $filename);
        if (!$file || $file->is_directory()) {
            send_file_not_found();
        }
        send_stored_file($file, YEARSECS, 0, $forcedownload, $options);
    }
    return $theme->setting_file_serve($filearea, $args, $forcedownload, $options);
}

/**
 * Font Awesome mapping for the icons used by Lyra (social networks, UI).
 *
 * @return array<string, string>
 */
function theme_lyra_get_fontawesome_icon_map(): array {
    return [
        'theme_lyra:social/bluesky' => 'fa-brands fa-bluesky',
        'theme_lyra:social/facebook' => 'fa-brands fa-facebook',
        'theme_lyra:social/github' => 'fa-brands fa-github',
        'theme_lyra:social/instagram' => 'fa-brands fa-instagram',
        'theme_lyra:social/linkedin' => 'fa-brands fa-linkedin',
        'theme_lyra:social/mastodon' => 'fa-brands fa-mastodon',
        'theme_lyra:social/threads' => 'fa-brands fa-threads',
        'theme_lyra:social/tiktok' => 'fa-brands fa-tiktok',
        'theme_lyra:social/x' => 'fa-brands fa-x-twitter',
        'theme_lyra:social/xing' => 'fa-brands fa-xing',
        'theme_lyra:social/youtube' => 'fa-brands fa-youtube',
        'theme_lyra:social/website' => 'fa-globe',
        'theme_lyra:social/email' => 'fa-envelope',
        'theme_lyra:focus/enter' => 'fa-expand',
        'theme_lyra:focus/exit' => 'fa-compress',
        'theme_lyra:ui/chevron' => 'fa-chevron-down',
        'theme_lyra:ui/teacher' => 'fa-chalkboard-user',
        'theme_lyra:ui/progress' => 'fa-chart-simple',
        'theme_lyra:ui/wizard' => 'fa-wand-magic-sparkles',
        'theme_lyra:ui/a11y' => 'fa-universal-access',
        'theme_lyra:ui/moon' => 'fa-moon',
        'theme_lyra:ui/sun' => 'fa-sun',
        'theme_lyra:ui/close' => 'fa-xmark',
        'theme_lyra:ui/totop' => 'fa-arrow-up',
        'theme_lyra:ui/continue' => 'fa-play',
        'theme_lyra:ui/announce' => 'fa-bullhorn',
    ];
}

/**
 * User preferences owned by this theme.
 *
 * @return array Preference definitions.
 */
function theme_lyra_user_preferences(): array {
    return [
        'theme_lyra_focusmode' => [
            'type' => PARAM_BOOL,
            'null' => NULL_NOT_ALLOWED,
            'default' => false,
            'permissioncallback' => [core_user::class, 'is_current_user'],
        ],
        \theme_lyra\local\a11y::PREFERENCE => [
            'type' => PARAM_RAW,
            'null' => NULL_ALLOWED,
            'default' => null,
            'permissioncallback' => [core_user::class, 'is_current_user'],
            'cleancallback' => 'theme_lyra_clean_a11y_preference',
        ],
    ];
}

/**
 * Called when settings that influence compiled SCSS change.
 *
 * Token settings deliberately do not call this: they work at runtime.
 *
 * @return void
 */
function theme_lyra_reset_caches(): void {
    theme_reset_all_caches();
}

/**
 * Clean the display preferences before they are stored.
 *
 * @param mixed $value Submitted value.
 * @param string $preferencename Preference name.
 * @return string Normalised JSON.
 */
function theme_lyra_clean_a11y_preference($value, $preferencename): string {
    return json_encode(\theme_lyra\local\a11y::normalise($value));
}

/**
 * After uploads to the font library: drop the request cache of the uploaded families.
 */
function theme_lyra_fonts_updated(): void {
    \theme_lyra\local\fonts::reset();
}

/**
 * Setting callback for the footer logos: drop the cached logo list and reset the theme caches.
 */
function theme_lyra_footerlogos_updated(): void {
    \theme_lyra\local\outputcache::reset();
    theme_reset_all_caches();
}
