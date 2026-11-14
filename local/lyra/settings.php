<?php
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
 * Admin settings and pages of the Lyra builder.
 *
 * @package    local_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig || has_capability('local/lyra:design', context_system::instance())) {
    $ADMIN->add('appearance', new admin_category('local_lyra', get_string('pluginname', 'local_lyra')));
    $ADMIN->add('local_lyra', new admin_externalpage(
        'local_lyra_pages',
        get_string('managepages', 'local_lyra'),
        new moodle_url('/local/lyra/manage.php'),
        'local/lyra:design'
    ));

    $settings = new admin_settingpage('local_lyra_settings', get_string('settings', 'local_lyra'));
    if ($ADMIN->fulltree) {
        $choices = [0 => get_string('frontpage_none', 'local_lyra')];
        foreach (\local_lyra\local\page_manager::get_all() as $page) {
            if (in_array($page->pagetype, ['frontpage', 'landing'], true)) {
                $choices[$page->id] = format_string($page->title) . ' (' . $page->slug . ')';
            }
        }
        $settings->add(new admin_setting_configselect(
            'local_lyra/frontpageid',
            get_string('frontpageid', 'local_lyra'),
            get_string('frontpageid_desc', 'local_lyra'),
            0,
            $choices
        ));
        $settings->add(new admin_setting_configselect(
            'local_lyra/frontpagemode',
            get_string('frontpagemode', 'local_lyra'),
            get_string('frontpagemode_desc', 'local_lyra'),
            'replace',
            [
                'replace' => get_string('frontpagemode_replace', 'local_lyra'),
                'above' => get_string('frontpagemode_above', 'local_lyra'),
            ]
        ));

        // Role based front pages: rules checked from top to bottom, the first match wins.
        $settings->add(new admin_setting_heading(
            'local_lyra/frontrules',
            get_string('frontrules', 'local_lyra'),
            get_string('frontrules_desc', 'local_lyra')
        ));
        $rulepages = [0 => get_string('frontrule_none', 'local_lyra')] + array_slice($choices, 1, null, true);
        $roles = [];
        foreach (role_fix_names(get_all_roles()) as $role) {
            if (!in_array($role->archetype, ['guest', 'user', 'frontpage'], true)) {
                $roles[$role->shortname] = $role->localname;
            }
        }
        $audiences = [];
        foreach (\local_lyra\local\visibility::AUDIENCES as $audience) {
            $audiences[$audience] = get_string('audience_' . $audience, 'local_lyra');
        }
        for ($i = 1; $i <= \local_lyra\api::FRONTPAGE_RULES; $i++) {
            $settings->add(new admin_setting_configselect(
                'local_lyra/frontrule' . $i . 'page',
                get_string('frontrule_page', 'local_lyra', $i),
                $i === 1 ? get_string('frontrule_page_desc', 'local_lyra') : '',
                0,
                $rulepages
            ));
            $settings->add(new admin_setting_configselect(
                'local_lyra/frontrule' . $i . 'audience',
                get_string('frontrule_audience', 'local_lyra', $i),
                '',
                'loggedin',
                $audiences
            ));
            $settings->add(new admin_setting_configmultiselect(
                'local_lyra/frontrule' . $i . 'roles',
                get_string('frontrule_roles', 'local_lyra', $i),
                $i === 1 ? get_string('frontrule_roles_desc', 'local_lyra') : '',
                [],
                $roles
            ));
            $settings->hide_if('local_lyra/frontrule' . $i . 'audience', 'local_lyra/frontrule' . $i . 'page', 'eq', '0');
            $settings->hide_if('local_lyra/frontrule' . $i . 'roles', 'local_lyra/frontrule' . $i . 'page', 'eq', '0');
        }
    }
    $ADMIN->add('local_lyra', $settings);
}

if ($hassiteconfig) {
    $component = 'local_lyra';
    $str = static fn(string $id): string => get_string($id, $component);
    $check = static fn(string $name, int $default) => new admin_setting_configcheckbox(
        "$component/$name",
        $str($name),
        $str($name . '_desc'),
        $default
    );
    $text = static fn(string $name, string $default = '', $type = PARAM_TEXT) => new admin_setting_configtext(
        "$component/$name",
        $str($name),
        $str($name . '_desc'),
        $default,
        $type
    );
    $area = static fn(string $name, string $default = '') => new admin_setting_configtextarea(
        "$component/$name",
        $str($name),
        $str($name . '_desc'),
        $default,
        PARAM_RAW,
        60,
        6
    );
    $html = static fn(string $name, string $default = '') => new admin_setting_confightmleditor(
        "$component/$name",
        $str($name),
        $str($name . '_desc'),
        $default
    );
    $select = static fn(string $name, array $options, string $default) => new admin_setting_configselect(
        "$component/$name",
        $str($name),
        $str($name . '_desc'),
        $default,
        $options
    );
    $choices = static function (string $prefix, array $keys) use ($str): array {
        $options = [];
        foreach ($keys as $key) {
            $options[$key] = $str($prefix . '_' . $key);
        }
        return $options;
    };
    $enable = static function (string $feature) use ($component, $str) {
        return new admin_setting_configcheckbox(
            "$component/{$feature}enabled",
            $str('enable_' . $feature),
            $str('enable_' . $feature . '_desc'),
            (int) \local_lyra\engagement\config::FEATURES[$feature]
        );
    };
    $frequencies = $choices('frequency', \local_lyra\engagement\popups::FREQUENCIES);

    // News ticker.
    $page = new admin_settingpage('local_lyra_ticker', $str('settings_ticker'));
    if ($ADMIN->fulltree) {
        $page->add($enable('ticker'));
        $page->add($text('tickerlabel', $str('ticker_defaultlabel')));
        $page->add($area('tickerguests'));
        $page->add($area('tickerinternal'));
        $page->add($select('tickersitenews', $choices('tickersitenews', ['none', 'all', 'internal', 'guests']), 'none'));
        $page->add($select('tickerstyle', $choices('tickerstyle', ['brand', 'subtle', 'dark']), 'brand'));
        $page->add($select('tickerspeed', $choices('tickerspeed', ['slow', 'normal', 'fast']), 'normal'));
        $page->add($select('tickermax', array_combine(range(1, 20), range(1, 20)), '8'));
        $page->add($check('tickerclose', 1));
    }
    $ADMIN->add('local_lyra', $page);

    // Pop-ups and announcements.
    $page = new admin_settingpage('local_lyra_popups', $str('settings_popups'));
    if ($ADMIN->fulltree) {
        foreach (['loginpopup', 'sitepopup'] as $feature) {
            $page->add(new admin_setting_heading("$component/{$feature}heading", $str($feature), $str($feature . '_info')));
            $page->add($enable($feature));
            $page->add($text($feature . 'title'));
            $page->add($html($feature . 'content'));
            $page->add($text($feature . 'buttonlabel'));
            $page->add($text($feature . 'buttonurl', '', PARAM_RAW_TRIMMED));
            $page->add($select($feature . 'frequency', $frequencies, 'once'));
            if ($feature === 'sitepopup') {
                $page->add($select('sitepopuppages', $choices('sitepopuppages', ['dashboard', 'all']), 'dashboard'));
            }
            $page->add($text($feature . 'start', '', PARAM_RAW_TRIMMED));
            $page->add($text($feature . 'end', '', PARAM_RAW_TRIMMED));
        }
    }
    $ADMIN->add('local_lyra', $page);

    // Course welcome.
    $page = new admin_settingpage('local_lyra_coursewelcome', $str('settings_coursewelcome'));
    if ($ADMIN->fulltree) {
        $page->add($enable('coursewelcome'));
        $page->add($check('coursewelcomedefault', 1));
        $page->add($text('coursewelcometitle', $str('coursewelcome_defaulttitle')));
        $page->add($html('coursewelcomecontent', $str('coursewelcome_defaultcontent')));
        $page->add($select('coursewelcomefrequency', $frequencies, 'once'));
        $page->add($select('coursewelcomeaudience', $choices('coursewelcomeaudience', ['learners', 'everyone']), 'learners'));
    }
    $ADMIN->add('local_lyra', $page);

    // Gamification.
    $page = new admin_settingpage('local_lyra_gamification', $str('settings_gamification'));
    if ($ADMIN->fulltree) {
        $page->add($enable('gamification'));
        foreach (['pointsactivity' => 10, 'pointscourse' => 100, 'pointsbadge' => 50, 'pointsday' => 5] as $name => $default) {
            $page->add($text($name, (string) $default, PARAM_INT));
        }
        $page->add($area('levels', \local_lyra\engagement\gamification::DEFAULT_LEVELS));
        $page->add($check('celebrate', 1));
        $page->add($check('navbarchip', 1));
    }
    $ADMIN->add('local_lyra', $page);

    // Progress overview.
    $page = new admin_settingpage('local_lyra_progress', $str('settings_progress'));
    if ($ADMIN->fulltree) {
        $setting = $enable('progress');
        $setting->set_updatedcallback('local_lyra_sync_usermenu');
        $page->add($setting);
        $page->add($check('progressgrades', 1));
        $setting = $check('progressusermenu', 0);
        $setting->set_updatedcallback('local_lyra_sync_usermenu');
        $page->add($setting);
    }
    $ADMIN->add('local_lyra', $page);

    // Catalogue.
    $page = new admin_settingpage('local_lyra_catalogue', $str('settings_catalogue'));
    if ($ADMIN->fulltree) {
        $page->add($enable('catalogue'));
        $page->add($text('cataloguetitle', $str('catalogue')));
        $page->add($select('catalogueperpage', array_combine([6, 9, 12, 18, 24, 36], [6, 9, 12, 18, 24, 36]), '12'));
        $page->add($text('cataloguefields', '', PARAM_TEXT));
        $page->add($check('courseinfopage', 1));
        $page->add($check('cataloguereplace', 0));
    }
    $ADMIN->add('local_lyra', $page);

    // Forms.
    $page = new admin_settingpage('local_lyra_forms', $str('section_form'));
    if ($ADMIN->fulltree) {
        $page->add($enable('forms'));
    }
    $ADMIN->add('local_lyra', $page);

    // AI writing assistant.
    $page = new admin_settingpage('local_lyra_aiassist', $str('settings_aiassist'));
    if ($ADMIN->fulltree) {
        $page->add($enable('aiassist'));
    }
    $ADMIN->add('local_lyra', $page);

    // Events.
    $page = new admin_settingpage('local_lyra_events', $str('settings_events'));
    if ($ADMIN->fulltree) {
        $page->add($enable('events'));
    }
    $ADMIN->add('local_lyra', $page);
}
