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

namespace local_lyra\engagement;

/**
 * Pop-up messages: before login (login page), for logged in users, and course welcome texts.
 *
 * Pop-ups are native <dialog> elements (keyboard and screen reader friendly). How often a
 * pop-up appears is configurable: once, once per session, once per day or on every visit.
 * Logged in users are tracked with user preferences, visitors with a first party cookie.
 *
 * @package    local_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class popups {
    /** @var string[] Frequencies. */
    public const FREQUENCIES = ['once', 'session', 'daily', 'always'];

    /**
     * Whether a pop-up with a given key and revision should be shown, and remember it.
     *
     * @param string $key Unique key (also used for the preference and the cookie).
     * @param string $revision Content revision (a changed text is shown again).
     * @param string $frequency One of FREQUENCIES.
     * @return bool
     */
    public static function due(string $key, string $revision, string $frequency): bool {
        global $SESSION;
        if ($frequency === 'always') {
            return true;
        }
        $sessionkey = 'lyra_popup_' . $key;
        if ($frequency === 'session') {
            if (($SESSION->$sessionkey ?? '') === $revision) {
                return false;
            }
            $SESSION->$sessionkey = $revision;
            return true;
        }
        if (isloggedin() && !isguestuser()) {
            $stored = (string) get_user_preferences('local_lyra_popup_' . $key, '');
            [$seenrevision, $seentime] = array_pad(explode(':', $stored, 2), 2, 0);
            if ($seenrevision === $revision && ($frequency === 'once' || time() - (int) $seentime < DAYSECS)) {
                return false;
            }
            set_user_preference('local_lyra_popup_' . $key, $revision . ':' . time());
            return true;
        }
        // Visitors: the cookie is written by local_lyra/popup when the dialog is shown.
        // phpcs:ignore moodle.Files.MoodleInternal.MoodleInternalGlobalState
        $cookie = (string) ($_COOKIE['lyra_popup_' . $key] ?? '');
        [$seenrevision, $seentime] = array_pad(explode(':', $cookie, 2), 2, 0);
        return !($seenrevision === $revision && ($frequency === 'once' || time() - (int) $seentime < DAYSECS));
    }

    /**
     * Build a dialog context.
     *
     * @param string $key Key.
     * @param string $revision Revision.
     * @param string $title Title (plain).
     * @param string $content Content (HTML, cleaned).
     * @param string $buttonlabel Optional button label.
     * @param string $buttonurl Optional button URL.
     * @return array
     */
    public static function dialog(
        string $key,
        string $revision,
        string $title,
        string $content,
        string $buttonlabel = '',
        string $buttonurl = ''
    ): array {
        return [
            'id' => 'lyra-popup-' . $key,
            'key' => $key,
            'revision' => $revision,
            'title' => $title,
            'content' => $content,
            'hasbutton' => $buttonlabel !== '' && $buttonurl !== '',
            'buttonlabel' => $buttonlabel,
            'buttonurl' => $buttonurl,
            'cookie' => !isloggedin() || isguestuser(),
        ];
    }

    /**
     * Configured site pop-up ("login" before login, "site" after login) if due.
     *
     * @param string $which login or site.
     * @return array|null
     */
    public static function configured(string $which): ?array {
        global $PAGE;
        $feature = $which . 'popup';
        if (!config::enabled($feature) || !config::in_window($feature)) {
            return null;
        }
        $loggedin = isloggedin() && !isguestuser();
        if ($which === 'login' && ($loggedin || !($PAGE->pagetype === 'login-index' || \local_lyra\api::is_frontpage($PAGE)))) {
            return null;
        }
        if ($which === 'site') {
            if (!$loggedin) {
                return null;
            }
            $where = config::get('sitepopuppages', 'dashboard');
            if ($where === 'dashboard' && !($PAGE->pagetype === 'my-index' || \local_lyra\api::is_frontpage($PAGE))) {
                return null;
            }
        }
        $title = trim((string) config::get($feature . 'title'));
        $content = trim((string) config::get($feature . 'content'));
        if ($title === '' && $content === '') {
            return null;
        }
        $revision = substr(sha1($title . $content), 0, 10);
        if (!self::due($which, $revision, (string) config::get($feature . 'frequency', 'once'))) {
            return null;
        }
        $context = \context_system::instance();
        $url = \local_lyra\local\schema::clean_url((string) config::get($feature . 'buttonurl')) ?? '';
        return self::dialog(
            $which,
            $revision,
            format_string($title, true, ['context' => $context]),
            format_text($content, FORMAT_HTML, ['context' => $context]),
            format_string((string) config::get($feature . 'buttonlabel'), true, ['context' => $context]),
            $url !== '' ? \local_lyra\local\schema::resolve_url($url) : ''
        );
    }

    /**
     * Welcome text of a course: course specific text or the site default, with placeholders.
     *
     * @param \stdClass $course Course.
     * @return array|null ['title', 'content', 'frequency', 'revision'] or null when switched off.
     */
    public static function welcome_text(\stdClass $course): ?array {
        global $DB, $USER;
        $record = $DB->get_record('local_lyra_welcome', ['courseid' => $course->id]);
        if ($record && !$record->enabled) {
            return null;
        }
        $context = \context_course::instance($course->id);
        if ($record && trim((string) $record->content) !== '') {
            $title = (string) $record->title;
            $content = format_text($record->content, $record->contentformat, ['context' => $context]);
            $frequency = $record->frequency;
            $revision = 'c' . $record->revision;
        } else {
            if (!config::get('coursewelcomedefault', 1)) {
                return null;
            }
            $title = (string) config::get('coursewelcometitle', get_string('coursewelcome_defaulttitle', 'local_lyra'));
            $content = format_text((string) config::get(
                'coursewelcomecontent',
                get_string('coursewelcome_defaultcontent', 'local_lyra')
            ), FORMAT_HTML, ['context' => $context]);
            $frequency = (string) config::get('coursewelcomefrequency', 'once');
            $revision = 's' . substr(sha1($title . $content), 0, 8);
        }
        $replace = [
            '{coursename}' => format_string($course->fullname, true, ['context' => $context]),
            '{firstname}' => s($USER->firstname ?? ''),
            '{fullname}' => s(fullname($USER)),
        ];
        return [
            'title' => strtr(format_string($title, true, ['context' => $context]), $replace),
            'content' => strtr($content, $replace),
            'frequency' => in_array($frequency, self::FREQUENCIES, true) ? $frequency : 'once',
            'revision' => $revision,
        ];
    }

    /**
     * Course welcome pop-up on the course page, if due.
     *
     * @return array|null
     */
    public static function course_welcome(): ?array {
        global $PAGE;
        if (
            !config::enabled('coursewelcome') || $PAGE->pagelayout !== 'course' || (int) $PAGE->course->id === (int) SITEID
                || !str_starts_with($PAGE->pagetype, 'course-view') || !isloggedin() || isguestuser()
        ) {
            return null;
        }
        $context = \context_course::instance($PAGE->course->id);
        if (config::get('coursewelcomeaudience', 'learners') === 'learners' && has_capability('moodle/course:update', $context)) {
            return null;
        }
        $text = self::welcome_text($PAGE->course);
        if (!$text || !self::due('course' . $PAGE->course->id, $text['revision'], $text['frequency'])) {
            return null;
        }
        return self::dialog('course' . $PAGE->course->id, $text['revision'], $text['title'], $text['content']);
    }
}
