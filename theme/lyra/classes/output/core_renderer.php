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

namespace theme_lyra\output;

use context_course;
use core_course_category;
use core_course_list_element;
use moodle_page;
use theme_lyra\local\linklist;

/**
 * Core renderer for Lyra.
 *
 * Only adds behaviour; every method calls the Boost implementation so core
 * changes keep flowing through.
 *
 * @package    theme_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class core_renderer extends \theme_boost\output\core_renderer {
    /**
     * Whether focus mode can be offered on this page.
     *
     * @param moodle_page $page Page.
     * @return bool
     */
    public static function focus_mode_available(moodle_page $page): bool {
        if (!isloggedin() || isguestuser()) {
            return false;
        }
        $enabled = get_config('theme_lyra', 'focusmode');
        if ($enabled !== false && !$enabled) {
            return false;
        }
        return in_array($page->pagelayout, ['course', 'incourse'], true) && (int) $page->course->id !== (int) SITEID;
    }

    /**
     * Add Lyra classes to the body element.
     *
     * @param string|array $additionalclasses Extra classes.
     * @return string Attributes.
     */
    public function body_attributes($additionalclasses = []) {
        if (!is_array($additionalclasses)) {
            $additionalclasses = explode(' ', (string) $additionalclasses);
        }
        $config = get_config('theme_lyra');
        $additionalclasses[] = 'lyra';
        $additionalclasses[] = 'lyra-preset-' . clean_param($config->preset ?? 'learnteq', PARAM_ALPHANUMEXT);
        if ($this->page->pagelayout === 'login') {
            $design = in_array($config->logindesign ?? '', ['split', 'centered', 'fullbg'], true)
                ? $config->logindesign : 'split';
            $additionalclasses[] = 'lyra-login-' . $design;
        }
        if ($this->show_course_hero()) {
            $additionalclasses[] = 'lyra-has-coursehero';
        }
        // The SCORM start page (not the player or the reports) is a plain activity page, but Moodle leaves it
        // at full width. With the class it gets the content width of the course page, and the bars and the
        // drawers that follow that class (see _options.scss) stay in line with it.
        // The layout asks for the attributes while the header is printed: the page's own list of body classes is
        // closed by then (add_body_class() throws), so the class goes into the list given to the parent.
        if ($this->page->pagetype === 'mod-scorm-view' && !str_contains($this->page->bodyclasses, 'limitedwidth')) {
            $additionalclasses[] = 'limitedwidth';
        }
        return parent::body_attributes($additionalclasses);
    }

    /**
     * Whether the course hero header should replace the plain page header.
     *
     * @return bool
     */
    public function show_course_hero(): bool {
        $enabled = get_config('theme_lyra', 'courseheader');
        if ($enabled !== false && !$enabled) {
            return false;
        }
        return $this->page->pagelayout === 'course'
            && str_starts_with($this->page->pagetype, 'course-view')
            && (int) $this->page->course->id !== (int) SITEID;
    }

    /**
     * Placeholder for the page content without the main landmark around it.
     *
     * The layout uses it when Builder sections are shown, so it can put the main landmark
     * around the page content and the sections together: screen reader users who jump to
     * the main content then reach the sections too.
     *
     * @return string HTML.
     */
    public function lyra_main_content_token(): string {
        return $this->unique_main_content_token;
    }

    /**
     * Page header with the dashboard greeting; on course pages it is wrapped into the Lyra course hero.
     *
     * @return string HTML.
     */
    public function full_header() {
        $header = parent::full_header();
        $greeting = \theme_lyra\local\perks::greeting($this->page);
        if ($greeting) {
            // Inside the page header, so the greeting belongs to the banner landmark.
            $html = $this->render_from_template('theme_lyra/greeting', $greeting);
            $header = preg_replace_callback('/<header\b[^>]*>/i', fn($m) => $m[0] . $html, $header, 1, $count);
            if (!$count) {
                $header = $html . $header;
            }
        }
        if (!$this->show_course_hero()) {
            return $header;
        }
        $context = $this->course_hero_context();
        $context['header'] = $header;
        return $this->render_from_template('theme_lyra/course_hero', $context);
    }

    /**
     * Export the data for the course hero.
     *
     * @return array Template context.
     */
    public function course_hero_context(): array {
        global $USER, $DB;
        $course = $this->page->course;
        $config = get_config('theme_lyra');
        $context = context_course::instance($course->id);

        $image = \core_course\external\course_summary_exporter::get_course_image($course);
        $category = core_course_category::get($course->category, IGNORE_MISSING, true);

        $progress = null;
        if (
            ($config->courseheaderprogress ?? 1) && isloggedin() && !isguestuser()
                && is_enrolled($context, $USER, '', true)
        ) {
            $percentage = \core_completion\progress::get_course_progress_percentage($course, $USER->id);
            if ($percentage !== null) {
                $progress = (int) floor($percentage);
            }
        }

        $teachers = [];
        if ($config->courseheaderteachers ?? 1) {
            $listelement = new core_course_list_element($course);
            $contacts = array_slice($listelement->get_course_contacts(), 0, 3, true);
            if ($contacts) {
                $fields = \core_user\fields::for_userpic()->get_sql('', false, '', '', false)->selects;
                $users = $DB->get_records_list('user', 'id', array_keys($contacts), '', $fields);
                foreach ($contacts as $userid => $contact) {
                    if (empty($users[$userid])) {
                        continue;
                    }
                    $teachers[] = [
                        'name' => $contact['username'],
                        'role' => $contact['rolename'],
                        'picture' => $this->user_picture($users[$userid], [
                            'size' => 35, 'link' => false, 'alttext' => false, 'class' => 'userpicture lyra-avatar',
                        ]),
                        'url' => (new \core\url('/user/view.php', ['id' => $userid, 'course' => $course->id]))->out(false),
                    ];
                }
            }
        }

        $continue = ($config->courseheadercontinue ?? 1) ? $this->next_activity($course) : null;

        return [
            'hascontinue' => $continue !== null,
            'continue' => $continue,
            'hasimage' => !empty($image) && ($config->courseheaderimage ?? 1),
            'image' => $image ?: '',
            'category' => $category ? $category->get_formatted_name() : '',
            'categoryurl' => $category ? $category->get_view_link()->out(false) : '',
            'hasprogress' => $progress !== null,
            'progress' => $progress,
            'hasteachers' => !empty($teachers),
            'teachers' => $teachers,
            'shortname' => format_string($course->shortname, true, ['context' => $context]),
        ];
    }

    /**
     * The next activity the current learner has not completed yet.
     *
     * Uses the completion API only (no logs), so the result is cheap and respects
     * availability: activities the user cannot access are skipped.
     *
     * @param \stdClass $course Course.
     * @return array|null ['name' => string, 'url' => string, 'started' => bool] or null.
     */
    public function next_activity(\stdClass $course): ?array {
        global $USER;
        if (!isloggedin() || isguestuser()) {
            return null;
        }
        $completion = new \completion_info($course);
        if (!$completion->is_enabled() || !$completion->is_tracked_user($USER->id)) {
            return null;
        }
        $started = false;
        foreach (get_fast_modinfo($course)->get_cms() as $cm) {
            if (!$cm->uservisible || !$cm->url || $cm->completion == COMPLETION_TRACKING_NONE || $cm->deletioninprogress) {
                continue;
            }
            $state = $completion->get_data($cm, true)->completionstate;
            if (in_array($state, [COMPLETION_COMPLETE, COMPLETION_COMPLETE_PASS], true)) {
                $started = true;
                continue;
            }
            return [
                'name' => $cm->get_formatted_name(),
                'url' => $cm->url->out(false),
                'started' => $started,
            ];
        }
        return null;
    }

    /**
     * The site announcement bar, if one is configured and applies to this visitor now.
     *
     * @return array|null Template context or null.
     */
    public function lyra_announcement(): ?array {
        $config = get_config('theme_lyra');
        $text = trim((string) ($config->announcementtext ?? ''));
        if ($text === '' || in_array($this->page->pagelayout, ['embedded', 'popup', 'print', 'maintenance', 'secure'], true)) {
            return null;
        }
        $audience = $config->announcementaudience ?? 'all';
        $loggedin = isloggedin() && !isguestuser();
        if (($audience === 'loggedin' && !$loggedin) || ($audience === 'guests' && $loggedin)) {
            return null;
        }
        $now = time();
        $start = !empty($config->announcementstart) ? strtotime((string) $config->announcementstart) : false;
        $end = !empty($config->announcementend) ? strtotime((string) $config->announcementend) : false;
        if (($start && $now < $start) || ($end && $now > $end)) {
            return null;
        }
        $id = substr(sha1($text . '|' . ($config->announcementstart ?? '')), 0, 12);
        $dismissible = !empty($config->announcementdismissible ?? 1);
        // phpcs:ignore moodle.Files.MoodleInternal.MoodleInternalGlobalState
        if ($dismissible && ($_COOKIE['lyra_announce'] ?? '') === $id) {
            return null;
        }
        $context = \context_system::instance();
        $url = !empty($config->announcementlinkurl) ? \theme_lyra\local\linklist::clean_url($config->announcementlinkurl) : null;
        $style = in_array($config->announcementstyle ?? 'brand', ['info', 'brand', 'warning', 'success'], true)
            ? $config->announcementstyle : 'brand';
        $formatted = \theme_lyra\local\outputcache::format_text($text, ['para' => false]);
        return [
            'id' => $id,
            'style' => $style,
            'text' => $formatted,
            // Context for the link, so that "Learn more" is understandable on its own (WCAG 2.4.4).
            'linkcontext' => shorten_text(trim(html_to_text($formatted, 0, false)), 80),
            'hasurl' => $url !== null,
            'url' => $url,
            'linktext' => format_string(
                $config->announcementlinktext ?: get_string('announcementmore', 'theme_lyra'),
                true,
                ['context' => $context]
            ),
            'dismissible' => $dismissible,
        ];
    }

    /**
     * The "Adjust display" panel for the header.
     *
     * @return string HTML or empty string.
     */
    public function lyra_a11y_panel(): string {
        $enabled = get_config('theme_lyra', 'a11ypanel');
        if (($enabled !== false && !$enabled) || in_array($this->page->pagelayout, ['embedded', 'popup', 'print'], true)) {
            return '';
        }
        return $this->render_from_template('theme_lyra/a11y_panel', \theme_lyra\local\a11y::panel_context());
    }

    /**
     * Light and dark mode switch for the header (Moodle 5.0 to 5.2).
     *
     * @return string HTML or empty string.
     */
    public function lyra_colourmode_toggle(): string {
        $hidden = in_array($this->page->pagelayout, ['embedded', 'popup', 'print', 'maintenance'], true);
        if ($hidden || !\theme_lyra\local\a11y::colour_mode_available()) {
            return '';
        }
        $sitemode = \theme_lyra\hook_listener::dark_mode_fallback(get_config('theme_lyra'));
        $prefs = \theme_lyra\local\a11y::current();
        return $this->render_from_template('theme_lyra/colourmode_toggle', [
            'persist' => \theme_lyra\local\a11y::uses_preference() ? 'preference' : 'cookie',
            'sitemode' => $sitemode,
            'prefs' => json_encode($prefs),
            'dark' => \theme_lyra\local\a11y::colour_mode($sitemode, $prefs) === 'dark',
        ]);
    }

    /**
     * Focus mode toggle for the header.
     *
     * @return string HTML or empty string.
     */
    public function lyra_focus_toggle(): string {
        if (!self::focus_mode_available($this->page)) {
            return '';
        }
        $active = (bool) get_user_preferences('theme_lyra_focusmode', false);
        return $this->render_from_template('theme_lyra/focus_toggle', ['active' => $active]);
    }

    /**
     * Data for the mega menu, parsed with the core custom menu parser.
     *
     * Level 1 lines become triggers, level 2 lines become column headings
     * (or plain links when they have no children), level 3 lines become links.
     *
     * @return array List of top level items.
     */
    public function lyra_megamenu(): array {
        $definition = (string) get_config('theme_lyra', 'megamenu');
        if (trim($definition) === '') {
            return [];
        }
        $menu = new \core\output\custom_menu($definition, current_language());
        $items = [];
        $index = 0;
        foreach ($menu->get_children() as $top) {
            $index++;
            $columns = [];
            $loose = [];
            foreach ($top->get_children() as $second) {
                $links = [];
                foreach ($second->get_children() as $third) {
                    $links[] = $this->export_menu_link($third);
                }
                if ($links) {
                    $columns[] = ['heading' => $second->get_text(), 'links' => $links];
                } else {
                    $loose[] = $this->export_menu_link($second);
                }
            }
            if ($loose) {
                array_unshift($columns, ['heading' => '', 'links' => $loose]);
            }
            $url = $top->get_url();
            $items[] = [
                'id' => 'lyra-mega-' . $index,
                'text' => $top->get_text(),
                'url' => $url ? $url->out(false) : null,
                'haspanel' => !empty($columns),
                'columns' => $columns,
                'columncount' => min(4, max(1, count($columns))),
            ];
        }
        return $items;
    }

    /**
     * Export a custom menu node as a simple link.
     *
     * @param \core\output\custom_menu_item $node Node.
     * @return array Link data.
     */
    private function export_menu_link(\core\output\custom_menu_item $node): array {
        $url = $node->get_url();
        return [
            'text' => $node->get_text(),
            'url' => $url ? $url->out(false) : '#',
            'title' => $node->get_title(),
        ];
    }

    /**
     * Template context for the Lyra site footer.
     *
     * @return array|null Context, or null when the footer is switched off.
     */
    public function lyra_footer_context(): ?array {
        $config = get_config('theme_lyra');
        $layout = $config->footerlayout ?? 'columns';
        if ($layout === 'none' || in_array($this->page->pagelayout, ['embedded', 'popup', 'print', 'maintenance'], true)) {
            return null;
        }
        $context = \context_system::instance();
        $columns = linklist::parse_groups($config->footercolumns ?? '', $context, 4);
        $about = '';
        if (!empty($config->footerabout)) {
            $about = \theme_lyra\local\outputcache::format_text((string) $config->footerabout);
        }

        $logos = \theme_lyra\local\outputcache::footer_logos();

        $copyright = trim((string) ($config->footercopyright ?? ''));
        $sitename = format_string(get_site()->fullname, true, ['context' => $context]);
        $copyright = $copyright === '' ? '© {year} ' . $sitename : $copyright;
        $copyright = str_replace(['{year}', '{site}'], [date('Y'), $sitename], format_string($copyright, true));

        $social = linklist::parse_social($config->footersocial ?? '');
        $legal = linklist::parse_links($config->footerlegal ?? '', $context);
        $footerstyle = in_array($config->footerstyle ?? 'dark', ['dark', 'brand', 'light'], true) ? $config->footerstyle : 'dark';
        $footercustom = \theme_lyra\local\colour::normalise($config->footerbg ?? null);
        if ($footercustom) {
            $footerstyle = 'custom';
        }
        return [
            'style' => $footerstyle,
            'darkscope' => $footercustom ? \theme_lyra\local\colour::readable_on($footercustom) === '#ffffff'
                : $footerstyle !== 'light',
            'backtotop' => (bool) ($config->footerbacktotop ?? 1),
            'compact' => $layout === 'compact',
            'about' => $about,
            'hasabout' => $about !== '',
            'columns' => $columns,
            'hascolumns' => !empty($columns),
            'columncount' => max(1, count($columns)),
            'social' => $social,
            'hassocial' => !empty($social),
            'legal' => $legal,
            'haslegal' => !empty($legal),
            'logos' => $logos,
            'haslogos' => !empty($logos),
            'copyright' => $copyright,
            'langmenu' => ($config->footerlangmenu ?? 1) ? $this->lang_menu() : '',
            'sitename' => $sitename,
            'logourl' => $this->get_compact_logo_url(240, 96) ? $this->get_compact_logo_url(240, 96)->out(false) : '',
        ];
    }

    /**
     * Schema.org JSON-LD for the organisation on the front page.
     *
     * @return string Script element or empty string.
     */
    public function lyra_jsonld(): string {
        if ($this->page->pagelayout !== 'frontpage') {
            return '';
        }
        $site = get_site();
        $data = [
            '@context' => 'https://schema.org',
            '@type' => 'EducationalOrganization',
            'name' => format_string($site->fullname, true, ['context' => \context_system::instance()]),
            'url' => (new \core\url('/'))->out(false),
        ];
        $logo = $this->get_logo_url();
        if ($logo) {
            $data['logo'] = $logo->out(false);
        }
        return '<script type="application/ld+json">'
            . json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) . '</script>';
    }
}
