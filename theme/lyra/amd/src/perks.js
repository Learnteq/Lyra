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
 * Usability perks: password visibility, caps lock warning, quick navigation, reading progress,
 * external link hints and heading links. Each part runs only when switched on in the settings.
 *
 * @module     theme_lyra/perks
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {getStrings} from 'core/str';
import Ajax from 'core/ajax';
import Templates from 'core/templates';
import Pending from 'core/pending';

const STRINGS = ['passwordshow', 'passwordhide', 'capslockon', 'externallink', 'headinglink', 'headinglinkcopied',
    'palette_courses', 'palette_pages'];
let str = {};

/**
 * Show/hide button and caps lock hint for every password field.
 *
 * @param {Object} perks Active perks.
 */
const passwords = (perks) => {
    document.querySelectorAll('input[type="password"]:not([data-lyra-pw])').forEach((input, i) => {
        input.dataset.lyraPw = '1';
        // Moodle already offers a reveal button on some forms (login, unmask fields): only add the caps lock hint there.
        const corereveal = input.closest('.toggle-sensitive-wrapper, [data-passwordunmask]')
            || input.parentElement.querySelector('.toggle-sensitive-btn');
        let anchor = input.closest('.input-group') || input;
        if (perks.password && !corereveal) {
            const wrap = document.createElement('div');
            wrap.className = 'lyra-pw';
            input.parentNode.insertBefore(wrap, input);
            wrap.appendChild(input);
            anchor = wrap;
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'btn btn-icon lyra-pw__toggle';
            button.setAttribute('aria-pressed', 'false');
            button.setAttribute('aria-label', str.passwordshow);
            button.innerHTML = '<span aria-hidden="true" class="lyra-pw__eye"></span>';
            button.addEventListener('click', () => {
                const show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                button.setAttribute('aria-pressed', show ? 'true' : 'false');
                button.setAttribute('aria-label', show ? str.passwordhide : str.passwordshow);
                input.focus();
            });
            wrap.appendChild(button);
            // Core may add its own reveal button after this script ran (login page): then withdraw ours.
            const observer = new MutationObserver(() => {
                if (wrap.querySelector('.toggle-sensitive-btn')) {
                    observer.disconnect();
                    button.remove();
                    wrap.classList.add('lyra-pw--core');
                }
            });
            observer.observe(wrap, {childList: true, subtree: true});
            setTimeout(() => observer.disconnect(), 10000);
        }
        if (perks.capslock) {
            const hint = document.createElement('p');
            hint.className = 'lyra-pw__caps';
            hint.id = 'lyra-caps-' + i;
            hint.hidden = true;
            hint.setAttribute('role', 'status');
            hint.textContent = str.capslockon;
            anchor.after(hint);
            const check = (e) => {
                if (e.getModifierState) {
                    hint.hidden = !e.getModifierState('CapsLock');
                }
            };
            input.addEventListener('keydown', check);
            input.addEventListener('keyup', check);
            input.addEventListener('blur', () => {
                hint.hidden = true;
            });
        }
    });
};

/**
 * Quick navigation dialog (Ctrl+K, Cmd+K or the header button).
 *
 * @param {Array} links Static links.
 */
const palette = (links) => {
    let dialog = null;
    let items = [];
    let active = -1;

    const filter = (query) => {
        const words = query.toLowerCase().split(/\s+/).filter(Boolean);
        let visible = 0;
        items.forEach((li) => {
            const text = li.textContent.toLowerCase();
            const match = words.every((w) => text.includes(w));
            li.hidden = !match;
            visible += match ? 1 : 0;
        });
        dialog.querySelector('.lyra-palette__empty').hidden = visible > 0;
        move(0, true);
    };

    const move = (step, reset) => {
        const visible = items.filter((li) => !li.hidden);
        items.forEach((li) => li.setAttribute('aria-selected', 'false'));
        if (!visible.length) {
            active = -1;
            return;
        }
        const current = visible.indexOf(items[active]);
        const next = reset || current < 0 ? visible[0] : visible[(current + step + visible.length) % visible.length];
        active = items.indexOf(next);
        next.setAttribute('aria-selected', 'true');
        next.scrollIntoView({block: 'nearest'});
        dialog.querySelector('input').setAttribute('aria-activedescendant', next.id);
    };

    const build = async() => {
        const pending = new Pending('theme_lyra/perks:palette');
        let courses = [];
        try {
            const result = await Ajax.call([{
                methodname: 'core_course_get_enrolled_courses_by_timeline_classification',
                args: {classification: 'all', limit: 0, offset: 0, sort: 'ul.timeaccess desc'},
            }])[0];
            courses = result.courses.map((c) => ({
                text: c.fullnamedisplay || c.fullname,
                url: c.viewurl,
                group: str.palette_courses,
            }));
        } catch (e) {
            courses = [];
        }
        const all = courses.concat(links.map((l) => ({...l, group: str.palette_pages})))
            .map((l, index) => ({...l, index}));
        const {html, js} = await Templates.renderForPromise('theme_lyra/palette', {links: all});
        const holder = document.createElement('div');
        holder.innerHTML = html;
        dialog = holder.firstElementChild;
        document.body.appendChild(dialog);
        Templates.runTemplateJS(js);
        items = Array.from(dialog.querySelectorAll('[role="option"]'));
        const input = dialog.querySelector('input');
        input.addEventListener('input', () => filter(input.value));
        input.addEventListener('keydown', (e) => {
            if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                e.preventDefault();
                move(e.key === 'ArrowDown' ? 1 : -1, false);
            } else if (e.key === 'Enter' && active >= 0) {
                e.preventDefault();
                window.location.href = items[active].dataset.url;
            }
        });
        items.forEach((li) => li.addEventListener('click', () => {
            window.location.href = li.dataset.url;
        }));
        dialog.addEventListener('click', (e) => {
            if (e.target === dialog) {
                dialog.close();
            }
        });
        pending.resolve();
    };

    const open = async() => {
        if (!dialog) {
            await build();
        }
        if (!dialog.open) {
            const input = dialog.querySelector('input');
            input.value = '';
            filter('');
            dialog.showModal();
            input.focus();
        }
    };

    document.addEventListener('keydown', (e) => {
        if ((e.ctrlKey || e.metaKey) && !e.altKey && e.key.toLowerCase() === 'k') {
            e.preventDefault();
            open();
        }
    });
    document.addEventListener('click', (e) => {
        if (e.target.closest('[data-action="lyra-palette-open"]')) {
            e.preventDefault();
            open();
        }
    });
};

/**
 * Thin bar showing how far the main content has been read.
 */
const readingProgress = () => {
    const main = document.getElementById('region-main');
    if (!main) {
        return;
    }
    const bar = document.createElement('div');
    bar.className = 'lyra-readprogress';
    bar.setAttribute('aria-hidden', 'true');
    document.body.appendChild(bar);
    let ticking = false;
    const update = () => {
        const rect = main.getBoundingClientRect();
        const total = rect.height - window.innerHeight;
        const done = total > 0 ? Math.min(1, Math.max(0, -rect.top / total)) : 1;
        bar.style.setProperty('--lyra-read', done.toFixed(3));
        ticking = false;
    };
    window.addEventListener('scroll', () => {
        if (!ticking) {
            ticking = true;
            window.requestAnimationFrame(update);
        }
    }, {passive: true});
    update();
};

/**
 * Mark links to other sites in the page content.
 */
const externalLinks = () => {
    const host = window.location.host;
    document.querySelectorAll('#region-main a[href^="http"], .lyra-page a[href^="http"]').forEach((a) => {
        if (a.host === host || a.dataset.lyraExt || a.querySelector('img') || a.classList.contains('btn')) {
            return;
        }
        a.dataset.lyraExt = '1';
        a.classList.add('lyra-extlink');
        const hint = document.createElement('span');
        hint.className = 'visually-hidden';
        hint.textContent = ' (' + str.externallink + ')';
        a.appendChild(hint);
    });
};

/**
 * Copy button for headings with an id (deep links into long pages).
 */
const headingLinks = () => {
    document.querySelectorAll('#region-main :is(h2, h3)[id]').forEach((h) => {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'btn btn-link lyra-headinglink';
        button.setAttribute('aria-label', str.headinglink + ': ' + h.textContent.trim());
        button.textContent = '#';
        button.addEventListener('click', async() => {
            const url = window.location.href.split('#')[0] + '#' + h.id;
            try {
                await navigator.clipboard.writeText(url);
                button.dataset.copied = str.headinglinkcopied;
                setTimeout(() => delete button.dataset.copied, 2000);
            } catch (e) {
                window.location.hash = h.id;
            }
        });
        h.appendChild(button);
    });
};

/**
 * Start the active perks.
 *
 * @param {Object} perks Active perks (keys of theme_lyra\local\perks::DEFAULTS).
 * @param {Array} links Links of the quick navigation.
 */
export const init = async(perks, links = []) => {
    const pending = new Pending('theme_lyra/perks:init');
    const values = await getStrings(STRINGS.map((key) => ({key, component: 'theme_lyra'})));
    STRINGS.forEach((key, i) => {
        str[key] = values[i];
    });
    if (perks.password || perks.capslock) {
        passwords(perks);
    }
    if (perks.palette) {
        palette(links);
    }
    if (perks.readingprogress) {
        readingProgress();
    }
    if (perks.externallinks) {
        externalLinks();
    }
    if (perks.headinglinks) {
        headingLinks();
    }
    pending.resolve();
};
