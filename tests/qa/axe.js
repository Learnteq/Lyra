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
// Accessibility check with axe-core (WCAG 2.0 to 2.2, A and AA) in light and dark mode,
// optionally also at phone width. Usage: node axe.js [--mobile] [out.json]
// Exit code 1 when violations are found.

const fs = require('fs');
const {browserType, config, dismissPopups, goto, login} = require('./lib');

const AXE = fs.readFileSync(require.resolve('axe-core/axe.min.js'), 'utf8');
const mobile = process.argv.includes('--mobile');
const out = process.argv.slice(2).find((a) => a.endsWith('.json')) || 'axe-results.json';

(async() => {
    const cfg = config();
    const browser = await browserType().launch();
    const results = [];
    for (const scheme of ['light', 'dark']) {
        const contexts = {};
        for (const target of cfg.pages) {
            const key = target.user || 'visitor';
            if (!contexts[key]) {
                contexts[key] = await browser.newContext({
                    viewport: mobile ? {width: 390, height: 844} : {width: 1366, height: 900},
                    colorScheme: scheme,
                });
                const p = await contexts[key].newPage();
                await login(p, cfg, target.user);
                await p.close();
            }
            const page = await contexts[key].newPage();
            await goto(page, cfg.base + target.path);
            await dismissPopups(page);
            if (scheme === 'dark' && await page.evaluate(() => document.documentElement.getAttribute('data-bs-theme')) !== 'dark') {
                // Colour mode switched off on the site: this pass checks the light page again.
                console.log(`Warnung: ${target.name} ist im dunklen Durchlauf hell (Farbmodus der Site aus, siehe README)`);
            }
            await page.addScriptTag({content: AXE});
            const r = await page.evaluate(async() => await window.axe.run(document, {
                runOnly: {type: 'tag', values: ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa']},
                resultTypes: ['violations'],
            }));
            for (const v of r.violations) {
                for (const n of v.nodes) {
                    results.push({scheme, page: target.name, id: v.id, impact: v.impact, target: n.target.join(' '),
                        html: n.html.slice(0, 180)});
                }
            }
            await page.close();
        }
        for (const c of Object.values(contexts)) {
            await c.close();
        }
    }
    await browser.close();
    fs.writeFileSync(out, JSON.stringify(results, null, 1));
    const byrule = {};
    results.forEach((r) => {
        byrule[r.id] = (byrule[r.id] || 0) + 1;
    });
    console.log(`${cfg.pages.length} pages x 2 colour schemes${mobile ? ' (phone width)' : ''}: ${results.length} violations`,
        results.length ? JSON.stringify(byrule) : '');
    process.exit(results.length ? 1 : 0);
})();
