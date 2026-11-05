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
 * Call to action with up to two buttons and an optional image.
 *
 * @package    local_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class cta extends base {
    /**
     * Section type.
     *
     * @return string
     */
    public static function get_type(): string {
        return 'cta';
    }

    /**
     * Template context.
     *
     * @param \renderer_base $output Renderer.
     * @return array
     */
    public function export_for_template(\renderer_base $output): array {
        $image = $this->url($this->settings['image']);
        return $this->header_context() + [
            'text' => $this->text($this->settings['text']),
            'primary' => $this->button('primarylabel', 'primaryurl'),
            'secondary' => $this->button('secondarylabel', 'secondaryurl'),
            'hasimage' => $image !== '' && $this->variant === 'split',
            'image' => $image,
            'imagealt' => $this->text($this->settings['imagealt']),
        ];
    }
}
