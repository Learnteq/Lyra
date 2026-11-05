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

use local_lyra\local\document;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

/**
 * Expert editor form for the page document (JSON).
 *
 * @package    local_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class document_form extends \moodleform {
    /**
     * Definition.
     */
    protected function definition() {
        $mform = $this->_form;
        $mform->addElement(
            'textarea',
            'document',
            get_string('document', 'local_lyra'),
            ['rows' => 28, 'cols' => 100, 'class' => 'lyra-jsoneditor', 'spellcheck' => 'false']
        );
        $mform->setType('document', PARAM_RAW);
        $mform->addElement('text', 'note', get_string('revisionnote', 'local_lyra'), ['size' => 60]);
        $mform->setType('note', PARAM_TEXT);
        $buttons = [$mform->createElement('submit', 'save', get_string('savedraft', 'local_lyra'))];
        if (!empty($this->_customdata['canpublish'])) {
            $buttons[] = $mform->createElement('submit', 'publish', get_string('saveandpublish', 'local_lyra'));
        }
        $buttons[] = $mform->createElement('cancel');
        $mform->addGroup($buttons, 'buttonar', '', [' '], false);
    }

    /**
     * The document must be valid JSON with a sections list.
     *
     * @param array $data Data.
     * @param array $files Files.
     * @return array Errors.
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        $decoded = json_decode((string) $data['document'], true);
        if (!is_array($decoded) || !isset($decoded['sections']) || !is_array($decoded['sections'])) {
            $errors['document'] = get_string('invaliddocument', 'local_lyra', json_last_error_msg());
        }
        return $errors;
    }
}
