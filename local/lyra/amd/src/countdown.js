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
 * Countdown section: updates the remaining days, hours and minutes once a minute.
 *
 * @module     local_lyra/countdown
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

let timer = null;

/**
 * Update all countdowns.
 */
const tick = () => {
    const now = Date.now() / 1000;
    document.querySelectorAll('[data-region="lyra-countdown"]').forEach((root) => {
        const left = Math.max(0, Number(root.dataset.target) - now);
        const set = (unit, value) => {
            const node = root.querySelector('[data-unit="' + unit + '"]');
            if (node) {
                node.textContent = String(Math.floor(value));
            }
        };
        set('days', left / 86400);
        set('hours', (left % 86400) / 3600);
        set('minutes', (left % 3600) / 60);
    });
};

/**
 * Start the timer (once per page).
 */
export const init = () => {
    tick();
    if (!timer) {
        timer = setInterval(tick, 30000);
    }
};
