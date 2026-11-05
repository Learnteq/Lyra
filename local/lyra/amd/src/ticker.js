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
 * News ticker: pause and resume button (WCAG 2.2.2).
 *
 * @module     local_lyra/ticker
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

let initialised = false;

/**
 * Initialise.
 */
export const init = () => {
    if (initialised) {
        return;
    }
    initialised = true;
    document.addEventListener('click', (e) => {
        const button = e.target.closest('[data-action="lyra-ticker-toggle"]');
        if (!button) {
            return;
        }
        const ticker = button.closest('[data-region="lyra-ticker"]');
        const paused = button.getAttribute('aria-pressed') !== 'true';
        button.setAttribute('aria-pressed', paused ? 'true' : 'false');
        ticker.classList.toggle('is-paused', paused);
    });
};
