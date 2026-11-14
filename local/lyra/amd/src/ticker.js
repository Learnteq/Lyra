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
 * News ticker: pause and resume button (WCAG 2.2.2) and keyboard browsing.
 *
 * While keyboard focus is inside the moving list the ticker stops, scrolls
 * like a normal list and keeps the focused link fully visible (WCAG 2.4.11).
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
        const close = e.target.closest('[data-action="lyra-ticker-close"]');
        if (close) {
            const region = close.closest('[data-region="lyra-ticker"]');
            // Only a checksum of the messages, so new messages show the ticker again.
            const key = encodeURIComponent(region.dataset.key || '');
            document.cookie = `lyra_ticker_closed=${key}; Max-Age=2592000; Path=/; SameSite=Lax`;
            region.remove();
            // Keep keyboard users in place: continue at the main content.
            const main = document.getElementById('maincontent') || document.querySelector('[role="main"]');
            if (main) {
                main.setAttribute('tabindex', '-1');
                main.focus({preventScroll: true});
            }
            return;
        }
        const button = e.target.closest('[data-action="lyra-ticker-toggle"]');
        if (!button) {
            return;
        }
        const ticker = button.closest('[data-region="lyra-ticker"]');
        const paused = button.getAttribute('aria-pressed') !== 'true';
        button.setAttribute('aria-pressed', paused ? 'true' : 'false');
        ticker.classList.toggle('is-paused', paused);
    });
    document.addEventListener('focusin', (e) => {
        const viewport = e.target.closest('.lyra-ticker__viewport');
        if (!viewport) {
            return;
        }
        viewport.closest('[data-region="lyra-ticker"]').classList.add('is-browsing');
        e.target.scrollIntoView({behavior: 'instant', block: 'nearest', inline: 'nearest'});
    });
    document.addEventListener('focusout', (e) => {
        const ticker = e.target.closest('[data-region="lyra-ticker"]');
        if (ticker && !ticker.contains(e.relatedTarget)) {
            ticker.classList.remove('is-browsing');
            ticker.querySelector('.lyra-ticker__viewport').scrollLeft = 0;
        }
    });
};
