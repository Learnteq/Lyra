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
//
// @copyright 2026 Learnteq UG (haftungsbeschränkt)
// @license   https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later

// Keyboard check: tab order, visible focus, focus not obscured, no traps, plus Lyra widgets
// (command palette, tabs, FAQ, ticker, editor library). Usage: node keyboard.js [out.json]
// Exit code 1 when a problem is found.
//
// Known limit: when focus moves into an iframe (editor and customizer previews) the check only
// sees the iframe element; the focused element inside the preview has its own focus ring.

const fs = require('fs');
const {browserType, config, dismissPopups, goto, login} = require('./lib');

const MAXTABS = 80;

// Describe the focused element: visibility, focus indicator and whether something covers it.
const probe = () => {
    const el = document.activeElement;
    if (!el || el === document.body || el.tagName === 'IFRAME') {
        return null;
    }
    const name = (el.getAttribute('aria-label') || el.textContent || el.value || el.name || el.id || '')
        .trim().replace(/\s+/g, ' ').slice(0, 40);
    const r = el.getBoundingClientRect();
    const hasRing = (cs) => (cs.outlineStyle !== 'none' && parseFloat(cs.outlineWidth) > 0) || cs.boxShadow !== 'none';
    const cs = getComputedStyle(el);
    const wrapper = el.closest(':focus-within:not(:focus)');
    // Test the first line box: a link that wraps has a bounding box spanning other content.
    const box = el.getClientRects()[0] || r;
    const x = Math.min(Math.max(box.left + box.width / 2, 1), window.innerWidth - 1);
    const y = Math.min(Math.max(box.top + Math.min(box.height / 2, 10), 1), window.innerHeight - 1);
    const hit = document.elementFromPoint(x, y);
    const covered = hit && !el.contains(hit) && !hit.contains(el) && !(hit.closest('label') && el.closest('label') === hit.closest('label'));
    return {
        key: el.tagName + '#' + el.id + '|' + name + '|' + Math.round(r.x) + ',' + Math.round(r.y),
        tag: el.tagName.toLowerCase(),
        name,
        visible: r.width > 0 && r.height > 0 && cs.visibility !== 'hidden',
        // Menu pills draw the focus ring on ::before (theme_lyra _states.scss).
        ring: hasRing(cs) || hasRing(getComputedStyle(el, '::before')) || (wrapper && hasRing(getComputedStyle(wrapper))),
        onscreen: r.bottom > 0 && r.top < window.innerHeight && r.right > 0 && r.left < window.innerWidth,
        coveredby: covered ? hit.tagName.toLowerCase() + '.' + String(hit.className).split(' ').slice(0, 2).join('.') : '',
        skip: el.matches('.sr-only-focusable, .visually-hidden-focusable, [href="#maincontent"]'),
    };
};

/**
 * Tab through a page and collect problems.
 *
 * @param {Object} page Playwright page.
 * @returns {Object}
 */
const tabThrough = async(page) => {
    // Start at the top of the document, also after a closed popup moved the focus.
    await page.evaluate(() => {
        document.documentElement.tabIndex = -1;
        document.documentElement.focus();
        document.documentElement.removeAttribute('tabindex');
    });
    const issues = [];
    const seen = new Set();
    let first = null;
    for (let i = 0; i < MAXTABS; i++) {
        await page.keyboard.press('Tab');
        await page.waitForTimeout(350);
        const info = await page.evaluate(probe);
        if (!info) {
            continue;
        }
        first = first || info;
        if (seen.has(info.key)) {
            if (seen.size < 3) {
                issues.push('Fokusfalle bei "' + info.name + '"');
            }
            break;
        }
        seen.add(info.key);
        if (!info.visible) {
            issues.push(`unsichtbares Element fokussiert: ${info.tag} "${info.name}"`);
        } else if (!info.ring) {
            issues.push(`kein sichtbarer Fokus: ${info.tag} "${info.name}"`);
        } else if (!info.onscreen) {
            issues.push(`Fokus ausserhalb des sichtbaren Bereichs: ${info.tag} "${info.name}"`);
        } else if (info.coveredby) {
            issues.push(`Fokus verdeckt von ${info.coveredby}: ${info.tag} "${info.name}"`);
        }
    }
    return {stops: seen.size, skipLinkFirst: !!(first && first.skip), issues};
};

/**
 * Check the interactive Lyra widgets.
 *
 * @param {Object} page Playwright page (logged in as admin).
 * @param {Object} cfg Configuration.
 * @returns {Array}
 */
const widgets = async(page, cfg) => {
    const out = [];
    const check = (name, ok) => out.push({name, ok: !!ok});
    const focusInDialog = () => page.evaluate(() => !!document.activeElement.closest('dialog, [role="dialog"], .modal'));

    await goto(page, cfg.base + cfg.widgets.palette);
    await dismissPopups(page);
    await page.keyboard.press('Control+k');
    // The palette loads the own courses and its template first: on a slow server that takes longer than a fixed pause.
    await page.waitForFunction(() => !!document.activeElement.closest('dialog, [role="dialog"], .modal'),
        null, {timeout: 5000}).catch(() => null);
    check('Befehlspalette öffnet mit Strg+K', await focusInDialog());
    await page.keyboard.press('Escape');
    await page.waitForTimeout(300);
    check('Befehlspalette schliesst mit Escape', !(await focusInDialog()));

    await goto(page, cfg.base + cfg.widgets.landingpage);
    await dismissPopups(page);
    const tab = page.locator('[data-region="lyra-tabs"] [role="tab"]').first();
    if (await tab.count()) {
        await tab.focus();
        await page.keyboard.press('ArrowRight');
        await page.waitForTimeout(200);
        check('Tabs: Pfeiltaste wechselt Tab', await page.evaluate(() => document.activeElement.getAttribute('role') === 'tab'
            && document.activeElement.getAttribute('aria-selected') === 'true'
            && document.activeElement !== document.querySelector('[data-region="lyra-tabs"] [role="tab"]')));
    }
    const summary = page.locator('[data-lyra-type="faq"] summary').first();
    if (await summary.count()) {
        await summary.focus();
        await page.keyboard.press('Enter');
        check('FAQ: Enter öffnet die Antwort', await summary.evaluate((s) => s.parentElement.open));
    }
    const pause = page.locator('.lyra-ticker [data-action="lyra-ticker-toggle"]').first();
    if (await pause.count()) {
        await pause.focus();
        const before = await pause.getAttribute('aria-pressed');
        await page.keyboard.press('Space');
        await page.waitForTimeout(100);
        check('Ticker: Pause per Leertaste', before !== await pause.getAttribute('aria-pressed'));
    }

    await goto(page, cfg.base + cfg.widgets.editor);
    await dismissPopups(page);
    const library = page.locator('[data-action="library"]').first();
    if (await library.count()) {
        await library.focus();
        await page.keyboard.press('Enter');
        await page.waitForTimeout(400);
        check('Editor: Bibliothek öffnet per Enter', await focusInDialog());
        await page.keyboard.press('Escape');
        await page.waitForTimeout(400);
        check('Editor: Escape gibt den Fokus zurück', await page.evaluate(() => document.activeElement.matches('[data-action="library"]')));
    }
    return out;
};

(async() => {
    const cfg = config();
    const browser = await browserType().launch();
    const report = [];
    for (const target of cfg.pages) {
        const ctx = await browser.newContext({viewport: {width: 1280, height: 800}});
        const page = await ctx.newPage();
        const errors = [];
        page.on('pageerror', (e) => errors.push(e.message));
        await login(page, cfg, target.user);
        await goto(page, cfg.base + target.path);
        await dismissPopups(page);
        report.push({page: target.name, ...(await tabThrough(page)), errors});
        await ctx.close();
    }
    const ctx = await browser.newContext({viewport: {width: 1280, height: 800}});
    const page = await ctx.newPage();
    await login(page, cfg, 'admin');
    const widgetResults = await widgets(page, cfg);
    await browser.close();

    let problems = 0;
    for (const r of report) {
        problems += r.issues.length + r.errors.length;
        console.log(`${r.page}: ${r.stops} Tabstopps, Skip-Link zuerst: ${r.skipLinkFirst ? 'ja' : 'nein'}`
            + (r.issues.length || r.errors.length ? '\n  ' + [...r.issues, ...r.errors].join('\n  ') : ''));
    }
    for (const w of widgetResults) {
        problems += w.ok ? 0 : 1;
        console.log((w.ok ? 'OK    ' : 'FEHLER') + ' ' + w.name);
    }
    fs.writeFileSync(process.argv[2] || 'keyboard-results.json', JSON.stringify({report, widgets: widgetResults}, null, 1));
    process.exit(problems ? 1 : 0);
})();
