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

namespace local_lyra;

use core\hook\output\before_html_attributes;
use core\hook\output\before_footer_html_generation;
use core\hook\output\before_standard_head_html_generation;
use core\hook\output\before_standard_top_of_body_html_generation;
use local_lyra\engagement\gamification;
use local_lyra\engagement\popups;

/**
 * Output hook callbacks of the Lyra builder (work with every theme).
 *
 * @package    local_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class hook_listener {
    /**
     * Whether a builder page renders the main content of this request.
     *
     * @return bool
     */
    private static function builder_page_active(): bool {
        global $PAGE;
        if (during_initial_install() || empty($PAGE)) {
            return false;
        }
        if ($PAGE->pagetype === 'site-index' && api::frontpage_active()) {
            api::set_current((int) get_config('local_lyra', 'frontpageid'));
        }
        return api::get_current() !== null;
    }

    /**
     * Mark builder pages on the html element (header can become transparent above a hero).
     *
     * @param before_html_attributes $hook Hook.
     */
    public static function before_html_attributes(before_html_attributes $hook): void {
        if (!self::builder_page_active()) {
            return;
        }
        $hook->add_attribute('data-lyra-builderpage', '1');
        global $PAGE;
        if ($PAGE->pagetype === 'site-index' && get_config('local_lyra', 'frontpagemode') !== 'above') {
            $hook->add_attribute('data-lyra-frontreplace', '1');
        }
        if (api::current_starts_with_hero()) {
            $hook->add_attribute('data-lyra-hero', '1');
        }
    }

    /**
     * Meta description and robots for builder pages.
     *
     * @param before_standard_head_html_generation $hook Hook.
     */
    public static function before_standard_head_html_generation(before_standard_head_html_generation $hook): void {
        if (!self::builder_page_active()) {
            if (api::is_noindex()) {
                $hook->add_html('<meta name="robots" content="noindex">' . "\n");
            }
            if (api::get_meta_description() !== '') {
                $hook->add_html('<meta name="description" content="' . s(api::get_meta_description()) . '">' . "\n");
            }
            return;
        }
        $seo = json_decode((string) (api::get_current()['page']->seo ?? ''), true) ?: [];
        if (!empty($seo['description'])) {
            $hook->add_html('<meta name="description" content="' . s(format_string($seo['description'])) . '">' . "\n");
        }
        if (!empty($seo['noindex'])) {
            $hook->add_html('<meta name="robots" content="noindex">' . "\n");
        }
    }

    /**
     * Pop-ups (login, site, course welcome) and the course completion celebration.
     *
     * @param before_standard_top_of_body_html_generation $hook Hook.
     */
    public static function before_standard_top_of_body_html_generation(
        before_standard_top_of_body_html_generation $hook,
    ): void {
        global $PAGE, $OUTPUT;
        $skip = ['embedded', 'popup', 'print', 'maintenance', 'redirect'];
        if (during_initial_install() || in_array($PAGE->pagelayout, $skip, true)) {
            return;
        }
        foreach (
            [gamification::celebration(), popups::configured('login'), popups::configured('site'),
                popups::course_welcome()] as $dialog
        ) {
            if ($dialog) {
                $hook->add_html($OUTPUT->render_from_template('local_lyra/popup', $dialog));
            }
        }
    }

    /**
     * News ticker for themes other than Lyra (Lyra places it below the header itself).
     *
     * @param before_footer_html_generation $hook Hook.
     */
    public static function before_footer_html_generation(before_footer_html_generation $hook): void {
        global $PAGE;
        if (during_initial_install() || $PAGE->theme->name === 'lyra' || in_array('lyra', $PAGE->theme->parents ?? [], true)) {
            return;
        }
        $hook->add_html(api::ticker_html());
    }

    /**
     * Optional: send visitors of the Moodle course index to the Lyra catalogue. People who manage
     * categories or courses keep the Moodle page.
     *
     * @param \core\hook\output\before_http_headers $hook Hook.
     */
    public static function before_http_headers(\core\hook\output\before_http_headers $hook): void {
        global $PAGE;
        $indexpages = ['course-index', 'course-index-category'];
        if (
            during_initial_install() || CLI_SCRIPT || AJAX_SCRIPT || !in_array($PAGE->pagetype, $indexpages, true)
                || !engagement\catalogue::enabled() || !get_config('local_lyra', 'cataloguereplace')
        ) {
            return;
        }
        if (has_capability('moodle/category:manage', \context_system::instance()) || $PAGE->user_is_editing()) {
            return;
        }
        $categoryid = optional_param('categoryid', 0, PARAM_INT);
        redirect(new \core\url('/local/lyra/catalogue.php', $categoryid ? ['category' => $categoryid] : []));
    }
}
