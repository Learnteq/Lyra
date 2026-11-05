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
 * Create or edit a Lyra event.
 *
 * @package    local_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class event_form extends \moodleform {
    /**
     * Form definition.
     */
    protected function definition(): void {
        $mform = $this->_form;
        $mform->addElement('hidden', 'id');
        $mform->setType('id', PARAM_INT);
        $mform->addElement('hidden', 'courseid');
        $mform->setType('courseid', PARAM_INT);

        $mform->addElement('text', 'name', get_string('event_name', 'local_lyra'), ['size' => 60]);
        $mform->setType('name', PARAM_TEXT);
        $mform->addRule('name', null, 'required', null, 'client');
        $mform->addRule('name', get_string('maximumchars', '', 255), 'maxlength', 255, 'client');

        $mform->addElement('date_time_selector', 'timestart', get_string('event_start', 'local_lyra'));
        $mform->setDefault('timestart', usergetmidnight(time() + WEEKSECS) + 10 * HOURSECS);
        $mform->addElement('text', 'duration', get_string('event_duration', 'local_lyra'), ['size' => 6]);
        $mform->setType('duration', PARAM_INT);
        $mform->setDefault('duration', 60);

        $mform->addElement(
            'editor',
            'description_editor',
            get_string('event_description', 'local_lyra'),
            ['rows' => 8],
            ['maxfiles' => 0, 'context' => $this->_customdata['context']]
        );
        $mform->setType('description_editor', PARAM_RAW);

        $mform->addElement('text', 'location', get_string('event_location', 'local_lyra'), ['size' => 60]);
        $mform->setType('location', PARAM_TEXT);
        $mform->addElement('text', 'onlineurl', get_string('event_onlineurl', 'local_lyra'), ['size' => 60]);
        $mform->setType('onlineurl', PARAM_URL);
        $mform->addHelpButton('onlineurl', 'event_onlineurl', 'local_lyra');

        $mform->addElement('advcheckbox', 'rsvp', get_string('event_rsvp', 'local_lyra'));
        $mform->setDefault('rsvp', 1);
        $mform->addElement('text', 'capacity', get_string('event_capacity', 'local_lyra'), ['size' => 6]);
        $mform->setType('capacity', PARAM_INT);
        $mform->setDefault('capacity', 0);
        $mform->addHelpButton('capacity', 'event_capacity', 'local_lyra');
        $mform->hideIf('capacity', 'rsvp', 'notchecked');

        $this->add_action_buttons();
    }

    /**
     * Validation.
     *
     * @param array $data Data.
     * @param array $files Files.
     * @return array
     */
    public function validation($data, $files): array {
        $errors = parent::validation($data, $files);
        if ((int) $data['duration'] < 0 || (int) $data['duration'] > 60 * 24 * 14) {
            $errors['duration'] = get_string('event_durationinvalid', 'local_lyra');
        }
        if ((int) $data['capacity'] < 0) {
            $errors['capacity'] = get_string('event_capacityinvalid', 'local_lyra');
        }
        if ($data['onlineurl'] !== '' && \local_lyra\local\schema::clean_url($data['onlineurl']) === null) {
            $errors['onlineurl'] = get_string('invalidurl', 'error');
        }
        return $errors;
    }
}
