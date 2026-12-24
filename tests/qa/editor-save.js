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

// Saving in the builder and the customizer: nothing typed is lost and nobody else's change is overwritten.
// Usage: node editor-save.js (page widgets.editor of the configuration; the customizer colours are restored).

const {browserType, config, goto, login} = require('./lib');

const DELAY = 2500;
let checks = 0;
let failed = 0;

const check = (ok, name) => {
    checks++;
    failed += ok ? 0 : 1;
    // eslint-disable-next-line no-console
    console.log((ok ? 'OK     ' : 'FEHLER ') + name);
};

/**
 * Run a check on its own, so that one failure does not hide the others.
 *
 * @param {String} name Name.
 * @param {Function} body Returns [found, expected].
 */
const attempt = async(name, body) => {
    try {
        const [found, expected] = (await body()).map((v) => JSON.stringify(v));
        check(found === expected, name + (found === expected ? '' : `: ${found} statt ${expected}`));
    } catch (e) {
        check(false, name + ': ' + e.message.split('\n')[0]);
    }
};

(async() => {
    const cfg = config();
    const browser = await browserType().launch();
    const context = await browser.newContext();
    const open = async(path) => {
        const page = await context.newPage();
        page.setDefaultTimeout(60000);
        page.on('dialog', (dialog) => dialog.accept());
        await goto(page, cfg.base + path);
        return page;
    };
    const first = await context.newPage();
    first.setDefaultTimeout(60000);
    await login(first, cfg, 'admin');
    await first.close();

    // Slow answers of one web service, so that there is time to type.
    const slow = (page, method) => page.route((url) => url.href.includes('service.php') && url.href.includes(method),
        async(route) => {
            await new Promise((resolve) => setTimeout(resolve, DELAY));
            await route.continue();
        });
    const answer = (page, method) => page.waitForResponse((r) => r.url().includes(method));
    // The page has worked through the answers: Moodle's own list of pending scripts is empty.
    const settle = async(page) => {
        await page.waitForTimeout(500);
        await page.waitForFunction(() => M.util.pending_js.length === 0);
    };

    // Builder.
    const field = '[data-region="form"] [data-panel="content"] input[type="text"][data-path]';
    const editor = async() => {
        const page = await open(cfg.widgets.editor);
        await page.locator('[data-region="sections"] > li').first().locator('[data-action="select"]').click();
        await page.locator(field).first().waitFor();
        return page;
    };
    const value = (page) => page.locator(field).first().inputValue();
    const dirty = (page) => page.locator('[data-region="status"].is-dirty').count();
    const stored = async() => {
        const page = await editor();
        const text = await value(page);
        await page.close();
        return text;
    };
    const stamp = Date.now();

    await attempt('Editor: Eingaben während des Speicherns bleiben und gelten als ungespeichert', async() => {
        const page = await editor();
        await slow(page, 'local_lyra_save_draft');
        await page.locator(field).first().fill('Eins ' + stamp);
        const done = answer(page, 'local_lyra_save_draft');
        await page.click('[data-action="save"]');
        await page.waitForTimeout(500);
        await page.locator(field).first().fill('Zwei ' + stamp);
        // Leave the field: Chromium happens to rescue the text of a field that still has the focus.
        await page.locator(field).first().press('Tab');
        await done;
        await settle(page);
        const found = [await value(page), await dirty(page)];
        await page.close();
        return [found, ['Zwei ' + stamp, 1]];
    });
    await attempt('Editor: zweimal schnell speichern meldet keinen Konflikt', async() => {
        const page = await editor();
        await slow(page, 'local_lyra_save_draft');
        let answers = 0;
        page.on('response', (r) => {
            answers += r.url().includes('local_lyra_save_draft') ? 1 : 0;
        });
        await page.locator(field).first().fill('Drei ' + stamp);
        await page.click('[data-action="save"]');
        await page.locator(field).first().fill('Vier ' + stamp);
        await page.click('[data-action="save"]');
        for (let i = 0; i < 100 && answers < 2; i++) {
            await page.waitForTimeout(300);
        }
        await settle(page);
        const found = [await dirty(page), await page.locator('.moodle-exception-message:visible, .modal.show').count()];
        await page.close();
        return [[answers, ...found, await stored()], [2, 0, 0, 'Vier ' + stamp]];
    });
    await attempt('Editor: ein älterer Stand überschreibt den neueren Entwurf nicht', async() => {
        const one = await editor();
        const two = await editor();
        for (const [page, text] of [[one, 'Fünf '], [two, 'Sechs ']]) {
            await page.locator(field).first().fill(text + stamp);
            const done = answer(page, 'local_lyra_save_draft');
            await page.click('[data-action="save"]');
            await done;
            await settle(page);
        }
        const found = [await two.locator('.moodle-exception-message:visible, .modal.show').count(), await value(two)];
        await one.close();
        await two.close();
        return [[...found, await stored()], [1, 'Sechs ' + stamp, 'Fünf ' + stamp]];
    });

    // Customizer.
    const colours = '.lyra-cz__colour input[type="text"]';
    const customizer = () => open('/theme/lyra/customizer.php');
    const colour = (page, index) => page.locator(colours).nth(index);
    const save = async(page) => {
        const done = answer(page, 'theme_lyra_customizer_save');
        await page.click('[data-action="save"]');
        await done;
        await settle(page);
    };
    const start = await customizer();
    const before = [await colour(start, 0).inputValue(), await colour(start, 1).inputValue()];
    await start.close();

    await attempt('Customizer: Zurücksetzen nach dem Speichern zeigt den gespeicherten Stand', async() => {
        const page = await customizer();
        await colour(page, 0).fill('#123456');
        await save(page);
        await page.click('[data-action="reset"]');
        const found = await colour(page, 0).inputValue();
        await page.close();
        return [found, '#123456'];
    });
    await attempt('Customizer: fremde Änderungen bleiben beim Speichern erhalten', async() => {
        const one = await customizer();
        const two = await customizer();
        await colour(one, 0).fill('#234567');
        await save(one);
        await colour(two, 1).fill('#345678');
        await save(two);
        await one.close();
        await two.close();
        const page = await customizer();
        const found = [await colour(page, 0).inputValue(), await colour(page, 1).inputValue()];
        await page.close();
        return [found, ['#234567', '#345678']];
    });
    await attempt('Customizer: Änderungen während des Speicherns gelten als ungespeichert', async() => {
        const page = await customizer();
        await slow(page, 'theme_lyra_customizer_save');
        await colour(page, 0).fill('#456789');
        const done = answer(page, 'theme_lyra_customizer_save');
        await page.click('[data-action="save"]');
        await page.waitForTimeout(500);
        await colour(page, 0).fill('#56789a');
        // Now the status says "unsaved", and it has to stay that way.
        const unsaved = await page.locator('[data-region="status"]').textContent();
        await done;
        await settle(page);
        const found = await page.locator('[data-region="status"]').textContent();
        await page.close();
        return [found, unsaved];
    });

    // Put the colours back.
    const end = await customizer();
    await colour(end, 0).fill(before[0] || '#000000');
    await colour(end, 1).fill(before[1] || '#000000');
    await colour(end, 0).fill(before[0]);
    await colour(end, 1).fill(before[1]);
    await save(end);
    await end.reload();
    check(await colour(end, 0).inputValue() === before[0] && await colour(end, 1).inputValue() === before[1],
        'Customizer: Farben wiederhergestellt');
    await browser.close();
    // eslint-disable-next-line no-console
    console.log(`${checks} Prüfungen, ${failed} fehlgeschlagen`);
    process.exit(failed ? 1 : 0);
})();
