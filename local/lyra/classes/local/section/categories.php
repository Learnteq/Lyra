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
 * Course categories as tiles or list.
 *
 * @package    local_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class categories extends base {
    /**
     * Section type.
     *
     * @return string
     */
    public static function get_type(): string {
        return 'categories';
    }

    /**
     * Which hidden categories somebody sees depends on their roles in single categories, so every logged
     * in user has an own entry. Visitors and guests share one.
     *
     * @return array
     */
    public function get_cache_key_parts(): array {
        global $USER;
        $userid = isloggedin() && !isguestuser() ? (int) $USER->id : 0;
        return [$userid, has_capability('moodle/category:viewhiddencategories', \context_system::instance()) ? 'h' : 'v'];
    }

    /**
     * Template context.
     *
     * @param \renderer_base $output Renderer.
     * @return array
     */
    public function export_for_template(\renderer_base $output): array {
        $parent = \core_course_category::get($this->settings['parentid'], IGNORE_MISSING);
        $items = [];
        if ($parent) {
            $index = 0;
            foreach ($parent->get_children(['limit' => (int) $this->settings['limit']]) as $category) {
                $name = $category->get_formatted_name();
                $count = $this->settings['showcount'] ? $category->get_courses_count(['recursive' => true]) : null;
                $description = '';
                if ($this->settings['showdescription'] && $category->description) {
                    $description = shorten_text(html_to_text(format_text(
                        $category->description,
                        $category->descriptionformat,
                        ['context' => $category->get_context()]
                    ), 0, false), 140);
                }
                $items[] = [
                    'name' => $name,
                    'initial' => \core_text::strtoupper(\core_text::substr(trim(strip_tags($name)), 0, 1)),
                    'url' => $category->get_view_link()->out(false),
                    'hascount' => $count !== null,
                    'count' => $count,
                    'description' => $description,
                    'tone' => $index++ % 4,
                ];
            }
        }
        return $this->header_context() + [
            'categories' => $items,
            'hascategories' => !empty($items),
        ];
    }
}
