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
 * Hero section with heading, lead text, buttons, optional course search and image.
 *
 * @package    local_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class hero extends base {
    /**
     * Section type.
     *
     * @return string
     */
    public static function get_type(): string {
        return 'hero';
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
            'lead' => $this->text($this->settings['lead']),
            'primary' => $this->button('primarylabel', 'primaryurl'),
            'secondary' => $this->button('secondarylabel', 'secondaryurl'),
            'showsearch' => (bool) $this->settings['showsearch'],
            'searchurl' => (new \core\url('/course/search.php'))->out(false),
            'searchplaceholder' => $this->text($this->settings['searchplaceholder'])
                ?: get_string('hero_searchplaceholder', 'local_lyra'),
            'searchid' => $this->context->uid . '-search',
            'hasimage' => $image !== '',
            'image' => $image,
            'imagealt' => $this->text($this->settings['imagealt']),
            'overlay' => $this->settings['overlay'],
            'fullbleed' => $this->variant === 'fullbleed',
            // Inset: the split layout on a rounded, tinted panel.
            'split' => in_array($this->variant, ['split', 'inset'], true),
        ];
    }
}
