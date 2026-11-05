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
 * Import a page from a JSON export.
 *
 * @package    local_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class import_form extends \moodleform {
    /**
     * Definition.
     */
    protected function definition() {
        $mform = $this->_form;
        $mform->addElement(
            'filepicker',
            'importfile',
            get_string('importfile', 'local_lyra'),
            null,
            ['accepted_types' => ['.json'], 'maxbytes' => 2 * 1024 * 1024]
        );
        $mform->addElement('textarea', 'importjson', get_string('importjson', 'local_lyra'), ['rows' => 8, 'cols' => 80]);
        $mform->setType('importjson', PARAM_RAW);
        $this->add_action_buttons(true, get_string('import'));
    }

    /**
     * Validation: one of file or text, valid Lyra JSON.
     *
     * @param array $data Data.
     * @param array $files Files.
     * @return array Errors.
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        $json = $this->get_file_content('importfile') ?: (string) ($data['importjson'] ?? '');
        $decoded = json_decode($json, true);
        if (!is_array($decoded) || empty($decoded['lyra']) || !isset($decoded['document'])) {
            $errors['importjson'] = get_string('invalidimport', 'local_lyra');
        }
        return $errors;
    }
}
