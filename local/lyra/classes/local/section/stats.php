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
 * Key figures, typed in or counted live from the site.
 *
 * @package    local_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class stats extends base {
    /**
     * Section type.
     *
     * @return string
     */
    public static function get_type(): string {
        return 'stats';
    }

    /**
     * Live value for a source.
     *
     * @param string $source Source.
     * @return int|null
     */
    protected function count(string $source): ?int {
        global $DB;
        switch ($source) {
            case 'courses':
                return $DB->count_records_select('course', 'id <> :site AND visible = 1', ['site' => SITEID]);
            case 'users':
                return $DB->count_records_select('user', 'deleted = 0 AND suspended = 0 AND confirmed = 1 AND id > 2');
            case 'categories':
                return $DB->count_records('course_categories', ['visible' => 1]);
            case 'activities':
                return $DB->count_records_select('course_modules', 'visible = 1 AND deletioninprogress = 0');
        }
        return null;
    }

    /**
     * Template context.
     *
     * @param \renderer_base $output Renderer.
     * @return array
     */
    public function export_for_template(\renderer_base $output): array {
        $items = [];
        foreach ($this->settings['items'] as $item) {
            $live = $item['source'] !== 'manual' ? $this->count($item['source']) : null;
            $value = $live !== null ? format_float($live, 0) : $this->text($item['value']);
            if ($value === '' && $item['label'] === '') {
                continue;
            }
            $items[] = [
                'value' => $value,
                'suffix' => $this->text($item['suffix']),
                'label' => $this->text($item['label']),
                // Optional icon (same set as the features section); "none" keeps the figure alone.
                'icon' => ($item['icon'] ?? 'none') !== 'none' ? 'feature/' . $item['icon'] : '',
            ];
        }
        return $this->header_context() + ['items' => $items];
    }
}
