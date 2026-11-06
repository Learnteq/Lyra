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
 * Two click video: the player of an external platform is only loaded after the visitor agrees.
 *
 * @module     local_lyra/video
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

let initialised = false;

/**
 * Initialise (event delegation, once per page).
 */
export const init = () => {
    if (initialised) {
        return;
    }
    initialised = true;
    document.addEventListener('click', (e) => {
        const button = e.target.closest('[data-action="lyra-video-load"]');
        if (!button) {
            return;
        }
        const holder = button.closest('[data-region="lyra-video"]');
        const iframe = document.createElement('iframe');
        iframe.src = holder.dataset.embed;
        iframe.title = holder.dataset.title;
        iframe.allow = 'autoplay; fullscreen; picture-in-picture';
        iframe.allowFullscreen = true;
        iframe.className = 'lyra-video__iframe';
        holder.replaceChildren(iframe);
        holder.classList.remove('lyra-video__consent');
        iframe.focus();
    });
};
