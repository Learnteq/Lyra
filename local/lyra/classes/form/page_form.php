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

use local_lyra\local\page_manager;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

/**
 * Create or edit page meta data.
 *
 * @package    local_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class page_form extends \moodleform {
    /**
     * Definition.
     */
    protected function definition() {
        $mform = $this->_form;
        $mform->addElement('hidden', 'id', 0);
        $mform->setType('id', PARAM_INT);
        $mform->addElement('text', 'title', get_string('pagetitle', 'local_lyra'), ['size' => 50]);
        $mform->setType('title', PARAM_TEXT);
        $mform->addRule('title', null, 'required', null, 'client');
        $mform->addElement('text', 'slug', get_string('slug', 'local_lyra'), ['size' => 30]);
        $mform->setType('slug', PARAM_RAW_TRIMMED);
        $mform->addHelpButton('slug', 'slug', 'local_lyra');
        $types = [];
        foreach (page_manager::PAGETYPES as $type) {
            $types[$type] = get_string('pagetype_' . $type, 'local_lyra');
        }
        $mform->addElement('select', 'pagetype', get_string('pagetype', 'local_lyra'), $types);
        $mform->addElement('advcheckbox', 'requirelogin', get_string('requirelogin', 'local_lyra'));
        $mform->addElement('advcheckbox', 'visible', get_string('visible'));
        $mform->setDefault('visible', 1);
        $mform->addElement('textarea', 'seodescription', get_string('seodescription', 'local_lyra'), ['rows' => 3, 'cols' => 60]);
        $mform->setType('seodescription', PARAM_TEXT);
        $mform->addElement('advcheckbox', 'seonoindex', get_string('seonoindex', 'local_lyra'));
        if (empty($this->_customdata['id'])) {
            $presets = ['' => get_string('preset_empty', 'local_lyra')];
            foreach (\local_lyra\local\presets::get_all() as $name => $preset) {
                $presets[$name] = $preset['title'];
            }
            $mform->addElement('select', 'preset', get_string('startfrom', 'local_lyra'), $presets);
        }
        $this->add_action_buttons();
    }

    /**
     * Validation.
     *
     * @param array $data Data.
     * @param array $files Files.
     * @return array Errors.
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        $slug = page_manager::clean_slug($data['slug'] !== '' ? $data['slug'] : $data['title']);
        if ($slug === '') {
            $errors['slug'] = get_string('slugrequired', 'local_lyra');
        } else if (!page_manager::slug_available($slug, (int) $data['id'])) {
            $errors['slug'] = get_string('slugtaken', 'local_lyra', $slug);
        }
        return $errors;
    }
}
