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

// Shared helpers of the Lyra QA scripts: configuration, login and popup handling.

const fs = require('fs');
const path = require('path');

/**
 * Read the configuration (LYRA_QA_CONFIG or config.json next to this file).
 *
 * @returns {Object}
 */
const config = () => {
    const file = process.env.LYRA_QA_CONFIG || path.join(__dirname, 'config.json');
    if (!fs.existsSync(file)) {
        throw new Error('Configuration missing: copy config.example.json to config.json and adapt it.');
    }
    const cfg = JSON.parse(fs.readFileSync(file, 'utf8'));
    cfg.base = (process.env.LYRA_QA_BASE || cfg.base).replace(/\/$/, '');
    return cfg;
};

/**
 * Close engagement popups: they open after a short delay and correctly take the focus.
 *
 * @param {Object} page Playwright page.
 */
const dismissPopups = async(page) => {
    await page.waitForTimeout(1200);
    for (let i = 0; i < 2; i++) {
        // Dialogs and Moodle's user tours (first visit of a page) hold the focus until they are closed.
        if (await page.evaluate(() => !!document.querySelector('.modal.show, dialog[open], [data-flexitour="container"]'))) {
            await page.keyboard.press('Escape');
            await page.waitForTimeout(400);
        }
    }
};

/**
 * Open a page and wait for it to settle. Development servers sometimes keep a connection
 * open, so network quiet is awaited for at most 10 seconds.
 *
 * @param {Object} page Playwright page.
 * @param {String} url Address.
 */
const goto = async(page, url) => {
    await page.goto(url, {waitUntil: 'load', timeout: 90000});
    await page.waitForLoadState('networkidle', {timeout: 10000}).catch(() => null);
    // Moodle tracks its own pending JavaScript; on slow or rate limited servers this takes longer
    // than network quiet suggests.
    await page.waitForFunction(() => window.M && M.util && Array.isArray(M.util.pending_js) && M.util.pending_js.length === 0,
        null, {timeout: 20000}).catch(() => null);
};

/**
 * Log a configured user in. Passwords come from environment variables only.
 *
 * @param {Object} page Playwright page.
 * @param {Object} cfg Configuration.
 * @param {String|null} user Key in cfg.users, or null for visitors.
 */
const login = async(page, cfg, user) => {
    if (!user) {
        return;
    }
    const account = cfg.users[user];
    const password = process.env[account.passwordenv];
    if (!password) {
        throw new Error('Set ' + account.passwordenv + ' for user ' + user + '.');
    }
    await page.goto(cfg.base + '/login/index.php');
    await dismissPopups(page);
    await page.fill('#username', account.username);
    await page.fill('#password', password);
    await Promise.all([page.waitForNavigation(), page.evaluate(() => document.querySelector('#login').submit())]);
};

/**
 * Browser engine from LYRA_QA_BROWSER: chromium (default), firefox or webkit (the engine of Safari).
 * Install the other engines once with: npx playwright install firefox webkit
 *
 * @returns {Object} Playwright browser type.
 */
const browserType = () => {
    const name = (process.env.LYRA_QA_BROWSER || 'chromium').toLowerCase();
    if (!['chromium', 'firefox', 'webkit'].includes(name)) {
        throw new Error('LYRA_QA_BROWSER must be chromium, firefox or webkit.');
    }
    return require('playwright')[name];
};

module.exports = {browserType, config, dismissPopups, goto, login};
