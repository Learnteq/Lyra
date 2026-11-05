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
 * Header behaviour: mega menu disclosure, scroll state, smart sticky header.
 *
 * @module     theme_lyra/header
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

const SELECTORS = {
    header: '[data-region="lyra-header"]',
    trigger: '[data-action="lyra-mega-toggle"]',
    page: '#page',
};

let initialised = false;

/**
 * Close every open mega menu panel.
 *
 * @param {HTMLElement} header Header element.
 * @param {HTMLElement|null} except Trigger to keep open.
 */
const closeAll = (header, except = null) => {
    header.querySelectorAll(`${SELECTORS.trigger}[aria-expanded="true"]`).forEach((trigger) => {
        if (trigger !== except) {
            trigger.setAttribute('aria-expanded', 'false');
        }
    });
};

/**
 * Wire up the disclosure buttons of the mega menu.
 *
 * @param {HTMLElement} header Header element.
 */
const initMegaMenu = (header) => {
    header.addEventListener('click', (e) => {
        const trigger = e.target.closest(SELECTORS.trigger);
        if (!trigger) {
            return;
        }
        const open = trigger.getAttribute('aria-expanded') !== 'true';
        closeAll(header, trigger);
        trigger.setAttribute('aria-expanded', open ? 'true' : 'false');
    });

    document.addEventListener('keydown', (e) => {
        if (e.key !== 'Escape') {
            return;
        }
        const open = header.querySelector(`${SELECTORS.trigger}[aria-expanded="true"]`);
        if (open) {
            open.setAttribute('aria-expanded', 'false');
            open.focus();
        }
    });

    document.addEventListener('click', (e) => {
        if (!e.target.closest('.lyra-mega__item')) {
            closeAll(header);
        }
    });

    // Close a panel when keyboard focus leaves its item.
    header.addEventListener('focusout', (e) => {
        const item = e.target.closest('.lyra-mega__item');
        if (item && e.relatedTarget && !item.contains(e.relatedTarget)) {
            const trigger = item.querySelector(SELECTORS.trigger);
            trigger?.setAttribute('aria-expanded', 'false');
        }
    });
};

/**
 * Track scrolling for the transparent and the smart sticky header.
 *
 * Boost scrolls inside #page on drawer layouts and the window elsewhere, so both are observed.
 *
 * @param {HTMLElement} header Header element.
 */
const initScrollState = (header) => {
    const root = document.documentElement;
    const smart = header.dataset.sticky === 'smart';
    const page = document.querySelector(SELECTORS.page);
    let last = 0;
    let ticking = false;

    const read = () => (page && page.scrollHeight > page.clientHeight ? page.scrollTop : window.scrollY);

    const update = () => {
        ticking = false;
        const y = read();
        root.classList.toggle('lyra-scrolled', y > 8);
        if (smart) {
            const drawerOpen = page?.classList.contains('show-drawer-left') || page?.classList.contains('show-drawer-right');
            const hide = !drawerOpen && y > 160 && y > last && !header.contains(document.activeElement);
            root.classList.toggle('lyra-header-hidden', hide);
        }
        last = y;
    };

    const onScroll = () => {
        if (!ticking) {
            ticking = true;
            window.requestAnimationFrame(update);
        }
    };

    window.addEventListener('scroll', onScroll, {passive: true});
    page?.addEventListener('scroll', onScroll, {passive: true});
    header.addEventListener('focusin', () => root.classList.remove('lyra-header-hidden'));
    update();
};

/**
 * Dismissible announcement bar: remember the dismissed message in a cookie.
 */
const initAnnouncement = () => {
    document.addEventListener('click', (e) => {
        const button = e.target.closest('[data-action="lyra-announcement-dismiss"]');
        if (!button) {
            return;
        }
        const bar = button.closest('[data-region="lyra-announcement"]');
        document.cookie = `lyra_announce=${bar.dataset.id}; Max-Age=31536000; Path=/; SameSite=Lax`;
        bar.remove();
    });
    document.addEventListener('click', (e) => {
        const button = e.target.closest('[data-action="lyra-dismiss"]');
        button?.closest('[data-region]')?.remove();
    });
};

/**
 * Initialise the header module once per page.
 */
export const init = () => {
    if (initialised) {
        return;
    }
    const header = document.querySelector(SELECTORS.header);
    if (!header) {
        return;
    }
    initialised = true;
    initAnnouncement();
    initMegaMenu(header);
    initScrollState(header);
};
