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

namespace theme_lyra;

use core\hook\output\before_html_attributes;
use core\hook\output\before_standard_head_html_generation;
use core\hook\output\before_standard_top_of_body_html_generation;
use theme_lyra\local\tokens;

/**
 * Output hook callbacks.
 *
 * Hook callbacks are invoked whatever theme is active, so every callback first
 * checks that Lyra (or a child of Lyra) renders the page.
 *
 * @package    theme_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class hook_listener {
    /**
     * Whether Lyra renders the current page.
     *
     * @return bool
     */
    public static function is_lyra_page(): bool {
        global $PAGE;
        if (during_initial_install() || empty($PAGE) || !$PAGE->theme) {
            return false;
        }
        $theme = $PAGE->theme;
        return $theme->name === 'lyra' || in_array('lyra', $theme->parents ?? [], true);
    }

    /**
     * Print the design tokens, font preloads and custom CSS into the head.
     *
     * @param before_standard_head_html_generation $hook Hook.
     */
    public static function before_standard_head_html_generation(before_standard_head_html_generation $hook): void {
        global $PAGE;
        if (!self::is_lyra_page() || $PAGE->pagelayout === 'maintenance') {
            return;
        }
        $config = get_config('theme_lyra');
        $theme = $PAGE->theme;
        $html = '';

        if ($PAGE->pagetype === 'mod-scorm-player') {
            // Tells the style sheet where the player starts, so that it can end with the window (see _scorm.scss).
            $html .= '<script>document.addEventListener("DOMContentLoaded",function(){var fit=function(){'
                . 'var l=document.getElementById("scorm_layout");if(l){document.documentElement.style.setProperty('
                . '"--lyra-scorm-top",Math.round(l.getBoundingClientRect().top+window.scrollY)+"px");}};fit();'
                . 'window.addEventListener("resize",fit);if(window.ResizeObserver){new ResizeObserver(fit)'
                . '.observe(document.body);}});</script>' . "\n";
        }

        // Preload the text font: it is used above the fold on every page.
        $tokensmap = tokens::resolve($config);
        $bodyfont = $tokensmap['bodyfont'] ?? 'text';
        $preload = ['text' => 'lyra-text.woff2', 'brand' => 'lyra-brand-400.woff2'][$bodyfont] ?? null;
        $preloadurl = $preload ? $theme->font_url($preload, 'theme')->out(false) : local\fonts::preload_url($bodyfont);
        if ($preloadurl) {
            $html .= '<link rel="preload" href="' . s($preloadurl) . '" as="font" type="font/woff2" crossorigin>' . "\n";
        }

        // Library and uploaded fonts: only the chosen families are declared.
        $fontface = local\fonts::fontface([$tokensmap['headingfont'] ?? '', $bodyfont]);
        $hasheading = false;
        $hasbody = false;
        foreach (['fontheadingfile' => 'Lyra Custom Heading', 'fontbodyfile' => 'Lyra Custom Body'] as $setting => $family) {
            $url = !empty($config->{$setting}) ? $theme->setting_file_url($setting, $setting) : null;
            if ($url) {
                $fontface .= '@font-face{font-family:"' . $family . '";src:url("' . s($url)
                    . '") format("woff2");font-weight:100 900;font-style:normal;font-display:swap}';
                if ($setting === 'fontheadingfile') {
                    $hasheading = true;
                } else {
                    $hasbody = true;
                }
            }
        }

        $css = $fontface . tokens::css($config, $hasheading, $hasbody);
        if (!empty($config->customcss)) {
            $css .= self::sanitise_css((string) $config->customcss);
        }
        $html .= '<style id="lyra-tokens">' . $css . "</style>\n";
        if (local\a11y::colour_mode(self::dark_mode_fallback($config), local\a11y::current()) === 'system') {
            // Runs before the first paint, so pages do not flash light first. No request, no storage.
            // A personal choice made on this page (data-lyra-colourmode) wins over the device.
            $html .= '<script>(function(){var m=window.matchMedia&&window.matchMedia("(prefers-color-scheme: dark)");'
                . 'if(!m){return;}var d=document.documentElement,a=function(){'
                . 'if(d.hasAttribute("data-lyra-colourmode")){return;}'
                . 'if(m.matches){d.setAttribute("data-bs-theme","dark");}else{d.removeAttribute("data-bs-theme");}};'
                . 'a();m.addEventListener("change",a);})();</script>' . "\n";
        }
        $hook->add_html($html);
    }

    /**
     * Add Lyra state attributes to the html element (focus mode, header variant).
     *
     * Doing this on the html element avoids a flash of the wrong layout,
     * because the attributes are present before the first paint.
     *
     * @param before_html_attributes $hook Hook.
     */
    public static function before_html_attributes(before_html_attributes $hook): void {
        global $PAGE;
        if (!self::is_lyra_page()) {
            return;
        }
        $config = get_config('theme_lyra');
        $header = in_array($config->headervariant ?? '', ['classic', 'centered', 'transparent'], true)
            ? $config->headervariant : 'classic';
        if ($header === 'transparent' && !in_array($PAGE->pagelayout, ['frontpage'], true)) {
            $header = 'classic';
        }
        $hook->add_attribute('data-lyra-header', $header);
        $hook->add_attribute('data-lyra-sticky', ($config->headersticky ?? 'fixed') === 'smart' ? 'smart' : 'fixed');
        if (output\core_renderer::focus_mode_available($PAGE) && get_user_preferences('theme_lyra_focusmode', false)) {
            $hook->add_attribute('data-lyra-focus', '1');
        }
        foreach (local\tokens::style_attributes(local\tokens::resolve($config)) as $name => $value) {
            $hook->add_attribute($name, $value);
        }
        if (local\a11y::colour_mode(self::dark_mode_fallback($config), local\a11y::current()) === 'dark') {
            $hook->add_attribute('data-bs-theme', 'dark');
        }
        $hook->add_attribute('data-lyra-layout', ($config->layoutwidth ?? 'boxed') === 'full' ? 'full' : 'boxed');
        $headerstyle = !empty(local\colour::normalise($config->headerbg ?? null)) ? 'custom' : ($config->headerstyle ?? 'light');
        $hook->add_attribute('data-lyra-headerstyle', in_array($headerstyle, ['light', 'brand', 'dark', 'glass', 'custom'], true)
            ? $headerstyle : 'light');
        if (($config->a11ypanel ?? 1) || local\a11y::uses_preference()) {
            foreach (local\a11y::attributes(local\a11y::current()) as $name => $value) {
                $hook->add_attribute($name, $value);
            }
        }
    }

    /**
     * Show the setup wizard prompt to site administrators until setup is done.
     *
     * @param before_standard_top_of_body_html_generation $hook Hook.
     */
    public static function before_standard_top_of_body_html_generation(
        before_standard_top_of_body_html_generation $hook,
    ): void {
        global $PAGE, $OUTPUT, $SESSION;
        if (!self::is_lyra_page()) {
            return;
        }
        // Security notice after login: failed attempts on this account since the last success.
        if (!empty($SESSION->lyra_failnotice) && isloggedin() && !isguestuser()) {
            unset($SESSION->lyra_failnotice);
            $enabled = get_config('theme_lyra', 'loginfailurenotice');
            $count = (int) get_user_preferences('login_failed_count_since_success', 0);
            if (($enabled === false || $enabled) && $count > 0) {
                $hook->add_html($OUTPUT->render_from_template('theme_lyra/loginfailures_notice', [
                    'count' => $count,
                    'changeurl' => (new \core\url('/login/change_password.php'))->out(false),
                ]));
            }
        }
        if (!is_siteadmin() || get_config('theme_lyra', 'setupcompleted')) {
            return;
        }
        if (!self::shows_setup_prompt((string) $PAGE->pagetype, (string) $PAGE->pagelayout)) {
            return;
        }
        $hook->add_html($OUTPUT->render_from_template('theme_lyra/setup_prompt', [
            'url' => (new \core\url('/theme/lyra/setup.php'))->out(false),
            'dismissurl' => (new \core\url('/theme/lyra/setup.php', ['skip' => 1, 'sesskey' => sesskey()]))->out(false),
        ]));
    }

    /**
     * Pages that show the setup wizard prompt to administrators.
     *
     * Only where administrators start their work (front page, dashboard, site administration and
     * the Lyra settings): elsewhere the floating notice would cover table actions and forms.
     *
     * @param string $pagetype Page type.
     * @param string $pagelayout Page layout.
     * @return bool
     */
    public static function shows_setup_prompt(string $pagetype, string $pagelayout): bool {
        if (in_array($pagelayout, ['maintenance', 'embedded', 'popup', 'print', 'redirect', 'login'], true)) {
            return false;
        }
        return in_array($pagetype, ['site-index', 'my-index', 'admin-index', 'admin-search'], true)
            || str_starts_with($pagetype, 'admin-setting-themesettinglyra');
    }

    /**
     * Colour mode that Lyra provides itself on Moodle versions without core colour modes.
     *
     * Moodle 5.3 and later handle colour modes in core (Appearance > Boost), so the setting is
     * ignored there.
     *
     * @param \stdClass $config Theme config.
     * @return string off, system or dark.
     */
    public static function dark_mode_fallback(\stdClass $config): string {
        global $CFG;
        if ((int) ($CFG->branch ?? 0) >= 503) {
            return 'off';
        }
        $mode = $config->darkmodefallback ?? 'off';
        return in_array($mode, ['system', 'dark'], true) ? $mode : 'off';
    }

    /**
     * Minimal sanitising of admin supplied CSS before it is printed inline.
     *
     * Only site administrators can edit it; this guards against accidentally
     * breaking out of the style element.
     *
     * @param string $css Raw CSS.
     * @return string Safe CSS.
     */
    public static function sanitise_css(string $css): string {
        return str_ireplace(['</style', '<script', '<!--', '-->'], '', $css);
    }
}
