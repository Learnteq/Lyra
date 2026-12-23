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
 * Active learning days: recorded from course visits, completions and logins.
 *
 * One row per user and day keeps the data small; it feeds the learning streak and the
 * activity heatmap. Rows older than 400 days are removed by a scheduled task.
 *
 * @package    local_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class activity {
    /**
     * Event observer: record an active day for the user concerned.
     *
     * @param \core\event\base $event Event.
     */
    public static function record(\core\event\base $event): void {
        global $SESSION, $USER;
        if (!config::enabled('gamification') && !config::enabled('progress')) {
            return;
        }
        // A teacher, the cron or "log in as" acting for somebody is no active day of that person.
        $userid = (int) $event->userid;
        $other = $event->relateduserid && (int) $event->relateduserid !== $userid;
        if ($userid <= 0 || isguestuser($userid) || $other || \core\session\manager::is_loggedinas()) {
            return;
        }
        $day = self::day($event->timecreated);
        // Write at most once per session and day for the current user.
        if ($userid === (int) $USER->id && ($SESSION->lyra_activeday ?? 0) === $day) {
            return;
        }
        self::add($userid, $day);
        if ($userid === (int) $USER->id) {
            $SESSION->lyra_activeday = $day;
        }
        \cache::make('local_lyra', 'userstats')->delete($userid);
    }

    /**
     * Store an active day.
     *
     * @param int $userid User.
     * @param int $day YYYYMMDD.
     */
    public static function add(int $userid, int $day): void {
        global $DB;
        $record = $DB->get_record('local_lyra_activity', ['userid' => $userid, 'day' => $day]);
        if ($record) {
            $DB->set_field('local_lyra_activity', 'hits', $record->hits + 1, ['id' => $record->id]);
            return;
        }
        try {
            $DB->insert_record('local_lyra_activity', (object) ['userid' => $userid, 'day' => $day, 'hits' => 1]);
        } catch (\dml_write_exception $e) {
            // Inserted concurrently by another request: nothing to do.
            return;
        }
    }

    /**
     * Day key in the current user's time zone.
     *
     * @param int|null $time Timestamp.
     * @return int YYYYMMDD
     */
    public static function day(?int $time = null): int {
        return (int) userdate($time ?? time(), '%Y%m%d', 99, false, false);
    }

    /**
     * Active days of a user since a day.
     *
     * @param int $userid User.
     * @param int $fromday YYYYMMDD.
     * @return array<int, int> day => hits
     */
    public static function days(int $userid, int $fromday = 0): array {
        global $DB;
        return array_map('intval', $DB->get_records_select_menu(
            'local_lyra_activity',
            'userid = ? AND day >= ?',
            [$userid, $fromday],
            'day ASC',
            'day, hits'
        ));
    }

    /**
     * Current and longest streak of consecutive active days.
     *
     * The current streak is still alive when the last active day was today or yesterday.
     *
     * @param array $days day => hits (any order).
     * @param int|null $today YYYYMMDD (for tests).
     * @return array{current: int, longest: int}
     */
    public static function streaks(array $days, ?int $today = null): array {
        $dates = array_map(
            static fn(int $d): int => (int) floor(strtotime(sprintf('%08d', $d) . ' 12:00 UTC') / 86400),
            array_keys($days)
        );
        sort($dates);
        $longest = 0;
        $run = 0;
        $previous = null;
        foreach ($dates as $date) {
            $run = ($previous !== null && $date === $previous + 1) ? $run + 1 : 1;
            $longest = max($longest, $run);
            $previous = $date;
        }
        $todaynum = (int) floor(strtotime(sprintf('%08d', $today ?? self::day()) . ' 12:00 UTC') / 86400);
        $current = ($previous !== null && $previous >= $todaynum - 1) ? $run : 0;
        return ['current' => $current, 'longest' => $longest];
    }

    /**
     * Heatmap data: weeks as columns (Monday first), with intensity levels 0..4.
     *
     * @param array $days day => hits.
     * @param int $weeks Number of weeks.
     * @param int|null $today Timestamp for tests.
     * @return array List of weeks, each a list of 7 cells.
     */
    public static function heatmap(array $days, int $weeks = 26, ?int $today = null): array {
        $today = $today ?? time();
        $weekday = (int) userdate($today, '%u', 99, false, false);
        $start = $today - (($weeks - 1) * 7 + $weekday - 1) * DAYSECS;
        $max = max(1, ...array_values($days ?: [1]));
        $grid = [];
        for ($w = 0; $w < $weeks; $w++) {
            $cells = [];
            for ($d = 0; $d < 7; $d++) {
                $time = $start + ($w * 7 + $d) * DAYSECS;
                $key = self::day($time);
                $hits = $days[$key] ?? 0;
                $cells[] = [
                    'x' => $w * 14,
                    'y' => $d * 14,
                    'level' => $time > $today ? -1 : ($hits ? min(4, 1 + (int) floor(3 * $hits / $max)) : 0),
                    'label' => userdate($time, get_string('strftimedaydate', 'langconfig')) . ': ' . $hits,
                    'future' => $time > $today,
                ];
            }
            $grid[] = ['cells' => $cells];
        }
        return $grid;
    }
}
