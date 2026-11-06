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
 * Accessible tabs (WAI-ARIA tabs pattern) for the tabs section. Without JavaScript every panel
 * is shown with its own heading.
 *
 * @module     local_lyra/tabs
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Activate a tab.
 *
 * @param {HTMLElement} root Tabs root.
 * @param {HTMLElement} tab Tab.
 */
const activate = (root, tab) => {
    root.querySelectorAll('[role="tab"]').forEach((t) => {
        const active = t === tab;
        t.setAttribute('aria-selected', active ? 'true' : 'false');
        t.tabIndex = active ? 0 : -1;
        root.querySelector('#' + CSS.escape(t.getAttribute('aria-controls'))).hidden = !active;
    });
};

/**
 * Enhance all tab sections on the page.
 */
export const init = () => {
    document.querySelectorAll('[data-region="lyra-tabs"]:not([data-enhanced])').forEach((root) => {
        root.dataset.enhanced = '1';
        const list = root.querySelector('[role="tablist"]');
        const tabs = Array.from(list.querySelectorAll('[role="tab"]'));
        list.hidden = false;
        root.classList.add('is-enhanced');
        activate(root, tabs.find((t) => t.getAttribute('aria-selected') === 'true') || tabs[0]);
        list.addEventListener('click', (e) => {
            const tab = e.target.closest('[role="tab"]');
            if (tab) {
                activate(root, tab);
            }
        });
        list.addEventListener('keydown', (e) => {
            const index = tabs.indexOf(document.activeElement);
            const keys = {ArrowRight: 1, ArrowLeft: -1, ArrowDown: 1, ArrowUp: -1};
            let next = null;
            if (keys[e.key] !== undefined) {
                const horizontal = e.key === 'ArrowRight' || e.key === 'ArrowLeft';
                const step = document.documentElement.dir === 'rtl' && horizontal ? -keys[e.key] : keys[e.key];
                next = (index + step + tabs.length) % tabs.length;
            } else if (e.key === 'Home') {
                next = 0;
            } else if (e.key === 'End') {
                next = tabs.length - 1;
            }
            if (next !== null) {
                e.preventDefault();
                tabs[next].focus();
                activate(root, tabs[next]);
            }
        });
    });
};
