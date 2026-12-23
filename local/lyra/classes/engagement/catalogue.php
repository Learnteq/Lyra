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

use core_course_list_element;

/**
 * Course catalogue: search, filters (category, enrolment, course custom fields), sorting and the
 * course card and course info page data.
 *
 * Courses are read through core_course_category, which respects visibility and is cached by
 * Moodle. Access and custom field filters load their data in batches (one query per 1000 courses),
 * so the catalogue stays fast with several thousand courses.
 *
 * @package    local_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class catalogue {
    /** @var string[] Sort options. */
    public const SORTS = ['relevance', 'newest', 'name', 'startdate'];

    /** @var string[] Enrolment filters. */
    public const ACCESS = ['', 'self', 'guest', 'free', 'paid'];

    /**
     * Whether the catalogue is switched on.
     *
     * @return bool
     */
    public static function enabled(): bool {
        return config::enabled('catalogue');
    }

    /**
     * Course custom fields chosen for cards and filters.
     *
     * @return \core_customfield\field_controller[] shortname => field
     */
    public static function fields(): array {
        $wanted = array_filter(array_map('trim', explode(',', (string) config::get('cataloguefields'))));
        if (!$wanted) {
            return [];
        }
        $out = [];
        foreach (\core_course\customfield\course_handler::create()->get_fields() as $field) {
            // The catalogue is public: fields for teachers or for nobody stay out, also when they are chosen.
            $visibility = $field->get_configdata_property('visibility') ?? \core_course\customfield\course_handler::VISIBLETOALL;
            if (
                in_array($field->get('shortname'), $wanted, true)
                && $visibility == \core_course\customfield\course_handler::VISIBLETOALL
            ) {
                $out[$field->get('shortname')] = $field;
            }
        }
        return $out;
    }

    /**
     * Enrolment summary of a course.
     *
     * @param int $courseid Course.
     * @return array ['self' => bool, 'guest' => bool, 'paid' => bool, 'price' => string, 'enrolled' => bool]
     */
    public static function access(int $courseid): array {
        global $USER;
        $out = self::access_flags(enrol_get_instances($courseid, true)) + ['enrolled' => false];
        if (isloggedin() && !isguestuser()) {
            $out['enrolled'] = is_enrolled(\context_course::instance($courseid), $USER, '', true);
        }
        return $out;
    }

    /**
     * Enrolment flags of many courses with one query per 1000 courses (used by the access filter).
     *
     * @param int[] $courseids Courses.
     * @return array courseid => ['self', 'guest', 'paid', 'price']
     */
    public static function access_map(array $courseids): array {
        global $DB;
        $bycourse = array_fill_keys($courseids, []);
        $enabled = array_keys(enrol_get_plugins(true));
        foreach (array_chunk($courseids, 1000) as $chunk) {
            [$insql, $params] = $DB->get_in_or_equal($chunk, SQL_PARAMS_NAMED);
            $params['status'] = ENROL_INSTANCE_ENABLED;
            $records = $DB->get_records_select('enrol', "courseid $insql AND status = :status", $params, 'sortorder, id');
            foreach ($records as $instance) {
                if (in_array($instance->enrol, $enabled, true)) {
                    $bycourse[$instance->courseid][] = $instance;
                }
            }
        }
        return array_map([self::class, 'access_flags'], $bycourse);
    }

    /**
     * Access flags from the enabled enrolment instances of one course.
     *
     * @param \stdClass[] $instances Enrolment instances.
     * @return array ['self' => bool, 'guest' => bool, 'paid' => bool, 'price' => string]
     */
    private static function access_flags(array $instances): array {
        $out = ['self' => false, 'guest' => false, 'paid' => false, 'price' => ''];
        $now = time();
        foreach ($instances as $instance) {
            if (
                ($instance->enrolstartdate && $instance->enrolstartdate > $now)
                    || ($instance->enrolenddate && $instance->enrolenddate < $now)
            ) {
                continue;
            }
            if ($instance->enrol === 'self' && !empty($instance->customint6)) {
                $out['self'] = true;
            } else if ($instance->enrol === 'guest') {
                $out['guest'] = true;
            } else if ($instance->enrol === 'fee' && (float) $instance->cost > 0) {
                $out['paid'] = true;
                $out['price'] = format_float((float) $instance->cost, 2, true) . ' ' . $instance->currency;
            }
        }
        return $out;
    }

    /**
     * Raw custom field values of many courses, only for the given fields (used by the field filters).
     *
     * @param int[] $courseids Courses.
     * @param string[] $shortnames Field short names.
     * @return array courseid => [shortname => raw value]
     */
    public static function field_map(array $courseids, array $shortnames): array {
        $out = array_fill_keys($courseids, []);
        $handler = \core_course\customfield\course_handler::create();
        foreach (array_chunk($courseids, 1000) as $chunk) {
            foreach ($handler->get_instances_data($chunk) as $courseid => $datas) {
                foreach ($datas as $data) {
                    $shortname = $data->get_field()->get('shortname');
                    if (in_array($shortname, $shortnames, true) && $data->get_value() !== null) {
                        $out[$courseid][$shortname] = (string) $data->get_value();
                    }
                }
            }
        }
        return $out;
    }

    /**
     * Search the catalogue.
     *
     * @param array $filters q, category, access, sort, field_<shortname>
     * @return core_course_list_element[]
     */
    public static function search(array $filters): array {
        $q = trim((string) ($filters['q'] ?? ''));
        $categoryid = (int) ($filters['category'] ?? 0);
        $category = $categoryid ? \core_course_category::get($categoryid, IGNORE_MISSING) : \core_course_category::top();
        if (!$category) {
            return [];
        }
        if ($q !== '') {
            $courses = \core_course_category::search_courses(['search' => $q], ['limit' => 0]);
            if ($categoryid) {
                $allowed = array_merge([$categoryid], $category->get_all_children_ids());
                $courses = array_filter($courses, static fn($c) => in_array((int) $c->category, $allowed));
            }
        } else {
            $courses = $category->get_courses(['recursive' => true]);
        }
        $access = (string) ($filters['access'] ?? '');
        $fields = self::fields();
        $fieldfilters = [];
        foreach ($fields as $shortname => $field) {
            $value = (string) ($filters['field_' . $shortname] ?? '');
            if ($value !== '') {
                $fieldfilters[$shortname] = $value;
            }
        }
        $courses = array_filter($courses, static fn($c) => (int) $c->id !== (int) SITEID);
        $ids = array_map(static fn($c) => (int) $c->id, array_values($courses));
        $accessmap = $access !== '' ? self::access_map($ids) : [];
        $fieldmap = $fieldfilters ? self::field_map($ids, array_keys($fieldfilters)) : [];
        $result = [];
        foreach ($courses as $course) {
            if ($access !== '') {
                $info = $accessmap[(int) $course->id];
                $match = match ($access) {
                    'self' => $info['self'],
                    'guest' => $info['guest'],
                    'paid' => $info['paid'],
                    'free' => ($info['self'] || $info['guest']) && !$info['paid'],
                    default => true,
                };
                if (!$match) {
                    continue;
                }
            }
            foreach ($fieldfilters as $shortname => $value) {
                if (($fieldmap[(int) $course->id][$shortname] ?? '') !== $value) {
                    continue 2;
                }
            }
            $result[] = $course;
        }
        $sort = in_array($filters['sort'] ?? '', self::SORTS, true) ? $filters['sort'] : ($q !== '' ? 'relevance' : 'newest');
        if ($sort === 'name') {
            usort($result, static fn($a, $b) => strnatcasecmp($a->fullname, $b->fullname));
        } else if ($sort === 'startdate') {
            usort($result, static fn($a, $b) => [$b->startdate, $b->id] <=> [$a->startdate, $a->id]);
        } else if ($sort === 'newest') {
            usort($result, static fn($a, $b) => $b->id <=> $a->id);
        }
        return array_values($result);
    }

    /**
     * Custom field values of a course (only the chosen fields).
     *
     * @param int $courseid Course.
     * @return array shortname => ['name', 'value' (formatted), 'raw']
     */
    public static function field_values(int $courseid): array {
        $fields = self::fields();
        if (!$fields) {
            return [];
        }
        $out = [];
        foreach (\core_course\customfield\course_handler::create()->get_instance_data($courseid, true) as $data) {
            $shortname = $data->get_field()->get('shortname');
            if (!isset($fields[$shortname]) || $data->get_value() === null || $data->get_value() === '') {
                continue;
            }
            $out[$shortname] = [
                'name' => $data->get_field()->get_formatted_name(),
                'value' => trim(html_to_text((string) $data->export_value(), 0, false)),
                'raw' => (string) $data->get_value(),
            ];
        }
        return $out;
    }

    /**
     * Address of the course for a visitor: the info page when not enrolled.
     *
     * @param int $courseid Course.
     * @param bool $enrolled Enrolled.
     * @return string
     */
    public static function course_url(int $courseid, bool $enrolled): string {
        if (!$enrolled && self::enabled() && config::get('courseinfopage', 1)) {
            return (new \core\url('/local/lyra/course.php', ['id' => $courseid]))->out(false);
        }
        return (new \core\url('/course/view.php', ['id' => $courseid]))->out(false);
    }

    /**
     * Card data of a course.
     *
     * @param core_course_list_element $course Course.
     * @param \renderer_base $output Renderer.
     * @return array
     */
    public static function card(core_course_list_element $course, \renderer_base $output): array {
        $context = \context_course::instance($course->id);
        $image = \core_course\external\course_summary_exporter::get_course_image($course);
        $access = self::access((int) $course->id);
        $category = \core_course_category::get($course->category, IGNORE_MISSING, true);
        $summary = $course->has_summary() ? \local_lyra\local\text::excerpt(format_text(
            $course->summary,
            $course->summaryformat,
            ['context' => $context]
        ), 170) : '';
        $teachers = [];
        foreach (array_slice($course->get_course_contacts(), 0, 2) as $contact) {
            $teachers[] = $contact['username'];
        }
        $fields = [];
        foreach (self::field_values((int) $course->id) as $value) {
            $fields[] = ['name' => $value['name'], 'value' => $value['value']];
        }
        return [
            'id' => $course->id,
            'name' => $course->get_formatted_name(),
            'url' => self::course_url((int) $course->id, $access['enrolled']),
            'image' => $image ?: $output->get_generated_image_for_id($course->id),
            'category' => $category ? $category->get_formatted_name() : '',
            'summary' => $summary,
            'teachers' => implode(', ', $teachers),
            'fields' => $fields,
            'hasfields' => !empty($fields),
            'enrolled' => $access['enrolled'],
            'self' => $access['self'] && !$access['paid'],
            'guest' => $access['guest'],
            'price' => $access['price'],
            'startdate' => $course->startdate > time() ? userdate($course->startdate, get_string('strftimedate', 'langconfig'))
                : '',
            'hidden' => !$course->visible,
        ];
    }
}
