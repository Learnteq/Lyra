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
 * Configuration form of block_lyra.
 *
 * @package    block_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class block_lyra_edit_form extends block_edit_form {
    /**
     * Block specific fields.
     *
     * @param MoodleQuickForm $mform Form.
     */
    protected function specific_definition($mform) {
        $mform->addElement('header', 'configheader', get_string('blocksettings', 'block'));
        $mform->addElement('text', 'config_title', get_string('configtitle', 'block_lyra'));
        $mform->setType('config_title', PARAM_TEXT);
        $mform->addHelpButton('config_title', 'configtitle', 'block_lyra');
        $mform->addElement('select', 'config_content', get_string('configcontent', 'block_lyra'), [
            'page' => get_string('configcontent_page', 'block_lyra'),
            'events' => get_string('configcontent_events', 'block_lyra'),
        ]);
        $pages = [0 => get_string('choosedots')] + (class_exists('\local_lyra\api') ? \local_lyra\api::get_block_pages() : []);
        $mform->addElement('select', 'config_pageid', get_string('configpage', 'block_lyra'), $pages);
        $mform->addHelpButton('config_pageid', 'configpage', 'block_lyra');
        $mform->hideIf('config_pageid', 'config_content', 'eq', 'events');
        $mform->addElement('select', 'config_eventscope', get_string('configeventscope', 'block_lyra'), [
            'auto' => get_string('configeventscope_auto', 'block_lyra'),
            'site' => get_string('configeventscope_site', 'block_lyra'),
            'mine' => get_string('configeventscope_mine', 'block_lyra'),
            'course' => get_string('configeventscope_course', 'block_lyra'),
        ]);
        $mform->addHelpButton('config_eventscope', 'configeventscope', 'block_lyra');
        $mform->hideIf('config_eventscope', 'config_content', 'eq', 'page');
        $mform->addElement(
            'select',
            'config_eventlimit',
            get_string('configeventlimit', 'block_lyra'),
            array_combine(range(1, 12), range(1, 12))
        );
        $mform->setDefault('config_eventlimit', 4);
        $mform->hideIf('config_eventlimit', 'config_content', 'eq', 'page');
    }
}
