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

namespace local_lyra\form;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

/**
 * Course welcome message form.
 *
 * @package    local_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class welcome_form extends \moodleform {
    /**
     * Definition.
     */
    protected function definition() {
        $mform = $this->_form;
        $mform->addElement('advcheckbox', 'enabled', get_string('coursewelcome_enabled', 'local_lyra'));
        $mform->setDefault('enabled', 1);
        $mform->addElement('text', 'title', get_string('popuptitle', 'local_lyra'), ['size' => 60]);
        $mform->setType('title', PARAM_TEXT);
        $mform->addElement(
            'editor',
            'content_editor',
            get_string('popupcontent', 'local_lyra'),
            null,
            ['maxfiles' => 0, 'context' => $this->_customdata['context']]
        );
        $mform->addHelpButton('content_editor', 'coursewelcome_placeholders', 'local_lyra');
        $frequencies = [];
        foreach (\local_lyra\engagement\popups::FREQUENCIES as $frequency) {
            $frequencies[$frequency] = get_string('frequency_' . $frequency, 'local_lyra');
        }
        $mform->addElement('select', 'frequency', get_string('popupfrequency', 'local_lyra'), $frequencies);
        $mform->addElement('advcheckbox', 'showagain', get_string('coursewelcome_showagain', 'local_lyra'));
        $this->add_action_buttons();
    }
}
