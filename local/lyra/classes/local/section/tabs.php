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
 * Content in tabs or as an accordion.
 *
 * @package    local_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class tabs extends base {
    /**
     * Section type.
     *
     * @return string
     */
    public static function get_type(): string {
        return 'tabs';
    }

    /**
     * Template context.
     *
     * @param \renderer_base $output Renderer.
     * @return array
     */
    public function export_for_template(\renderer_base $output): array {
        $items = [];
        foreach ($this->settings['items'] as $index => $item) {
            if ($item['title'] === '') {
                continue;
            }
            $items[] = [
                'id' => $this->context->uid . '-t' . $index,
                'title' => $this->text($item['title']),
                'content' => $this->html($item['content']),
                'first' => empty($items),
            ];
        }
        return $this->header_context() + ['items' => $items, 'hasitems' => !empty($items),
            'accordion' => $this->variant === 'accordion'];
    }

    /**
     * Interactive behaviour of the section.
     *
     * @return string[]
     */
    public function get_amd_modules(): array {
        return ['local_lyra/tabs'];
    }
}
