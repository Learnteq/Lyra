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

namespace local_lyra\local\section;

/**
 * Courses from the site: newest, alphabetical, from a category, hand picked or own courses.
 *
 * @package    local_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class coursegrid extends base {
    /**
     * Section type.
     *
     * @return string
     */
    public static function get_type(): string {
        return 'coursegrid';
    }

    /**
     * The "enrolled" source is personal and therefore never cached.
     *
     * @return string
     */
    public function get_cache_scope(): string {
        return $this->settings['source'] === 'enrolled' ? self::CACHE_NONE : self::CACHE_SITE;
    }

    /**
     * Which hidden courses somebody sees depends on their roles in single courses and categories, so every
     * logged in user has an own entry. Visitors and guests share one.
     *
     * @return array
     */
    public function get_cache_key_parts(): array {
        global $USER;
        $userid = isloggedin() && !isguestuser() ? (int) $USER->id : 0;
        return [$userid, has_capability('moodle/course:viewhiddencourses', \context_system::instance()) ? 'h' : 'v'];
    }

    /**
     * Courses to show, already filtered for the current user.
     *
     * @return \core_course_list_element[]
     */
    public function get_courses(): array {
        global $DB;
        $limit = (int) $this->settings['limit'];
        switch ($this->settings['source']) {
            case 'selected':
                $ids = $this->settings['courseids'];
                if (!$ids) {
                    return [];
                }
                $records = $DB->get_records_list('course', 'id', $ids);
                $courses = [];
                foreach ($ids as $id) {
                    if (isset($records[$id]) && $id != SITEID && \core_course_category::can_view_course_info($records[$id])) {
                        $courses[] = new \core_course_list_element($records[$id]);
                    }
                }
                return array_slice($courses, 0, $limit);
            case 'enrolled':
                if (!isloggedin() || isguestuser()) {
                    return [];
                }
                $courses = [];
                foreach (enrol_get_my_courses('*', 'timeaccess DESC', $limit) as $course) {
                    $courses[] = new \core_course_list_element($course);
                }
                return $courses;
            case 'category':
                $category = \core_course_category::get($this->settings['categoryid'], IGNORE_MISSING);
                break;
            default:
                $category = \core_course_category::top();
        }
        if (!$category) {
            return [];
        }
        $sort = $this->settings['source'] === 'alphabetical' ? ['fullname' => 1] : ['id' => -1];
        return array_values($category->get_courses(['recursive' => true, 'sort' => $sort, 'limit' => $limit]));
    }

    /**
     * Template context.
     *
     * @param \renderer_base $output Renderer.
     * @return array
     */
    public function export_for_template(\renderer_base $output): array {
        global $OUTPUT;
        $items = [];
        foreach ($this->get_courses() as $course) {
            $context = \context_course::instance($course->id);
            $image = \core_course\external\course_summary_exporter::get_course_image($course);
            $summary = '';
            if ($this->settings['showsummary'] && $course->has_summary()) {
                $summary = \local_lyra\local\text::excerpt(
                    format_text($course->summary, $course->summaryformat, ['context' => $context]),
                    160
                );
            }
            $category = $this->settings['showcategory']
                ? \core_course_category::get($course->category, IGNORE_MISSING, true) : null;
            $teachers = [];
            if ($this->settings['showteachers']) {
                foreach (array_slice($course->get_course_contacts(), 0, 2) as $contact) {
                    $teachers[] = $contact['username'];
                }
            }
            $items[] = [
                'id' => $course->id,
                'name' => $course->get_formatted_name(),
                'url' => (new \core\url('/course/view.php', ['id' => $course->id]))->out(false),
                'image' => $image ?: $OUTPUT->get_generated_image_for_id($course->id),
                'hasimage' => (bool) $image,
                'summary' => $summary,
                'category' => $category ? $category->get_formatted_name() : '',
                'teachers' => implode(', ', $teachers),
                'hidden' => !$course->visible,
            ];
        }
        return $this->header_context() + [
            'courses' => $items,
            'hascourses' => !empty($items),
            'columns' => $this->settings['columns'],
            'carousel' => $this->variant === 'carousel',
            'button' => $this->button('buttonlabel', 'buttonurl'),
        ];
    }
}
