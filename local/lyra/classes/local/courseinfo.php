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
 * Public information about a course.
 *
 * @package    local_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_lyra\local;

/**
 * Public information about a course.
 */
final class courseinfo {
    /**
     * Section names and the number of their visible activities (no content), for everybody.
     *
     * @param \stdClass $course Course.
     * @return array[] ['name', 'count']
     */
    public static function outline(\stdClass $course): array {
        global $CFG;
        require_once($CFG->dirroot . '/course/lib.php');
        $outline = [];
        $modinfo = get_fast_modinfo($course, -1);
        foreach ($modinfo->get_section_info_all() as $section) {
            if (!$section->visible || $section->is_delegated() || self::hides($section->availability)) {
                continue;
            }
            $count = 0;
            foreach ($modinfo->sections[$section->section] ?? [] as $cmid) {
                $cm = $modinfo->get_cm($cmid);
                if (
                    $cm->visible && !$cm->deletioninprogress && $cm->modname !== 'subsection'
                    && !self::hides($cm->availability)
                ) {
                    $count++;
                }
            }
            if ($count === 0) {
                continue;
            }
            $outline[] = ['name' => get_section_name($course, $section), 'count' => $count];
        }
        return $outline;
    }

    /**
     * Whether a restriction hides its section or activity entirely from people who do not meet it.
     * Restrictions that show a greyed entry with the reason keep the name public.
     *
     * @param string|null $availability Restriction tree (JSON).
     * @return bool
     */
    private static function hides(?string $availability): bool {
        $tree = json_decode((string) $availability);
        if (!$tree) {
            return false;
        }
        return (isset($tree->show) && !$tree->show) || in_array(false, (array) ($tree->showc ?? []), true);
    }
}
