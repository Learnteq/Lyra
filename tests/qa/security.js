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
// Security checks against a running site:
// - access control: every protected page and the draft web service per role (guest, learner, teacher);
//   the administrator is the control: each page must be reachable for them, so a wrong marker cannot hide a hole;
// - reflected input: hostile values in public search parameters never come back unescaped.
// Usage: node security.js [out.json]. Exit code 1 on any finding.

const fs = require('fs');
const {browserType, config, login} = require('./lib');

const HOSTILE = '"><script>alert(1)</script><img src=x onerror=alert(2)>';

(async() => {
    const cfg = config();
    const sec = cfg.security;
    const findings = [];
    const results = [];
    const report = (ok, what, detail = '') => {
        results.push({ok, what, detail});
        if (!ok) {
            findings.push(what);
        }
        console.log(`${ok ? 'OK  ' : 'FAIL'} ${what}${detail ? ' (' + detail + ')' : ''}`);
    };
    const browser = await browserType().launch();

    for (const role of ['admin', ...sec.roles]) {
        const control = role === 'admin';
        const page = await (await browser.newContext()).newPage();
        if (role !== 'guest') {
            await login(page, cfg, role);
        }
        for (const [path, marker] of sec.protected) {
            const url = cfg.base + path.replace('{pageid}', sec.pageid).replace('{formpageid}', sec.formpageid);
            const response = await page.goto(url).catch(() => null);
            const status = response ? response.status() : 0;
            const tologin = page.url().includes('/login/');
            // Granted means: no error status, not sent to the login page, and the page shows its working element.
            const granted = status < 400 && !tologin && await page.locator(marker).count() > 0;
            if (control) {
                report(granted, `admin (Gegenprobe): ${path} erreichbar`, granted ? '' : `Status ${status}, Merkmal ${marker} fehlt`);
            } else {
                report(!granted, `${role}: ${path} verweigert`, granted ? 'ZUGRIFF' : (tologin ? 'Anmeldung verlangt' : `Status ${status}`));
            }
        }
        if (role !== 'guest' && !control) {
            await page.goto(cfg.base + '/my/');
            const result = await page.evaluate(async([base, id]) => {
                const response = await fetch(`${base}/lib/ajax/service.php?sesskey=${M.cfg.sesskey}&info=local_lyra_save_draft`, {
                    method: 'POST',
                    body: JSON.stringify([{index: 0, methodname: 'local_lyra_save_draft',
                        args: {pageid: +id, document: '{"sections":[]}', note: 'security check'}}]),
                });
                return response.text();
            }, [cfg.base, sec.pageid]);
            const allowed = /"error":false/.test(result);
            report(!allowed, `${role}: Web-Dienst local_lyra_save_draft verweigert`, (result.match(/"errorcode":"([a-z_]+)"/) || [])[1] || '');
        }
        await page.context().close();
    }

    // Reflected input on public pages.
    const guest = await (await browser.newContext()).newPage();
    for (const path of sec.reflect) {
        const url = cfg.base + path.replace('{value}', encodeURIComponent(HOSTILE));
        await guest.goto(url);
        const html = await guest.content();
        const leaked = html.includes('<script>alert(1)') || html.includes('<img src=x');
        report(!leaked, `Eingabe maskiert: ${path.split('?')[0]}`);
    }

    await browser.close();
    fs.writeFileSync(process.argv[2] || 'security-results.json', JSON.stringify({findings, results}, null, 2));
    console.log(`${results.length} Prüfungen, ${findings.length} Befunde`);
    process.exit(findings.length ? 1 : 0);
})();
