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
 * Live customizer: sends the unsaved values to the server, which computes the accessible token
 * CSS with the same contrast engine as the saved settings, and applies it to the preview frame.
 *
 * @module     theme_lyra/customizer
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Ajax from 'core/ajax';
import Notification from 'core/notification';
import Pending from 'core/pending';
import {getStrings} from 'core/str';

/**
 * Start the customizer.
 *
 * @param {String} selector Root selector.
 */
export const init = async(selector) => {
    const root = document.querySelector(selector);
    if (!root || root.dataset.initialised) {
        return;
    }
    root.dataset.initialised = '1';
    const [unsaved, saved, saving, changedstr] = await getStrings([
        {key: 'customizer_unsaved', component: 'theme_lyra'},
        {key: 'customizer_saved', component: 'theme_lyra'},
        {key: 'customizer_saving', component: 'theme_lyra'},
        {key: 'customizer_changed', component: 'theme_lyra'},
    ]);
    const form = root.querySelector('[data-region="form"]');
    const iframe = root.querySelector('[data-region="preview"]');
    const status = root.querySelector('[data-region="status"]');
    let initial = null;
    let preview = null;
    let scheme = 'light';
    let timer = null;
    let dirty = false;

    const values = () => {
        const out = {};
        new FormData(form).forEach((value, key) => {
            out[key] = String(value);
        });
        return out;
    };

    initial = values();

    const apply = () => {
        const doc = iframe.contentDocument;
        if (!preview || !doc || !doc.head) {
            return;
        }
        let style = doc.getElementById('lyra-customizer-tokens');
        if (!style) {
            style = doc.createElement('style');
            style.id = 'lyra-customizer-tokens';
            doc.head.appendChild(style);
        }
        style.textContent = preview.css;
        preview.attributes.forEach((attr) => doc.documentElement.setAttribute(attr.name, attr.value));
        doc.documentElement.setAttribute('data-bs-theme', scheme);
    };

    const report = () => {
        root.querySelector('[data-region="report"]').innerHTML = preview.report.map((r) => {
            const li = document.createElement('li');
            li.className = r.pass ? 'is-pass' : 'is-fail';
            li.innerHTML = '<span class="lyra-cz__swatch"></span><span class="lyra-cz__reportlabel"></span>'
                + '<strong class="lyra-cz__ratio"></strong>';
            li.querySelector('.lyra-cz__swatch').style.background = r.colour;
            li.querySelector('.lyra-cz__swatch').style.boxShadow = '0 0 0 4px ' + r.background;
            li.querySelector('.lyra-cz__reportlabel').textContent = r.label + ' ' + r.colour;
            li.querySelector('.lyra-cz__ratio').textContent = r.ratio + ':1';
            return li.outerHTML;
        }).join('');
        root.querySelector('[data-region="note"]').textContent = preview.note;
    };

    const refresh = () => {
        const pending = new Pending('theme_lyra/customizer:preview');
        Ajax.call([{methodname: 'theme_lyra_customizer_preview', args: {values: JSON.stringify(values())}}])[0]
            .then((result) => {
                preview = result;
                apply();
                report();
                pending.resolve();
                return result;
            })
            .catch((e) => {
                pending.resolve();
                Notification.exception(e);
            });
    };

    const changed = () => {
        dirty = true;
        status.textContent = unsaved;
        clearTimeout(timer);
        timer = setTimeout(refresh, 250);
    };

    form.addEventListener('input', (e) => {
        const target = e.target;
        if (target.dataset.picker) {
            const text = form.querySelector('[name="' + target.dataset.picker + '"]');
            text.value = target.value;
        } else if (target.type === 'text' && /^#[0-9a-f]{6}$/i.test(target.value)) {
            form.querySelector('[data-picker="' + target.name + '"]').value = target.value;
        } else if (target.type === 'text' && target.value !== '') {
            return;
        }
        changed();
    });
    form.addEventListener('change', (e) => {
        if (e.target.name === 'preset') {
            // A new skin brings its own colours: clear the colour overrides.
            form.querySelectorAll('.lyra-cz__colour input[type="text"]').forEach((input) => {
                input.value = '';
            });
        }
        if (e.target.tagName === 'SELECT') {
            changed();
        }
    });
    form.addEventListener('submit', (e) => e.preventDefault());
    iframe.addEventListener('load', () => {
        apply();
        const doc = iframe.contentDocument;
        // Keep navigation inside the site and in the preview.
        doc.addEventListener('click', (e) => {
            const link = e.target.closest('a[href]');
            if (link && link.host !== window.location.host) {
                e.preventDefault();
            }
        });
    });
    root.addEventListener('click', (e) => {
        const device = e.target.closest('[data-device]');
        const schemebutton = e.target.closest('[data-scheme]');
        const action = e.target.closest('[data-action]');
        if (device && device.tagName === 'BUTTON') {
            root.querySelector('[data-region="frame"]').dataset.device = device.dataset.device;
            root.querySelectorAll('[data-device]').forEach((b) => b.tagName === 'BUTTON'
                && b.setAttribute('aria-pressed', b === device ? 'true' : 'false'));
        } else if (schemebutton) {
            scheme = schemebutton.dataset.scheme;
            root.querySelectorAll('[data-scheme]').forEach((b) => {
                b.setAttribute('aria-pressed', b === schemebutton ? 'true' : 'false');
            });
            apply();
        } else if (action && action.dataset.action === 'reset') {
            Object.entries(initial).forEach(([key, value]) => {
                const input = form.querySelector('[name="' + key + '"]');
                input.value = value;
            });
            dirty = false;
            status.textContent = '';
            refresh();
        } else if (action && action.dataset.action === 'save') {
            const pending = new Pending('theme_lyra/customizer:save');
            status.textContent = saving;
            // Only what was changed here, so settings somebody else changed meanwhile stay.
            const sent = values();
            const edits = Object.fromEntries(Object.entries(sent).filter(([key, value]) => initial[key] !== value));
            Ajax.call([{methodname: 'theme_lyra_customizer_save', args: {values: JSON.stringify(edits)}}])[0]
                .then((result) => {
                    initial = sent;
                    // Changed while the request was running: still unsaved.
                    dirty = JSON.stringify(values()) !== JSON.stringify(sent);
                    const done = result.changed ? changedstr.replace('{$a}', result.changed) : saved;
                    status.textContent = dirty ? unsaved : done;
                    pending.resolve();
                    return result;
                })
                .catch((ex) => {
                    pending.resolve();
                    Notification.exception(ex);
                });
        }
    });
    root.querySelector('[data-region="target"]').addEventListener('change', (e) => {
        iframe.src = e.target.value;
    });
    window.addEventListener('beforeunload', (e) => {
        if (dirty) {
            e.preventDefault();
            e.returnValue = '';
        }
    });
    refresh();
};
