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
 * Focus mode: hides drawers, blocks and the site footer for distraction free learning.
 *
 * The state lives in the user preference theme_lyra_focusmode and is mirrored on
 * the html element (data-lyra-focus) by the server, so there is no flash on load.
 *
 * @module     theme_lyra/focusmode
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {setUserPreference} from 'core_user/repository';
import Pending from 'core/pending';

const PREFERENCE = 'theme_lyra_focusmode';
const SELECTOR = '[data-action="lyra-focus-toggle"]';

let initialised = false;

/**
 * Apply a state to the document and the toggle buttons.
 *
 * @param {boolean} active Whether focus mode is on.
 */
const apply = (active) => {
    const root = document.documentElement;
    if (active) {
        root.setAttribute('data-lyra-focus', '1');
    } else {
        root.removeAttribute('data-lyra-focus');
    }
    document.querySelectorAll(SELECTOR).forEach((button) => {
        button.setAttribute('aria-pressed', active ? 'true' : 'false');
    });
};

/**
 * Initialise the toggle.
 */
export const init = () => {
    if (initialised) {
        return;
    }
    initialised = true;

    document.addEventListener('click', (e) => {
        const button = e.target.closest(SELECTOR);
        if (!button) {
            return;
        }
        const active = button.getAttribute('aria-pressed') !== 'true';
        apply(active);
        const pending = new Pending('theme_lyra/focusmode:save');
        setUserPreference(PREFERENCE, active ? 1 : 0)
            .catch(() => apply(!active))
            .finally(() => pending.resolve());
    });
};
