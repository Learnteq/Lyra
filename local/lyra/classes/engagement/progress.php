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
 * Data of the progress overview page ("Mein Lernerfolg").
 *
 * Only reads core data: enrolments, completion, gradebook course totals, badges, and the
 * optional Custom certificate plugin. Hidden grades stay hidden.
 *
 * @package    local_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class progress {
    /**
     * Whether the current user may see the overview of a user.
     *
     * @param int $userid User.
     * @return bool
     */
    public static function can_view(int $userid): bool {
        global $USER;
        if (!config::enabled('progress') || !isloggedin() || isguestuser()) {
            return false;
        }
        return $userid === (int) $USER->id || has_capability('local/lyra:viewprogress', \context_system::instance());
    }

    /**
     * Course total of a user in percent, or null when not available or hidden.
     *
     * @param int $courseid Course.
     * @param int $userid User.
     * @return int|null
     */
    public static function course_grade(int $courseid, int $userid): ?int {
        global $CFG;
        require_once($CFG->libdir . '/gradelib.php');
        $item = \grade_item::fetch_course_item($courseid);
        if (!$item || $item->is_hidden()) {
            return null;
        }
        $grade = new \grade_grade(['itemid' => $item->id, 'userid' => $userid]);
        if ($grade->finalgrade === null || $grade->is_hidden()) {
            return null;
        }
        $context = \context_course::instance($courseid);
        if (!has_capability('moodle/grade:viewall', $context) && !self::total_may_be_shown($courseid, $userid)) {
            return null;
        }
        $range = (float) $item->grademax - (float) $item->grademin;
        return $range > 0 ? (int) round(100 * ((float) $grade->finalgrade - (float) $item->grademin) / $range) : null;
    }

    /**
     * Whether a student may see the course total: the course shows its gradebook and nothing in it is hidden
     * from the student, because the total would give hidden grades away.
     *
     * @param int $courseid Course.
     * @param int $userid User.
     * @return bool
     */
    private static function total_may_be_shown(int $courseid, int $userid): bool {
        global $DB;
        if (!get_course($courseid)->showgrades) {
            return false;
        }
        if (has_capability('moodle/grade:viewhidden', \context_course::instance($courseid))) {
            return true;
        }
        $now = time();
        return !$DB->record_exists_sql(
            'SELECT 1
               FROM {grade_items} i
          LEFT JOIN {grade_grades} g ON g.itemid = i.id AND g.userid = :userid
              WHERE i.courseid = :courseid
                    AND (i.hidden = 1 OR i.hidden > :now1 OR g.hidden = 1 OR g.hidden > :now2)',
            ['userid' => $userid, 'courseid' => $courseid, 'now1' => $now, 'now2' => $now]
        );
    }

    /**
     * Enrolled courses with progress, completion, grade and last access.
     *
     * @param int $userid User.
     * @return array
     */
    public static function courses(int $userid): array {
        global $DB, $OUTPUT;
        $courses = enrol_get_all_users_courses($userid, true, 'id, fullname, shortname, enablecompletion, visible');
        $lastaccess = $DB->get_records_menu('user_lastaccess', ['userid' => $userid], '', 'courseid, timeaccess');
        $completed = $DB->get_records_select_menu(
            'course_completions',
            'userid = ? AND timecompleted IS NOT NULL',
            [$userid],
            '',
            'course, timecompleted'
        );
        $out = [];
        foreach ($courses as $course) {
            $context = \context_course::instance($course->id);
            if (!$course->visible && !has_capability('moodle/course:viewhiddencourses', $context, $userid)) {
                continue;
            }
            $percent = \core_completion\progress::get_course_progress_percentage($course, $userid);
            $image = \core_course\external\course_summary_exporter::get_course_image($course);
            $grade = config::get('progressgrades', 1) ? self::course_grade((int) $course->id, $userid) : null;
            $out[] = [
                'id' => $course->id,
                'name' => format_string($course->fullname, true, ['context' => $context]),
                'url' => (new \core\url('/course/view.php', ['id' => $course->id]))->out(false),
                'image' => $image ?: $OUTPUT->get_generated_image_for_id($course->id),
                'hasprogress' => $percent !== null,
                'progress' => $percent !== null ? (int) floor($percent) : 0,
                'completed' => isset($completed[$course->id]),
                'completeddate' => isset($completed[$course->id])
                    ? userdate($completed[$course->id], get_string('strftimedate', 'langconfig')) : '',
                'hasgrade' => $grade !== null,
                'grade' => $grade,
                'lastaccess' => isset($lastaccess[$course->id])
                    ? userdate($lastaccess[$course->id], get_string('strftimedatefullshort', 'langconfig')) : '',
                'sortkey' => $lastaccess[$course->id] ?? 0,
            ];
        }
        usort($out, static fn($a, $b) => [$a['completed'], -$a['sortkey']] <=> [$b['completed'], -$b['sortkey']]);
        return $out;
    }

    /**
     * Latest completed activities.
     *
     * @param int $userid User.
     * @param int $limit Limit.
     * @return array
     */
    public static function recent(int $userid, int $limit = 8): array {
        global $DB;
        $records = $DB->get_records_sql("SELECT cmc.id, cmc.coursemoduleid, cmc.timemodified, cm.course
              FROM {course_modules_completion} cmc
              JOIN {course_modules} cm ON cm.id = cmc.coursemoduleid
             WHERE cmc.userid = :userid AND cmc.completionstate IN (1, 2) AND cm.deletioninprogress = 0
          ORDER BY cmc.timemodified DESC", ['userid' => $userid], 0, $limit * 2);
        $out = [];
        foreach ($records as $record) {
            try {
                $cm = get_fast_modinfo($record->course, $userid)->get_cm($record->coursemoduleid);
            } catch (\moodle_exception $e) {
                continue;
            }
            if (!$cm->uservisible) {
                continue;
            }
            $out[] = [
                'name' => $cm->get_formatted_name(),
                'url' => $cm->url ? $cm->url->out(false) : '',
                'icon' => $cm->get_icon_url()->out(false),
                'course' => format_string($cm->get_course()->fullname),
                'date' => userdate($record->timemodified, get_string('strftimedatefullshort', 'langconfig')),
            ];
            if (count($out) >= $limit) {
                break;
            }
        }
        return $out;
    }

    /**
     * Earned badges (others see public badges only).
     *
     * @param int $userid User.
     * @return array
     */
    public static function badges(int $userid): array {
        global $CFG, $USER;
        if (empty($CFG->enablebadges)) {
            return [];
        }
        require_once($CFG->libdir . '/badgeslib.php');
        $out = [];
        foreach (badges_get_user_badges($userid, 0, 0, 12, '', $userid !== (int) $USER->id) as $badge) {
            $context = $badge->type == BADGE_TYPE_SITE ? \context_system::instance() : \context_course::instance($badge->courseid);
            $out[] = [
                'name' => format_string($badge->name),
                'image' => \core\url::make_pluginfile_url($context->id, 'badges', 'badgeimage', $badge->id, '/', 'f3')->out(false),
                'url' => (new \core\url('/badges/badge.php', ['hash' => $badge->uniquehash]))->out(false),
                'date' => userdate($badge->dateissued, get_string('strftimedate', 'langconfig')),
            ];
        }
        return $out;
    }

    /**
     * Issued certificates of the optional Custom certificate plugin (mod_customcert).
     *
     * @param int $userid User.
     * @return array
     */
    public static function certificates(int $userid): array {
        global $DB;
        if (
            !\core_component::get_component_directory('mod_customcert')
                || !$DB->get_manager()->table_exists('customcert_issues')
        ) {
            return [];
        }
        $records = $DB->get_records_sql("SELECT ci.id, ci.timecreated, c.name, c.course
              FROM {customcert_issues} ci JOIN {customcert} c ON c.id = ci.customcertid
             WHERE ci.userid = ? ORDER BY ci.timecreated DESC", [$userid], 0, 12);
        return array_values(array_map(static fn($r) => [
            'name' => format_string($r->name),
            'course' => format_string(get_course($r->course)->fullname),
            'date' => userdate($r->timecreated, get_string('strftimedate', 'langconfig')),
        ], $records));
    }

    /**
     * SVG ring geometry for a percentage.
     *
     * @param int $percent 0..100.
     * @param int $radius Radius.
     * @return array circumference and dash offset
     */
    public static function ring(int $percent, int $radius = 52): array {
        $circumference = 2 * M_PI * $radius;
        return [
            'radius' => $radius,
            'circumference' => round($circumference, 2),
            'offset' => round($circumference * (1 - max(0, min(100, $percent)) / 100), 2),
        ];
    }

    /**
     * Full context of the overview page.
     *
     * @param \stdClass $user User.
     * @param \renderer_base $output Renderer.
     * @return array
     */
    public static function page_context(\stdClass $user, \renderer_base $output): array {
        global $USER;
        $userid = (int) $user->id;
        $stats = gamification::stats($userid);
        $courses = self::courses($userid);
        $gamify = config::enabled('gamification');
        $level = gamification::level($stats['points']);
        $days = activity::days($userid, (int) date('Ymd', time() - 190 * DAYSECS));
        $completedcourses = count(array_filter($courses, static fn($c) => $c['completed']));
        $withprogress = array_filter($courses, static fn($c) => $c['hasprogress']);
        $avg = $withprogress ? (int) round(array_sum(array_column($withprogress, 'progress')) / count($withprogress)) : 0;
        $badges = self::badges($userid);
        $recent = self::recent($userid);
        $achievements = $gamify ? gamification::achievements($stats) : [];
        $certificates = self::certificates($userid);
        $kpis = [
            ['label' => get_string('kpi_courses', 'local_lyra'), 'value' => count($courses), 'icon' => 'feature/book'],
            ['label' => get_string('kpi_completedcourses', 'local_lyra'), 'value' => $completedcourses,
                'icon' => 'feature/graduation'],
            ['label' => get_string('kpi_activities', 'local_lyra'), 'value' => $stats['activities'], 'icon' => 'feature/puzzle'],
            ['label' => get_string('kpi_badges', 'local_lyra'), 'value' => $stats['badges'], 'icon' => 'feature/shield'],
            ['label' => get_string('kpi_activedays30', 'local_lyra'), 'value' => $stats['activedays30'], 'icon' => 'feature/chart'],
            ['label' => get_string('kpi_streak', 'local_lyra'), 'value' => $stats['streak'], 'icon' => 'feature/clock',
                'hint' => get_string('kpi_longeststreak', 'local_lyra', $stats['longeststreak'])],
        ];
        return [
            'fullname' => fullname($user),
            'picture' => $output->user_picture($user, ['size' => 120, 'link' => false, 'alttext' => false,
                'class' => 'userpicture lyra-profile__avatar']),
            'isown' => $userid === (int) $USER->id,
            'membersince' => $user->firstaccess ? userdate($user->firstaccess, get_string('strftimedate', 'langconfig')) : '',
            'lastaccess' => $user->lastaccess ? userdate($user->lastaccess, get_string('strftimedatefullshort', 'langconfig')) : '',
            'profileurl' => (new \core\url('/user/profile.php', ['id' => $userid]))->out(false),
            'gamification' => $gamify,
            'level' => $level,
            'ring' => self::ring($gamify ? $level['progress'] : $avg),
            'ringvalue' => $gamify ? $level['progress'] : $avg,
            'avgprogress' => $avg,
            'kpis' => $kpis,
            'heatmap' => activity::heatmap($days, 26),
            'activedays' => count($days),
            'courses' => $courses,
            'hascourses' => !empty($courses),
            'achievements' => $achievements,
            'unlocked' => count(array_filter($achievements, static fn($a) => $a['unlocked'])),
            'achievementcount' => count($achievements),
            'recent' => $recent,
            'hasrecent' => !empty($recent),
            'badges' => $badges,
            'hasbadges' => !empty($badges),
            'certificates' => $certificates,
            'hascertificates' => !empty($certificates),
        ];
    }
}
