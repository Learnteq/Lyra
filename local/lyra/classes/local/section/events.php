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

use local_lyra\engagement\events as lyraevents;

/**
 * Upcoming Lyra events: site events, the events of the user's courses or of one course.
 *
 * @package    local_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class events extends base {
    /**
     * Section type.
     *
     * @return string
     */
    public static function get_type(): string {
        return 'events';
    }

    /**
     * Responses and visibility are personal, so the output is never cached.
     *
     * @return string
     */
    public function get_cache_scope(): string {
        return self::CACHE_NONE;
    }

    /**
     * Template context.
     *
     * @param \renderer_base $output Renderer.
     * @return array
     */
    public function export_for_template(\renderer_base $output): array {
        return $this->header_context() + lyraevents::list_context(
            (string) $this->settings['scope'],
            (int) $this->settings['courseid'],
            (int) $this->settings['limit'],
            $this->variant,
            (bool) $this->settings['showlink'],
        );
    }
}
