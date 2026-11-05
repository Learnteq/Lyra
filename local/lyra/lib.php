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

/**
 * Library callbacks of the Lyra builder.
 *
 * @package    local_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Font Awesome icons used by the sections (Moodle icon API).
 *
 * @return array<string, string>
 */
function local_lyra_get_fontawesome_icon_map(): array {
    return [
        'local_lyra:feature/star' => 'fa-star',
        'local_lyra:feature/graduation' => 'fa-graduation-cap',
        'local_lyra:feature/users' => 'fa-users',
        'local_lyra:feature/clock' => 'fa-clock',
        'local_lyra:feature/certificate' => 'fa-award',
        'local_lyra:feature/chat' => 'fa-comments',
        'local_lyra:feature/device' => 'fa-laptop',
        'local_lyra:feature/chart' => 'fa-chart-line',
        'local_lyra:feature/shield' => 'fa-shield-halved',
        'local_lyra:feature/globe' => 'fa-globe',
        'local_lyra:feature/lightbulb' => 'fa-lightbulb',
        'local_lyra:feature/rocket' => 'fa-rocket',
        'local_lyra:feature/heart' => 'fa-heart',
        'local_lyra:feature/book' => 'fa-book-open',
        'local_lyra:feature/compass' => 'fa-compass',
        'local_lyra:feature/puzzle' => 'fa-puzzle-piece',
    ];
}
