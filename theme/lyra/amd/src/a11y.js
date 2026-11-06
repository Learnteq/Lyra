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
 * "Adjust display" panel: applies personal display preferences instantly and stores them.
 *
 * @module     theme_lyra/a11y
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {setUserPreference} from 'core_user/repository';
import Pending from 'core/pending';

const PREFERENCE = 'theme_lyra_a11y';
const COOKIE = 'lyra_a11y';
const DEFAULTS = {textsize: 'm', spacing: 'normal', links: 'auto', contrast: 'normal', motion: 'auto', font: 'brand'};

let initialised = false;

/**
 * Read the current state from the panel controls.
 *
 * @param {HTMLElement} panel Panel root.
 * @returns {Object} Preferences.
 */
const read = (panel) => {
    const prefs = {...DEFAULTS};
    const size = panel.querySelector('[data-lyra-option="textsize"]:checked');
    if (size) {
        prefs.textsize = size.value;
    }
    panel.querySelectorAll('input[type="checkbox"][data-lyra-option]').forEach((input) => {
        prefs[input.dataset.lyraOption] = input.checked ? input.dataset.on : input.dataset.off;
    });
    return prefs;
};

/**
 * Mirror preferences on the html element (same attributes the server prints).
 *
 * @param {Object} prefs Preferences.
 */
const apply = (prefs) => {
    const root = document.documentElement;
    Object.keys(DEFAULTS).forEach((key) => {
        if (prefs[key] === DEFAULTS[key]) {
            root.removeAttribute(`data-lyra-${key}`);
        } else {
            root.setAttribute(`data-lyra-${key}`, prefs[key]);
        }
    });
};

/**
 * Store preferences for logged in users (preference) or visitors (cookie, one year).
 *
 * @param {HTMLElement} panel Panel root.
 * @param {Object} prefs Preferences.
 */
const persist = (panel, prefs) => {
    const value = JSON.stringify(prefs);
    if (panel.dataset.persist === 'preference') {
        const pending = new Pending('theme_lyra/a11y:save');
        // A failed save keeps the choice for this page view only.
        setUserPreference(PREFERENCE, value)
            .then(() => pending.resolve())
            .catch(() => pending.resolve());
    } else {
        document.cookie = `${COOKIE}=${encodeURIComponent(value)}; Max-Age=31536000; Path=/; SameSite=Lax`;
    }
};

/**
 * Initialise the panel once per page.
 */
export const init = () => {
    if (initialised) {
        return;
    }
    const panel = document.querySelector('[data-region="lyra-a11y"]');
    if (!panel) {
        return;
    }
    initialised = true;

    panel.addEventListener('change', (e) => {
        if (!e.target.matches('[data-lyra-option]')) {
            return;
        }
        const prefs = read(panel);
        apply(prefs);
        persist(panel, prefs);
    });

    panel.addEventListener('click', (e) => {
        if (!e.target.closest('[data-action="lyra-a11y-reset"]')) {
            return;
        }
        panel.querySelectorAll('input[type="checkbox"][data-lyra-option]').forEach((input) => {
            input.checked = false;
        });
        const standard = panel.querySelector('[data-lyra-option="textsize"][value="m"]');
        if (standard) {
            standard.checked = true;
        }
        apply(DEFAULTS);
        persist(panel, DEFAULTS);
    });
};
