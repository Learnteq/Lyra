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
 * Points, levels, achievements and celebrations, derived from real Moodle data
 * (activity and course completions, badges, active days). No public leaderboard:
 * every learner sees only their own progress.
 *
 * @package    local_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class gamification {
    /** @var string Default level definition ("name|points" per line). */
    public const DEFAULT_LEVELS = "Starter|0\nExplorer|100\nAchiever|300\nExpert|700\nMentor|1500\nMaster|3000";

    /** @var string User preference that triggers a celebration on the next page. */
    public const CELEBRATE = 'local_lyra_celebrate';

    /**
     * Raw statistics of a user (cached for 15 minutes, purged on activity).
     *
     * @param int $userid User.
     * @return array
     */
    public static function stats(int $userid): array {
        global $DB;
        $cache = \cache::make('local_lyra', 'userstats');
        $stats = $cache->get($userid);
        if ($stats !== false) {
            return $stats;
        }
        $days = activity::days($userid, (int) date('Ymd', time() - 400 * DAYSECS));
        $streaks = activity::streaks($days);
        $stats = [
            'activities' => $DB->count_records_select(
                'course_modules_completion',
                'userid = ? AND completionstate IN (1, 2)',
                [$userid]
            ),
            'courses' => $DB->count_records_select('course_completions', 'userid = ? AND timecompleted IS NOT NULL', [$userid]),
            'badges' => $DB->count_records('badge_issued', ['userid' => $userid]),
            'activedays' => count($days),
            'activedays30' => count(array_filter(
                array_keys($days),
                static fn($d) => $d >= (int) date('Ymd', time() - 30 * DAYSECS)
            )),
            'streak' => $streaks['current'],
            'longeststreak' => $streaks['longest'],
        ];
        $stats['points'] = self::points($stats);
        $cache->set($userid, $stats);
        return $stats;
    }

    /**
     * Points from statistics, with the configured weights.
     *
     * @param array $stats Statistics.
     * @return int
     */
    public static function points(array $stats): int {
        return (int) ($stats['activities'] * (int) config::get('pointsactivity', 10)
            + $stats['courses'] * (int) config::get('pointscourse', 100)
            + $stats['badges'] * (int) config::get('pointsbadge', 50)
            + $stats['activedays'] * (int) config::get('pointsday', 5));
    }

    /**
     * Configured levels, sorted by threshold.
     *
     * @return array List of ['name' => string, 'points' => int]
     */
    public static function levels(): array {
        $levels = [];
        foreach (preg_split('/\R/', (string) config::get('levels', self::DEFAULT_LEVELS)) as $line) {
            $parts = array_map('trim', explode('|', $line, 2));
            if ($parts[0] !== '' && isset($parts[1]) && is_numeric($parts[1])) {
                $levels[] = ['name' => format_string($parts[0]), 'points' => max(0, (int) $parts[1])];
            }
        }
        usort($levels, static fn($a, $b) => $a['points'] <=> $b['points']);
        return $levels ?: [['name' => 'Starter', 'points' => 0]];
    }

    /**
     * Level for a number of points.
     *
     * @param int $points Points.
     * @return array number, name, points, next (name or ''), nextpoints, progress (0..100), tonext
     */
    public static function level(int $points): array {
        $levels = self::levels();
        $index = 0;
        foreach ($levels as $i => $level) {
            if ($points >= $level['points']) {
                $index = $i;
            }
        }
        $current = $levels[$index];
        $next = $levels[$index + 1] ?? null;
        $span = $next ? max(1, $next['points'] - $current['points']) : 1;
        return [
            'number' => $index + 1,
            'name' => $current['name'],
            'points' => $points,
            'hasnext' => $next !== null,
            'next' => $next['name'] ?? '',
            'nextpoints' => $next['points'] ?? $points,
            'tonext' => $next ? $next['points'] - $points : 0,
            'progress' => $next ? (int) floor(100 * ($points - $current['points']) / $span) : 100,
        ];
    }

    /**
     * Achievements with unlock state and progress.
     *
     * @param array $stats Statistics.
     * @return array List of achievements.
     */
    public static function achievements(array $stats): array {
        $definitions = [
            ['id' => 'firststeps', 'icon' => 'rocket', 'stat' => 'activities', 'target' => 1],
            ['id' => 'busy', 'icon' => 'puzzle', 'stat' => 'activities', 'target' => 25],
            ['id' => 'centurion', 'icon' => 'star', 'stat' => 'activities', 'target' => 100],
            ['id' => 'firstcourse', 'icon' => 'graduation', 'stat' => 'courses', 'target' => 1],
            ['id' => 'fivecourses', 'icon' => 'certificate', 'stat' => 'courses', 'target' => 5],
            ['id' => 'firstbadge', 'icon' => 'shield', 'stat' => 'badges', 'target' => 1],
            ['id' => 'streak7', 'icon' => 'clock', 'stat' => 'longeststreak', 'target' => 7],
            ['id' => 'streak30', 'icon' => 'heart', 'stat' => 'longeststreak', 'target' => 30],
            ['id' => 'regular', 'icon' => 'compass', 'stat' => 'activedays', 'target' => 30],
        ];
        $out = [];
        foreach ($definitions as $def) {
            $value = (int) ($stats[$def['stat']] ?? 0);
            $out[] = [
                'id' => $def['id'],
                'icon' => 'feature/' . $def['icon'],
                'title' => get_string('achievement_' . $def['id'], 'local_lyra'),
                'description' => get_string('achievement_' . $def['id'] . '_desc', 'local_lyra', $def['target']),
                'unlocked' => $value >= $def['target'],
                'progress' => min(100, (int) floor(100 * $value / $def['target'])),
                'value' => min($value, $def['target']),
                'target' => $def['target'],
            ];
        }
        return $out;
    }

    /**
     * Event observer: remember to celebrate a completed course on the next page.
     *
     * @param \core\event\course_completed $event Event.
     */
    public static function course_completed(\core\event\course_completed $event): void {
        \cache::make('local_lyra', 'userstats')->delete((int) $event->relateduserid);
        if (config::enabled('gamification') && config::get('celebrate', 1)) {
            set_user_preference(self::CELEBRATE, (int) $event->courseid, (int) $event->relateduserid);
        }
    }

    /**
     * Celebration dialog context for the current user (shown once).
     *
     * @return array|null
     */
    public static function celebration(): ?array {
        global $USER, $DB;
        if (!config::enabled('gamification') || !isloggedin() || isguestuser()) {
            return null;
        }
        $courseid = (int) get_user_preferences(self::CELEBRATE, 0);
        if (!$courseid) {
            return null;
        }
        unset_user_preference(self::CELEBRATE);
        $course = $DB->get_record('course', ['id' => $courseid], 'id, fullname');
        $completed = $DB->record_exists_select(
            'course_completions',
            'userid = ? AND course = ? AND timecompleted IS NOT NULL',
            [$USER->id, $courseid]
        );
        if (!$course || !$completed) {
            return null;
        }
        $stats = self::stats((int) $USER->id);
        return [
            'id' => 'lyra-celebrate',
            'title' => get_string('celebrate_title', 'local_lyra'),
            'content' => get_string('celebrate_text', 'local_lyra', (object) [
                'course' => format_string($course->fullname, true, ['context' => \context_course::instance($course->id)]),
                'points' => (int) config::get('pointscourse', 100),
            ]),
            'celebrate' => true,
            'level' => self::level($stats['points']),
            'buttonlabel' => get_string('celebrate_button', 'local_lyra'),
            'buttonurl' => (new \core\url('/local/lyra/profile.php'))->out(false),
        ];
    }

    /**
     * Small level chip for the navbar (core render_navbar_output callback).
     *
     * @param \renderer_base $renderer Renderer.
     * @return string
     */
    public static function navbar(\renderer_base $renderer): string {
        global $USER;
        if (!config::enabled('gamification') || !config::get('navbarchip', 1) || !isloggedin() || isguestuser()) {
            return '';
        }
        $level = self::level(self::stats((int) $USER->id)['points']);
        return $renderer->render_from_template('local_lyra/navbar_level', $level + [
            'url' => (new \core\url('/local/lyra/profile.php'))->out(false),
            'streak' => self::stats((int) $USER->id)['streak'],
        ]);
    }
}
