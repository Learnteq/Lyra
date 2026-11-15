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
 * "Adjust display" panel and colour mode switch: apply personal display preferences instantly and store them.
 *
 * @module     theme_lyra/a11y
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {setUserPreference} from 'core_user/repository';
import Pending from 'core/pending';

const PREFERENCE = 'theme_lyra_a11y';
const COOKIE = 'lyra_a11y';
const DEFAULTS = {
    textsize: 'm', spacing: 'normal', links: 'auto', contrast: 'normal', motion: 'auto', font: 'brand', colourmode: 'auto',
};

let initialised = false;
let state = {...DEFAULTS};
let persistMode = 'cookie';
let siteMode = 'off';
const media = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null;

/**
 * Read the current state from the panel controls.
 *
 * @param {HTMLElement} panel Panel root.
 * @returns {Object} Preferences.
 */
const read = (panel) => {
    const prefs = {...state};
    ['textsize', 'colourmode'].forEach((name) => {
        const radio = panel.querySelector(`[data-lyra-option="${name}"]:checked`);
        if (radio) {
            prefs[name] = radio.value;
        }
    });
    panel.querySelectorAll('input[type="checkbox"][data-lyra-option]').forEach((input) => {
        prefs[input.dataset.lyraOption] = input.checked ? input.dataset.on : input.dataset.off;
    });
    return prefs;
};

/**
 * Whether the page should be dark for a colour mode choice.
 *
 * @param {String} mode auto, light or dark.
 * @returns {Boolean}
 */
const isDark = (mode) => {
    if (mode === 'dark' || mode === 'light') {
        return mode === 'dark';
    }
    return siteMode === 'dark' || (siteMode === 'system' && !!media && media.matches);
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
    if (document.querySelector('[data-region="lyra-colourmode"], [data-lyra-option="colourmode"]')) {
        const dark = isDark(prefs.colourmode);
        if (dark) {
            root.setAttribute('data-bs-theme', 'dark');
        } else {
            root.removeAttribute('data-bs-theme');
        }
        document.querySelectorAll('[data-action="lyra-colourmode-toggle"]').forEach((button) => {
            button.setAttribute('aria-pressed', dark ? 'true' : 'false');
        });
        document.querySelectorAll('[data-lyra-option="colourmode"]').forEach((radio) => {
            radio.checked = radio.value === prefs.colourmode;
        });
    }
};

/**
 * Save the preference on the server. Busy servers can reject a request (rate limits): try once
 * more after a short pause. If that fails too, the choice applies to this page view only.
 *
 * @param {String} value JSON encoded preferences.
 */
const save = async(value) => {
    const pending = new Pending('theme_lyra/a11y:save');
    try {
        await setUserPreference(PREFERENCE, value);
    } catch (e) {
        await new Promise((resolve) => setTimeout(resolve, 2000));
        try {
            await setUserPreference(PREFERENCE, value);
        } catch (e2) {
            // Keep the choice for this page view only.
        }
    }
    pending.resolve();
};

/**
 * Store preferences for logged in users (preference) or visitors (cookie, one year).
 *
 * @param {Object} prefs Preferences.
 */
const persist = (prefs) => {
    const value = JSON.stringify(prefs);
    if (persistMode === 'preference') {
        save(value);
    } else {
        document.cookie = `${COOKIE}=${encodeURIComponent(value)}; Max-Age=31536000; Path=/; SameSite=Lax`;
    }
};

/**
 * Change preferences: apply, remember and store them.
 *
 * @param {Object} prefs Preferences.
 */
const update = (prefs) => {
    state = prefs;
    apply(prefs);
    persist(prefs);
};

/**
 * Initialise the panel and the colour mode switch once per page.
 */
export const init = () => {
    if (initialised) {
        return;
    }
    const panel = document.querySelector('[data-region="lyra-a11y"]');
    const switcher = document.querySelector('[data-region="lyra-colourmode"]');
    const source = panel || switcher;
    if (!source) {
        return;
    }
    initialised = true;
    persistMode = source.dataset.persist === 'preference' ? 'preference' : 'cookie';
    siteMode = source.dataset.sitemode || 'off';
    if (switcher && switcher.dataset.prefs) {
        try {
            state = {...DEFAULTS, ...JSON.parse(switcher.dataset.prefs)};
        } catch (e) {
            state = {...DEFAULTS};
        }
    }
    if (panel) {
        state = read(panel);
    }
    // Following the device: keep the switch state right when the device changes.
    if (media) {
        media.addEventListener('change', () => {
            if (state.colourmode === 'auto') {
                apply(state);
            }
        });
    }
    if (switcher) {
        // The server cannot know the device setting: show the real state.
        apply(state);
    }

    document.addEventListener('change', (e) => {
        if (panel && panel.contains(e.target) && e.target.matches('[data-lyra-option]')) {
            update(read(panel));
        }
    });

    document.addEventListener('click', (e) => {
        if (e.target.closest('[data-action="lyra-colourmode-toggle"]')) {
            update({...state, colourmode: isDark(state.colourmode) ? 'light' : 'dark'});
            return;
        }
        if (!panel || !e.target.closest('[data-action="lyra-a11y-reset"]')) {
            return;
        }
        panel.querySelectorAll('input[type="checkbox"][data-lyra-option]').forEach((input) => {
            input.checked = false;
        });
        const standard = panel.querySelector('[data-lyra-option="textsize"][value="m"]');
        if (standard) {
            standard.checked = true;
        }
        update({...DEFAULTS});
    });
};
