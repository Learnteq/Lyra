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
 * Pop-up messages: open native dialogs as modal, remember them for visitors in a cookie.
 *
 * @module     local_lyra/popup
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

let initialised = false;

/**
 * Open the dialogs on the page one after the other.
 */
export const init = () => {
    if (initialised) {
        return;
    }
    initialised = true;
    const dialogs = [...document.querySelectorAll('dialog[data-region="lyra-dialog"]')];
    if (dialogs.length && typeof dialogs[0].showModal === 'function') {
        // Rendered with "open" for the case without JavaScript; show them one by one as modal dialogs.
        // Removing the attribute does not fire a "close" event, unlike close().
        dialogs.forEach((dialog) => dialog.removeAttribute('open'));
    }
    const openNext = () => {
        const dialog = dialogs.shift();
        if (!dialog) {
            return;
        }
        if (dialog.dataset.cookie) {
            const value = encodeURIComponent(dialog.dataset.revision + ':' + Math.floor(Date.now() / 1000));
            document.cookie = 'lyra_popup_' + dialog.dataset.key + '=' + value + '; Max-Age=31536000; Path=/; SameSite=Lax';
        }
        const opener = document.activeElement;
        dialog.addEventListener('close', () => {
            if (opener && typeof opener.focus === 'function') {
                opener.focus();
            }
            openNext();
        }, {once: true});
        if (typeof dialog.showModal === 'function') {
            dialog.showModal();
        }
    };
    openNext();
};
