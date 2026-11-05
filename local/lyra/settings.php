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
    }
    $ADMIN->add('local_lyra', $settings);
}
