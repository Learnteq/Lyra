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
 * Countdown to a start date, for example of a course or an event.
 *
 * @package    local_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class countdown extends base {
    /**
     * Section type.
     *
     * @return string
     */
    public static function get_type(): string {
        return 'countdown';
    }

    /**
     * Template context.
     *
     * @param \renderer_base $output Renderer.
     * @return array
     */
    public function export_for_template(\renderer_base $output): array {
        $target = (int) $this->settings['target'];
        $left = max(0, $target - time());
        return $this->header_context() + [
            'target' => $target,
            'datetime' => $target ? date('c', $target) : '',
            'date' => $target ? userdate($target, get_string('strftimedaydatetime', 'langconfig')) : '',
            'ended' => $target > 0 && $left === 0,
            'hastarget' => $target > 0,
            'days' => intdiv($left, DAYSECS),
            'hours' => intdiv($left % DAYSECS, HOURSECS),
            'minutes' => intdiv($left % HOURSECS, MINSECS),
            'endedtext' => $this->text($this->settings['endedtext']),
            'button' => $this->button('buttonlabel', 'buttonurl'),
        ];
    }

    /**
     * Interactive behaviour of the section.
     *
     * @return string[]
     */
    public function get_amd_modules(): array {
        return ['local_lyra/countdown'];
    }
}
