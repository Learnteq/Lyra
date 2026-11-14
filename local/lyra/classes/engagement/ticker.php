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
 * News ticker with separate messages for visitors (guests) and logged in users, optionally
 * filled with the latest site announcements. The ticker can be paused (WCAG 2.2.2) and is
 * static for people who prefer reduced motion.
 *
 * @package    local_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class ticker {
    /**
     * Items for the current visitor.
     *
     * @return array List of ['text', 'url', 'date']
     */
    public static function items(): array {
        $internal = isloggedin() && !isguestuser();
        $context = \context_system::instance();
        $items = [];
        foreach (preg_split('/\R/', (string) config::get($internal ? 'tickerinternal' : 'tickerguests')) as $line) {
            $parts = array_map('trim', explode('|', $line, 2));
            if ($parts[0] === '' || str_starts_with($parts[0], '//')) {
                continue;
            }
            $url = isset($parts[1]) ? (\local_lyra\local\schema::clean_url($parts[1]) ?? '') : '';
            $items[] = [
                'text' => format_string($parts[0], true, ['context' => $context]),
                'url' => $url !== '' ? \local_lyra\local\schema::resolve_url($url) : '',
                'date' => '',
            ];
        }
        $source = config::get('tickersitenews', 'none');
        if ($source === 'all' || ($source === 'internal' && $internal) || ($source === 'guests' && !$internal)) {
            $items = array_merge($items, self::site_news());
        }
        return array_slice($items, 0, (int) config::get('tickermax', 8));
    }

    /**
     * Latest discussions of the site announcements forum the visitor may read.
     *
     * @return array
     */
    public static function site_news(): array {
        global $DB;
        $forum = $DB->get_record('forum', ['course' => SITEID, 'type' => 'news'], 'id', IGNORE_MULTIPLE);
        if (!$forum) {
            return [];
        }
        $cm = get_coursemodule_from_instance('forum', $forum->id, SITEID, false, IGNORE_MISSING);
        if (!$cm || !$cm->visible || !has_capability('mod/forum:viewdiscussion', \context_module::instance($cm->id))) {
            return [];
        }
        $now = time();
        $discussions = $DB->get_records_select(
            'forum_discussions',
            'forum = :forum AND (timestart = 0 OR timestart <= :now1) AND (timeend = 0 OR timeend > :now2)',
            ['forum' => $forum->id, 'now1' => $now, 'now2' => $now],
            'timemodified DESC',
            'id, name, timemodified',
            0,
            5
        );
        $out = [];
        foreach ($discussions as $discussion) {
            $out[] = [
                'text' => format_string($discussion->name),
                'url' => (new \core\url('/mod/forum/discuss.php', ['d' => $discussion->id]))->out(false),
                'date' => userdate($discussion->timemodified, get_string('strftimedateshort', 'langconfig')),
            ];
        }
        return $out;
    }

    /** @var string Cookie that remembers a closed ticker (only a checksum of the messages). */
    public const CLOSED_COOKIE = 'lyra_ticker_closed';

    /**
     * Checksum of the messages: a closed ticker shows again as soon as they change.
     *
     * @param array $items Messages.
     * @return string
     */
    public static function key(array $items): string {
        return substr(sha1(json_encode($items)), 0, 12);
    }

    /**
     * Template context, or null when the ticker is off or empty.
     *
     * People can close the ticker (setting tickerclose); a cookie keeps it closed until the
     * messages change. The server leaves it out, so it does not flash on the next page.
     *
     * @return array|null
     */
    public static function context(): ?array {
        global $PAGE;
        $skip = ['embedded', 'popup', 'print', 'maintenance', 'secure'];
        if (!config::enabled('ticker') || in_array($PAGE->pagelayout, $skip, true)) {
            return null;
        }
        $items = self::items();
        if (!$items) {
            return null;
        }
        $closable = (bool) config::get('tickerclose', 1);
        $key = self::key($items);
        // phpcs:ignore moodle.Files.MoodleInternal.MoodleInternalGlobalState
        if ($closable && ($_COOKIE[self::CLOSED_COOKIE] ?? '') === $key) {
            return null;
        }
        $speeds = ['slow' => 9, 'normal' => 6, 'fast' => 4];
        $speed = $speeds[config::get('tickerspeed', 'normal')] ?? 6;
        return [
            'label' => format_string((string) config::get('tickerlabel', get_string('ticker_defaultlabel', 'local_lyra'))),
            'items' => $items,
            'style' => in_array(config::get('tickerstyle', 'brand'), ['brand', 'subtle', 'dark'], true)
                ? config::get('tickerstyle', 'brand') : 'brand',
            'duration' => max(12, count($items) * $speed),
            'closable' => $closable,
            'key' => $key,
        ];
    }
}
