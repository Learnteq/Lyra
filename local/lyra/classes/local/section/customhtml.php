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
 * Own HTML for special cases. Requires the capability local/lyra:managecustomhtml (risk: XSS).
 *
 * @package    local_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class customhtml extends base {
    /**
     * Section type.
     *
     * @return string
     */
    public static function get_type(): string {
        return 'customhtml';
    }

    /**
     * Needs its own capability.
     *
     * @return string|null
     */
    public static function get_required_capability(): ?string {
        return 'local/lyra:managecustomhtml';
    }

    /**
     * Template context.
     *
     * @param \renderer_base $output Renderer.
     * @return array
     */
    public function export_for_template(\renderer_base $output): array {
        // Trusted content: only people with local/lyra:managecustomhtml (RISK_XSS) can add or change it.
        return ['html' => format_text($this->settings['html'], FORMAT_HTML, ['context' => $this->context->context,
            'noclean' => true, 'para' => false, 'filter' => true])];
    }
}
