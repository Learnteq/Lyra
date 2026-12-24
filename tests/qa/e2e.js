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
// End to end flows in a real browser: learner pages, an assignment submission, a file upload, a quiz attempt,
// a forum post, the grade and written feedback, teacher pages (edit mode, grading, quiz editing) and the builder
// (template picker, library, variants, save).
// Usage: node e2e.js [out.json]. Exit code 1 on any failed check or JavaScript error.

const fs = require('fs');
const {browserType, config, dismissPopups, login} = require('./lib');

(async() => {
    const cfg = config();
    const e2e = cfg.e2e;
    const results = [];
    const shots = process.env.LYRA_QA_SHOTS || '.';
    let current = null;
    const check = (ok, what, detail = '') => {
        results.push({ok, what, detail});
        console.log(`${ok ? 'OK  ' : 'FAIL'} ${what}${detail ? ' (' + detail + ')' : ''}`);
        if (!ok && current) {
            // Evidence for the QA report: what the browser showed when the check failed.
            const file = `${shots}/e2e-fail-${results.length}.png`;
            current.screenshot({path: file, fullPage: false}).then(() => console.log(`     Bild: ${file}`)).catch(() => null);
        }
    };
    // Wait for a state instead of a fixed time (slow first requests after a cache purge or under load).
    const until = (page, selector, timeout = 30000) => page.waitForSelector(selector, {timeout}).then(() => true).catch(() => false);
    // Wait until Moodle has no pending JavaScript, as Behat does. On Moodle 5.3 the edit mode switch is
    // replaced by a React component after load; a click before that is lost.
    const settled = (page) => page.waitForFunction(() => window.M && M.util && M.util.pending_js.length === 0,
        null, {timeout: 20000}).catch(() => null);
    // Click the edit mode switch and wait for the reload it triggers.
    const switchmode = async(page) => {
        await settled(page);
        await Promise.all([page.waitForNavigation({timeout: 20000}).catch(() => null), page.locator('input[name=setmode]').click()]);
        await page.waitForLoadState('load');
    };
    const browser = await browserType().launch();

    // Learner flows: every page loads, shows its main element and throws no JavaScript error.
    const learner = await (await browser.newContext({viewport: {width: 1366, height: 900}, locale: 'de-DE'})).newPage();
    current = learner;
    const errors = [];
    learner.on('pageerror', (e) => errors.push(e.message));
    await login(learner, cfg, 'student');
    check(!learner.url().includes('/login/'), 'Lernende: Anmeldung');
    for (const [name, path, selector] of e2e.learner) {
        const response = await learner.goto(cfg.base + path);
        await dismissPopups(learner);
        await learner.waitForTimeout(600);
        const found = await learner.locator(selector).count();
        check(response.status() < 400 && found > 0, `Lernende: ${name}`, found ? '' : `fehlt: ${selector}`);
    }
    // Submit an assignment (online text): write a new text, save, and find it as a submitted
    // submission on the assignment page. A new text on every run, so an old submission cannot pass.
    if (e2e.submit) {
        const text = 'QA-Abgabe ' + Date.now();
        await learner.goto(cfg.base + e2e.submit + '&action=editsubmission');
        await dismissPopups(learner);
        let submitted = false;
        let detail = 'kein Textfeld';
        // The text editor (TinyMCE) replaces the hidden text area with a frame.
        if (await until(learner, '#id_onlinetext_editor_ifr', 30000)) {
            await settled(learner);
            await learner.frameLocator('#id_onlinetext_editor_ifr').locator('body').fill(text);
            await Promise.all([learner.waitForNavigation({timeout: 30000}).catch(() => null), learner.click('#id_submitbutton')]);
            await learner.goto(cfg.base + e2e.submit);
            const status = await learner.locator('.submissionstatussubmitted').count();
            const shown = (await learner.locator('#region-main').innerText()).includes(text);
            submitted = status > 0 && shown;
            detail = `Status abgegeben: ${status > 0 ? 'ja' : 'nein'}, Text sichtbar: ${shown ? 'ja' : 'nein'}`;
        }
        check(submitted, 'Lernende: Aufgabe abgegeben', submitted ? '' : detail);
    }
    // Upload a file as a submission through the file picker: remove the file of the last run (one file
    // allowed), add a new file with a new name, save, and find the name on the assignment page.
    if (e2e.upload) {
        const name = `qa-upload-${Date.now()}.txt`;
        await learner.goto(cfg.base + e2e.upload + '&action=editsubmission');
        await dismissPopups(learner);
        await settled(learner);
        let step = 'Dateibereich';
        let uploaded = false;
        const files = learner.locator('.filemanager .fp-content .fp-file:visible');
        for (let i = 0; i < 3 && await files.count(); i++) {
            await files.first().click();
            await learner.locator('.fp-select .fp-file-delete:visible').click();
            await learner.locator('.modal.show .modal-footer .btn-primary, .fp-dlg .fp-dlg-butconfirm:visible').first().click();
            await learner.waitForTimeout(800);
        }
        const add = learner.locator('.filemanager .fp-btn-add a:visible');
        if (await add.count()) {
            step = 'Dateiauswahl';
            await add.first().click();
            const repo = learner.locator('.file-picker .fp-repo .fp-repo-name', {hasText: /hochladen|upload/i});
            if (await until(learner, '.file-picker .fp-repo-area', 15000) && await repo.count()) {
                // The picker opens with this form and loads it again on the click: a file put into the old one is lost.
                const reloaded = learner.waitForResponse((r) => r.url().includes('repository_ajax.php'), {timeout: 15000});
                await repo.first().click();
                await reloaded.catch(() => null);
                await learner.waitForTimeout(500);
                step = 'Hochladen';
                if (await until(learner, '.file-picker .fp-upload-form input[type=file]', 15000)) {
                    await learner.setInputFiles('.file-picker .fp-upload-form input[type=file]',
                        {name, mimeType: 'text/plain', buffer: Buffer.from('Lyra QA ' + name)});
                    await learner.locator('.file-picker .fp-upload-btn:visible').click();
                    if (await until(learner, `.filemanager .fp-content .fp-filename:text("${name}")`, 20000)) {
                        step = 'Speichern';
                        await Promise.all([learner.waitForNavigation({timeout: 30000}).catch(() => null),
                            learner.click('#id_submitbutton')]);
                        await learner.goto(cfg.base + e2e.upload);
                        uploaded = await learner.locator('.submissionstatussubmitted').count() > 0
                            && (await learner.locator('#region-main').innerText()).includes(name);
                    }
                }
            }
        }
        check(uploaded, 'Lernende: Datei als Abgabe hochgeladen', uploaded ? '' : `Abbruch bei: ${step}`);
    }
    // Take the quiz: start (or continue) an attempt, answer the true or false question correctly,
    // submit and confirm, then the review page shows the question as correct.
    if (e2e.quiz) {
        await learner.goto(cfg.base + e2e.quiz);
        await dismissPopups(learner);
        let step = 'Start';
        let correct = false;
        const start = learner.locator('#region-main form[action*="startattempt.php"] [type=submit]').first();
        if (await start.count()) {
            await Promise.all([learner.waitForNavigation({timeout: 30000}).catch(() => null), start.click()]);
            step = 'Frage';
            if (await until(learner, '.que.truefalse input[type=radio][value="1"]', 30000)) {
                await learner.locator('.que.truefalse input[type=radio][value="1"]').first().check();
                await Promise.all([learner.waitForNavigation({timeout: 30000}).catch(() => null), learner.click('#mod_quiz-next-nav')]);
                step = 'Abgeben';
                const finish = learner.locator('#region-main form[action*="processattempt.php"] [type=submit]').first();
                if (await until(learner, '#region-main form[action*="processattempt.php"] [type=submit]', 30000)) {
                    await settled(learner);
                    await finish.click();
                    step = 'Bestätigen';
                    if (await until(learner, '.modal [data-action="save"]', 15000)) {
                        await Promise.all([learner.waitForURL(/review\.php/, {timeout: 30000}).catch(() => null),
                            learner.click('.modal [data-action="save"]')]);
                        step = 'Auswertung';
                        correct = learner.url().includes('review.php') && await until(learner, '.que.truefalse.correct', 15000);
                    }
                }
            }
        }
        check(correct, 'Lernende: Test (Quiz) abgegeben und ausgewertet', correct ? '' : `Abbruch bei: ${step}`);
    }
    // Start a forum discussion with the form on the forum page, then open it from the list
    // and find the message. A new subject on every run, so an old discussion cannot pass.
    if (e2e.forum) {
        const subject = 'QA-Thema ' + Date.now();
        const message = 'QA-Beitrag ' + Date.now();
        await learner.goto(cfg.base + e2e.forum);
        await dismissPopups(learner);
        let step = 'Formular';
        let posted = false;
        const add = learner.locator('#region-main a[href="#collapseAddForm"]');
        if (await add.count()) {
            await settled(learner);
            await add.first().click();
            if (await until(learner, '#collapseAddForm #id_message_ifr', 30000)) {
                await settled(learner);
                await learner.fill('#collapseAddForm #id_subject', subject);
                await learner.frameLocator('#collapseAddForm #id_message_ifr').locator('body').fill(message);
                await Promise.all([learner.waitForNavigation({timeout: 30000}).catch(() => null),
                    learner.click('#collapseAddForm #id_submitbutton')]);
                step = 'Themenliste';
                await learner.goto(cfg.base + e2e.forum);
                const link = learner.locator('#region-main a', {hasText: subject});
                if (await link.count()) {
                    step = 'Beitrag';
                    await Promise.all([learner.waitForNavigation({timeout: 30000}).catch(() => null), link.first().click()]);
                    posted = (await learner.locator('#region-main').innerText()).includes(message);
                }
            }
        }
        check(posted, 'Lernende: Beitrag im Forum geschrieben', posted ? '' : `Abbruch bei: ${step}`);
    }
    check(errors.length === 0, 'Lernende: keine JavaScript-Fehler', errors[0] || '');

    // Teacher flows: editing mode on the course page, grading and quiz editing.
    let graded = '';
    let feedback = '';
    if (e2e.teacher) {
        const teacher = await (await browser.newContext({viewport: {width: 1366, height: 900}, locale: 'de-DE'})).newPage();
        current = teacher;
        const teachererrors = [];
        teacher.on('pageerror', (e) => teachererrors.push(e.message));
        await login(teacher, cfg, 'teacher');
        check(!teacher.url().includes('/login/'), 'Lehrende: Anmeldung');
        await teacher.goto(cfg.base + e2e.teacher.course);
        await dismissPopups(teacher);
        if (await teacher.locator('input[name=setmode]').count()) {
            await switchmode(teacher);
            const editing = await until(teacher, 'body.editing', 20000);
            check(editing && await teacher.locator('.add-section, [data-action="addSection"], .section-modchooser, .activity-add').count() > 0,
                'Lehrende: Bearbeitungsmodus der Kursseite');
            await switchmode(teacher);
            check(!(await teacher.locator('body.editing').count()), 'Lehrende: Bearbeitungsmodus wieder aus');
        } else {
            check(false, 'Lehrende: Schalter für den Bearbeitungsmodus', 'fehlt');
        }
        for (const [name, path, selector] of e2e.teacher.pages) {
            const response = await teacher.goto(cfg.base + path);
            await dismissPopups(teacher);
            const found = await until(teacher, selector, 20000);
            check(response.status() < 400 && found, `Lehrende: ${name}`, found ? '' : `fehlt: ${selector}`);
        }
        // Grade a submission in the grader view, save, and read the grade back after a reload.
        if (e2e.teacher.grade) {
            const field = '[data-region="grade-panel"] input[name="grade"]';
            await teacher.goto(cfg.base + e2e.teacher.grade);
            await dismissPopups(teacher);
            let saved = await until(teacher, field, 30000);
            // A value different from the current grade, so an unsaved form cannot pass the check.
            let value = '';
            if (saved) {
                await settled(teacher);
                const before = parseFloat((await teacher.inputValue(field)).replace(',', '.'));
                value = String(before === 7 ? 4 : 7);
                await teacher.fill(field, value);
                // Written feedback (feedback comments), new on every run like the grade.
                if (await teacher.locator('#id_assignfeedbackcomments_editor_ifr').count()) {
                    feedback = 'QA-Feedback ' + Date.now();
                    await teacher.frameLocator('#id_assignfeedbackcomments_editor_ifr').locator('body').fill(feedback);
                }
                await teacher.click('button[name="savechanges"]');
                await settled(teacher);
                await teacher.goto(cfg.base + e2e.teacher.grade);
                saved = await until(teacher, field, 30000);
            }
            const stored = saved ? parseFloat((await teacher.inputValue(field)).replace(',', '.')) : NaN;
            check(stored === Number(value), 'Lehrende: Note in der Bewertungsansicht gespeichert', `erwartet ${value}, gelesen ${stored}`);
            if (stored === Number(value)) {
                graded = value;
            }
        }
        check(teachererrors.length === 0, 'Lehrende: keine JavaScript-Fehler', teachererrors[0] || '');
    }

    // The learner finds the grade the teacher has just saved in their grades overview (user report),
    // in the row of the graded assignment. A new value on every run, so an old grade cannot pass.
    if (e2e.grades && graded) {
        current = learner;
        await learner.goto(cfg.base + e2e.grades.path);
        await dismissPopups(learner);
        const row = learner.locator('#region-main tr', {hasText: e2e.grades.item});
        const text = await row.count() ? await row.first().innerText() : '';
        const shown = new RegExp(`(^|[^0-9])${graded}[,.]00([^0-9]|$)`).test(text);
        check(shown, 'Lernende: Note in der Notenübersicht', shown ? '' : `erwartet ${graded} in der Zeile ${e2e.grades.item}`);
    }

    // The learner reads the teacher's written feedback on the assignment page.
    if (e2e.submit && feedback && graded) {
        current = learner;
        await learner.goto(cfg.base + e2e.submit);
        await dismissPopups(learner);
        const shown = (await learner.locator('#region-main').innerText()).includes(feedback);
        check(shown, 'Lernende: Feedback der Lehrkraft auf der Aufgabenseite', shown ? '' : `fehlt: ${feedback}`);
    }

    // Builder flows as administrator.
    const admin = await (await browser.newContext({viewport: {width: 1440, height: 900}, locale: 'de-DE'})).newPage();
    current = admin;
    const adminerrors = [];
    admin.on('pageerror', (e) => adminerrors.push(e.message));
    await login(admin, cfg, 'admin');

    // Template picker: every template card has a preview; a page is created from the Studio template.
    await admin.goto(cfg.base + '/local/lyra/manage.php?action=new');
    const cards = await admin.locator('input[name=preset]').count();
    const images = await admin.locator('.lyra-presetcard__media img').count();
    check(cards >= 2 && images === cards - 1, 'Builder: Vorlagen-Auswahl mit Vorschaubildern', `${cards} Karten, ${images} Bilder`);
    const slug = 'qa-e2e-' + Date.now();
    await admin.fill('#id_title', 'QA E2E ' + slug);
    await admin.fill('#id_slug', slug);
    await admin.locator('input[name=preset][value="' + e2e.template + '"]').check();
    await admin.click('#id_submitbutton');
    await admin.waitForURL(/edit\.php\?id=\d+/, {timeout: 30000}).catch(() => null);
    const pageid = (admin.url().match(/id=(\d+)/) || [])[1];
    check(Boolean(pageid), 'Builder: Seite aus Vorlage angelegt', admin.url().replace(cfg.base, ''));

    if (pageid) {
        await until(admin, '[data-region="sections"] > li');
        const frame = admin.frameLocator('[data-region="preview"]');
        await frame.locator('.lyra-section').first().waitFor({timeout: 30000}).catch(() => null);
        const sections = await admin.locator('[data-region="sections"] > li').count();
        check(sections >= 3, 'Builder: Bereiche der Vorlage im Editor', `${sections} Bereiche`);
        check(await frame.locator('.lyra-section').count() >= 3, 'Builder: Vorschau zeigt die Bereiche');

        // Library: insert a pattern.
        await admin.click('[data-action="library"]');
        await until(admin, `[data-action="insert"][data-key="${e2e.pattern}"]`, 15000);
        const card = admin.locator(`[data-action="insert"][data-key="${e2e.pattern}"]`);
        check(await card.count() === 1, `Builder: Muster ${e2e.pattern} in der Bibliothek`);
        if (await card.count()) {
            await card.click();
            await admin.waitForFunction((n) => document.querySelectorAll('[data-region="sections"] > li').length > n,
                sections, {timeout: 15000}).catch(() => null);
        }
        check(await admin.locator('[data-region="sections"] > li').count() === sections + 1, 'Builder: Muster eingefügt');

        // Variant: change the first section and back, the preview follows.
        await admin.click('[data-action="closeinspector"]').catch(() => null);
        await admin.locator('[data-region="sections"] > li').first().locator('[data-action="select"]').click();
        await admin.waitForTimeout(600);
        const variant = admin.locator('select[data-path="variant"]');
        const original = await variant.inputValue();
        const other = (await variant.locator('option').evaluateAll((o) => o.map((x) => x.value))).find((v) => v !== original);
        const before = await frame.locator(`.lyra-variant--${other}`).count();
        const follows = async(name, count) => {
            for (let i = 0; i < 50 && await frame.locator(`.lyra-variant--${name}`).count() !== count; i++) {
                await admin.waitForTimeout(200);
            }
        };
        await variant.selectOption(other);
        await follows(other, before + 1);
        const changed = await frame.locator(`.lyra-variant--${other}`).count();
        await variant.selectOption(original);
        await follows(other, before);
        check(changed === before + 1 && await frame.locator(`.lyra-variant--${other}`).count() === before
            && await frame.locator(`.lyra-variant--${original}`).count() > 0,
            'Builder: Variante ändern aktualisiert die Vorschau', `${original} -> ${other} -> ${original}`);

        // Save the draft.
        await admin.click('[data-action="save"]');
        await admin.waitForTimeout(2500);
        const status = (await admin.locator('[data-region="status"]').textContent() || '').trim();
        check(!/fehl|error|nicht/i.test(status) && status !== '', 'Builder: Entwurf gespeichert', status);

        // The saved draft renders in the preview page.
        await admin.goto(`${cfg.base}/local/lyra/page.php?slug=${slug}&preview=1`);
        check(await admin.locator('[data-region="lyra-page"] .lyra-section').count() >= sections + 1,
            'Builder: gespeicherter Entwurf in der Vorschau');
    }
    check(adminerrors.length === 0, 'Builder: keine JavaScript-Fehler', adminerrors[0] || '');

    await browser.close();
    const failed = results.filter((r) => !r.ok).length;
    fs.writeFileSync(process.argv[2] || 'e2e-results.json', JSON.stringify({failed, results}, null, 2));
    console.log(`${results.length} Prüfungen, ${failed} fehlgeschlagen`);
    process.exit(failed ? 1 : 0);
})();
