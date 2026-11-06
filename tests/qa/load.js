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
// Simple load test for visitor pages: N requests with C concurrent clients per page.
// Usage: node load.js [out.json]. Absolute numbers depend on the server; compare runs on the same server.

const fs = require('fs');
const {config} = require('./lib');

(async() => {
    const cfg = config();
    const n = cfg.load.requests;
    const c = cfg.load.concurrency;
    const out = {};
    let failed = 0;
    for (const path of cfg.load.pages) {
        for (let i = 0; i < 5; i++) {
            await fetch(cfg.base + path).then((r) => r.text());
        }
        const times = [];
        let errors = 0;
        let next = 0;
        const start = Date.now();
        await Promise.all(Array.from({length: c}, async() => {
            while (next < n) {
                next++;
                const t = performance.now();
                try {
                    const r = await fetch(cfg.base + path);
                    await r.text();
                    errors += r.status === 200 ? 0 : 1;
                } catch (e) {
                    errors++;
                }
                times.push(performance.now() - t);
            }
        }));
        times.sort((a, b) => a - b);
        out[path] = {
            perSecond: +(n / ((Date.now() - start) / 1000)).toFixed(1),
            medianMs: Math.round(times[Math.floor(n * 0.5)]),
            p95Ms: Math.round(times[Math.floor(n * 0.95)]),
            errors,
        };
        failed += errors;
        console.log(path, JSON.stringify(out[path]));
    }
    fs.writeFileSync(process.argv[2] || 'load-results.json', JSON.stringify(out, null, 1));
    process.exit(failed ? 1 : 0);
})();
