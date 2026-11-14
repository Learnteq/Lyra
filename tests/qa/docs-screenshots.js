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
// Screenshots for the user guides: German interface, numbered markers on the elements a step
// refers to. Run against a test site with demo content after every change, so that the guides
// always show the current version. Usage: node docs-screenshots.js [shots.json] [outdir]
// Default shots: docs-shots.lernende.json, default outdir: ../../docs/images/lernende.
// Admin guide: node docs-screenshots.js docs-shots.admin.json ../../docs/images/admin

const fs = require('fs');
const path = require('path');
const {browserType, config, dismissPopups, goto, login} = require('./lib');

const shotsfile = process.argv[2] || path.join(__dirname, 'docs-shots.lernende.json');
const outdir = process.argv[3] || path.join(__dirname, '..', '..', 'docs', 'images', 'lernende');

/**
 * Draw numbered markers around elements. Each marker is a rounded frame with a badge.
 *
 * @param {Object} page Playwright page.
 * @param {Array} marks List of {selector, n}.
 */
const mark = async(page, marks) => {
    await page.evaluate((items) => {
        // Markers inside an open dialog are drawn into the dialog: dialogs sit in the top layer.
        const hostFor = (el) => {
            const dialog = el.closest('dialog[open]');
            const parent = dialog || document.body;
            let host = parent.querySelector(':scope > .lyra-docs-marks');
            if (!host) {
                host = document.createElement('div');
                host.className = 'lyra-docs-marks';
                host.style.cssText = 'position:absolute;inset:0;pointer-events:none;z-index:2147483647;overflow:visible';
                parent.appendChild(host);
            }
            const origin = dialog ? dialog.getBoundingClientRect() : {left: -window.scrollX, top: -window.scrollY};
            return {host, dx: -origin.left, dy: -origin.top};
        };
        for (const {selector, n} of items) {
            const el = [...document.querySelectorAll(selector)].find((e) => e.getClientRects().length);
            if (!el) {
                continue;
            }
            const r = el.getBoundingClientRect();
            const {host, dx, dy} = hostFor(el);
            const box = document.createElement('div');
            box.style.cssText = 'position:absolute;border:3px solid #f59e0b;border-radius:10px;box-shadow:0 0 0 3px rgba(255,255,255,.85)';
            box.style.left = (r.left + dx - 5) + 'px';
            box.style.top = (r.top + dy - 5) + 'px';
            box.style.width = (r.width + 10) + 'px';
            box.style.height = (r.height + 10) + 'px';
            const badge = document.createElement('div');
            badge.textContent = n;
            badge.style.cssText = 'position:absolute;width:26px;height:26px;border-radius:50%;background:#f59e0b;color:#111;'
                + 'font:700 15px/26px Arial,sans-serif;text-align:center;box-shadow:0 0 0 2px #fff';
            // Keep the badge inside the page, also for elements at the very top or left.
            badge.style.left = Math.max(2, r.left + dx - 18) + 'px';
            badge.style.top = Math.max(2, r.top + dy - 18) + 'px';
            host.appendChild(box);
            host.appendChild(badge);
        }
    }, marks);
};

/**
 * Run the steps of a shot.
 *
 * @param {Object} page Playwright page.
 * @param {Array} steps List of {click}, {press}, {type}, {wait}, {scroll}, {hide}.
 */
const run = async(page, steps) => {
    for (const step of steps || []) {
        if (step.click) {
            await page.locator(step.click).first().click();
        } else if (step.press) {
            await page.keyboard.press(step.press);
        } else if (step.type) {
            await page.keyboard.type(step.type);
        } else if (step.scroll) {
            await page.locator(step.scroll).first().evaluate((el) => {
                el.scrollIntoView({block: 'start', behavior: 'instant'});
                window.scrollBy({top: -150, behavior: 'instant'}); // Room for the fixed header and the heading.
            });
        } else if (step.hide) {
            // Leave out page furniture that does not belong to the step (ticker, announcement).
            await page.evaluate((sel) => document.querySelectorAll(sel).forEach((el) => {
                el.style.display = 'none';
            }), step.hide);
        }
        await page.waitForTimeout(step.wait || 400);
    }
};

(async() => {
    const cfg = config();
    const shots = JSON.parse(fs.readFileSync(shotsfile, 'utf8'));
    fs.mkdirSync(outdir, {recursive: true});
    const browser = await browserType().launch();
    let failed = 0;
    for (const shot of shots) {
        const viewport = shot.mobile ? {width: 390, height: 844} : {width: 1280, height: shot.height || 800};
        const ctx = await browser.newContext({viewport, deviceScaleFactor: 1, locale: 'de-DE'});
        const page = await ctx.newPage();
        try {
            await login(page, cfg, shot.user || null);
            await goto(page, cfg.base + shot.path);
            await dismissPopups(page);
            await run(page, shot.steps);
            await mark(page, shot.marks || []);
            const options = {path: path.join(outdir, shot.file)};
            if (shot.clip) {
                const el = page.locator(shot.clip).first();
                const box = await el.boundingBox();
                const pad = shot.pad === undefined ? 24 : shot.pad;
                options.clip = {x: Math.max(0, box.x - pad), y: Math.max(0, box.y - pad),
                    width: Math.min(viewport.width, box.width + 2 * pad), height: box.height + 2 * pad};
                // Full page shots enlarge the window, which can move fixed and centred parts away from
                // their marks; only use them when the area does not fit into the window.
                options.fullPage = options.clip.y + options.clip.height > viewport.height;
            }
            await page.screenshot(options);
            console.log('ok     ' + shot.file);
        } catch (e) {
            failed++;
            console.log('FEHLER ' + shot.file + ': ' + e.message.split('\n')[0]);
        }
        await ctx.close();
    }
    await browser.close();
    process.exit(failed ? 1 : 0);
})();
