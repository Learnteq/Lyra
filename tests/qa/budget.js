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
// Performance budget for visitor pages:
// - theme stylesheet size (gzip) and web fonts loaded per page;
// - server response time (median and 95th percentile of sequential requests);
// - no request to any other host (privacy: Lyra loads nothing from outside).
// Usage: node budget.js [out.json]. Exit code 1 when a budget is exceeded or an external request is made.

const fs = require('fs');
const zlib = require('zlib');
const {browserType, config} = require('./lib');

const percentile = (values, p) => {
    const sorted = [...values].sort((a, b) => a - b);
    return sorted[Math.min(sorted.length - 1, Math.floor(p * sorted.length))];
};

(async() => {
    const cfg = config();
    const budget = cfg.budget;
    const base = new URL(cfg.base);
    const results = [];
    const check = (ok, what, value) => {
        results.push({ok, what, value});
        console.log(`${ok ? 'OK  ' : 'FAIL'} ${what}: ${value}`);
    };
    const browser = await browserType().launch();
    const page = await (await browser.newContext({viewport: {width: 1366, height: 900}})).newPage();

    for (const path of budget.pages) {
        const external = new Set();
        const fonts = [];
        const listener = (request) => {
            const url = new URL(request.url());
            if (!['data:', 'blob:'].includes(url.protocol) && url.host !== base.host) {
                external.add(url.host);
            }
            if (request.resourceType() === 'font') {
                fonts.push(request.url());
            }
        };
        page.on('request', listener);
        await page.goto(cfg.base + path, {waitUntil: 'networkidle'});
        page.off('request', listener);
        check(external.size === 0, `${path}: keine externen Anfragen`, external.size ? [...external].join(', ') : 'keine');

        // Fonts: count and gzip-independent size (woff2 is already compressed).
        let fontbytes = 0;
        for (const url of new Set(fonts)) {
            const body = await (await page.request.get(url)).body();
            fontbytes += body.length;
        }
        check(fontbytes / 1024 <= budget.fontKB, `${path}: Schriften`, `${Math.round(fontbytes / 1024)} KB (Budget ${budget.fontKB} KB)`);

        // Response time of the page itself, sequential requests.
        const times = [];
        for (let i = 0; i < budget.requests; i++) {
            const start = Date.now();
            await page.request.get(cfg.base + path);
            times.push(Date.now() - start);
        }
        const p95 = percentile(times, .95);
        check(p95 <= budget.p95Ms, `${path}: Antwortzeit`, `Median ${percentile(times, .5)} ms, p95 ${p95} ms (Budget ${budget.p95Ms} ms)`);
    }

    // Theme stylesheet, compressed.
    await page.goto(cfg.base + budget.pages[0]);
    const css = await page.evaluate(() => [...document.querySelectorAll('link[rel=stylesheet]')]
        .map((l) => l.href).filter((h) => h.includes('/theme/styles.php/')));
    let cssgzip = 0;
    for (const url of css) {
        cssgzip += zlib.gzipSync(await (await page.request.get(url)).body(), {level: 9}).length;
    }
    check(cssgzip / 1024 <= budget.cssGzipKB, 'Theme-CSS (gzip)', `${Math.round(cssgzip / 1024)} KB (Budget ${budget.cssGzipKB} KB)`);

    await browser.close();
    const failed = results.filter((r) => !r.ok).length;
    fs.writeFileSync(process.argv[2] || 'budget-results.json', JSON.stringify({failed, results}, null, 2));
    console.log(`${results.length} Prüfungen, ${failed} über Budget`);
    process.exit(failed ? 1 : 0);
})();
