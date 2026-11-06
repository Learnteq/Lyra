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
 * Teachers, tutors or contact persons.
 *
 * @package    local_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class team extends base {
    /**
     * Section type.
     *
     * @return string
     */
    public static function get_type(): string {
        return 'team';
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
            if ($item['name'] === '') {
                continue;
            }
            $items[] = [
                'name' => $this->text($item['name']),
                'role' => $this->text($item['role']),
                'text' => $this->text($item['text']),
                'image' => $this->url($item['image']),
                'url' => $this->url($item['url']),
                'initial' => \core_text::strtoupper(\core_text::substr(trim($item['name']), 0, 1)),
            ];
        }
        return $this->header_context() + ['items' => $items, 'hasitems' => !empty($items)];
    }
}
