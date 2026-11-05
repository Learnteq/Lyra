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

namespace theme_lyra\local;

/**
 * Small usability helpers ("perks"). Each one has its own switch in the theme settings.
 *
 * - password: show/hide button on password fields,
 * - capslock: warning when caps lock is on while typing a password,
 * - palette: quick navigation dialog (Ctrl+K or the header button) with own courses and key pages,
 * - greeting: personal greeting on the dashboard,
 * - readingprogress: thin progress bar on activity and resource pages,
 * - externallinks: icon and screen reader hint on links to other sites in the content,
 * - headinglinks: copy a link to a heading in long pages and books.
 *
 * @package    theme_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class perks {
    /** @var array<string, int> Perk => default. */
    public const DEFAULTS = [
        'password' => 1,
        'capslock' => 1,
        'palette' => 1,
        'greeting' => 1,
        'readingprogress' => 0,
        'externallinks' => 1,
        'headinglinks' => 0,
    ];

    /**
     * Whether a perk is switched on.
     *
     * @param string $perk Perk.
     * @return bool
     */
    public static function enabled(string $perk): bool {
        $value = get_config('theme_lyra', 'perk' . $perk);
        return $value === false ? (bool) (self::DEFAULTS[$perk] ?? 0) : (bool) $value;
    }

    /**
     * Perks active on the current page (passed to theme_lyra/perks).
     *
     * @param \moodle_page $page Page.
     * @return array<string, bool>
     */
    public static function for_page(\moodle_page $page): array {
        $loggedin = isloggedin() && !isguestuser();
        $active = [];
        foreach (array_keys(self::DEFAULTS) as $perk) {
            $active[$perk] = self::enabled($perk);
        }
        $active['palette'] = $active['palette'] && $loggedin && $page->pagelayout !== 'login';
        $active['greeting'] = false;
        $active['readingprogress'] = $active['readingprogress'] && $page->pagelayout === 'incourse';
        $active['headinglinks'] = $active['headinglinks'] && in_array($page->pagelayout, ['incourse', 'standard'], true);
        return $active;
    }

    /**
     * Load the JavaScript for the active perks.
     *
     * @param \moodle_page $page Page.
     */
    public static function require_js(\moodle_page $page): void {
        $active = array_filter(self::for_page($page));
        if ($active) {
            $page->requires->js_call_amd('theme_lyra/perks', 'init', [$active, !empty($active['palette'])
                ? self::palette_links() : []]);
        }
    }

    /**
     * Links of the quick navigation (besides the courses, which are loaded on demand).
     *
     * @return array[] ['text', 'url', 'group']
     */
    public static function palette_links(): array {
        global $CFG, $USER;
        $links = [];
        $add = static function (string $text, \core\url $url) use (&$links): void {
            $links[] = ['text' => $text, 'url' => $url->out(false)];
        };
        $add(get_string('myhome'), new \core\url('/my/'));
        $add(get_string('mycourses'), new \core\url('/my/courses.php'));
        $add(get_string('calendar', 'calendar'), new \core\url('/calendar/view.php', ['view' => 'month']));
        $add(get_string('grades'), new \core\url('/grade/report/overview/index.php'));
        $add(get_string('messages', 'message'), new \core\url('/message/index.php'));
        $add(get_string('profile'), new \core\url('/user/profile.php'));
        $add(get_string('preferences'), new \core\url('/user/preferences.php'));
        if (!empty($CFG->enablebadges)) {
            $add(get_string('badges', 'badges'), new \core\url('/badges/mybadges.php'));
        }
        if (class_exists('\\local_lyra\\engagement\\progress') && \local_lyra\engagement\progress::can_view((int) $USER->id)) {
            $add(get_string('progress_title', 'local_lyra'), new \core\url('/local/lyra/profile.php'));
        }
        if (class_exists('\\local_lyra\\engagement\\config') && \local_lyra\engagement\config::enabled('events')) {
            $add(get_string('events', 'local_lyra'), new \core\url('/local/lyra/events.php'));
        }
        if (has_capability('moodle/site:config', \context_system::instance())) {
            $add(get_string('administrationsite'), new \core\url('/admin/search.php'));
        }
        $context = \context_system::instance();
        foreach (preg_split('/\R/', (string) get_config('theme_lyra', 'palettelinks')) as $line) {
            $link = linklist::parse_link($line, $context);
            if ($link && $link['url']) {
                $links[] = ['text' => $link['text'], 'url' => $link['url']];
            }
        }
        return $links;
    }

    /**
     * Greeting on the dashboard, depending on the time of day in the user's time zone.
     *
     * @param \moodle_page $page Page.
     * @return array|null ['text' => string, 'date' => string]
     */
    public static function greeting(\moodle_page $page): ?array {
        global $USER;
        if (!self::enabled('greeting') || $page->pagelayout !== 'mydashboard' || !isloggedin() || isguestuser()) {
            return null;
        }
        $hour = (int) userdate(time(), '%H', 99, false, false);
        $part = $hour < 5 ? 'evening' : ($hour < 11 ? 'morning' : ($hour < 18 ? 'day' : 'evening'));
        return [
            'text' => get_string('greeting_' . $part, 'theme_lyra', format_string($USER->firstname)),
            'date' => userdate(time(), get_string('strftimedaydate', 'langconfig')),
        ];
    }
}
