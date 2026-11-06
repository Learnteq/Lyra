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
 * Offers or plans with price, features and a button.
 *
 * @package    local_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class pricing extends base {
    /**
     * Section type.
     *
     * @return string
     */
    public static function get_type(): string {
        return 'pricing';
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
            $features = array_values(array_filter(array_map('trim', preg_split('/\R/', $item['features']))));
            $items[] = [
                'name' => $this->text($item['name']),
                'price' => $this->text($item['price']),
                'period' => $this->text($item['period']),
                'description' => $this->text($item['description']),
                'features' => array_map(fn($f) => ['text' => $this->text($f)], $features),
                'hasfeatures' => !empty($features),
                'button' => ($item['buttonlabel'] !== '' && $item['buttonurl'] !== '')
                    ? ['label' => $this->text($item['buttonlabel']), 'url' => $this->url($item['buttonurl'])] : null,
                'highlight' => (bool) $item['highlight'],
            ];
        }
        return $this->header_context() + ['items' => $items, 'hasitems' => !empty($items)];
    }
}
