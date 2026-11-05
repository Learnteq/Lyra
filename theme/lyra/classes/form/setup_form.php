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

namespace theme_lyra\form;

use theme_lyra\local\colour;
use theme_lyra\local\presets;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

/**
 * Setup wizard form: logo, preset, brand colour, header and login design.
 *
 * @package    theme_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class setup_form extends \moodleform {
    /**
     * Form definition.
     */
    protected function definition() {
        $mform = $this->_form;
        $component = 'theme_lyra';

        // Step 1: logo.
        $mform->addElement('header', 'steplogo', get_string('setupstep_logo', $component));
        $mform->addElement('static', 'logohelp', '', get_string('setupstep_logo_desc', $component));
        $mform->addElement('filemanager', 'logo', get_string('setuplogo', $component), null, self::logo_options());

        // Step 2: preset.
        $mform->addElement('header', 'steppreset', get_string('setupstep_preset', $component));
        $mform->setExpanded('steppreset');
        $mform->addElement('html', '<div class="lyra-presetpicker" role="radiogroup" aria-label="'
            . s(get_string('preset', $component)) . '">');
        foreach (presets::names() as $name) {
            $tokens = presets::get($name);
            $swatches = '';
            foreach (['primary', 'accent', 'ink', 'canvas'] as $key) {
                $swatches .= \html_writer::span('', '', ['style' => 'background-color:' . $tokens[$key]]);
            }
            $label = \html_writer::div($swatches, 'lyra-presetcard__swatches', ['aria-hidden' => 'true'])
                . \html_writer::span(get_string('preset_' . $name, $component), 'lyra-presetcard__name')
                . \html_writer::span(get_string('preset_' . $name . '_desc', $component), 'small text-body-secondary');
            $mform->addElement('html', '<label class="lyra-presetcard">'
                . '<input type="radio" name="preset" value="' . s($name) . '"'
                . ($name === ($this->_customdata['preset'] ?? presets::DEFAULT) ? ' checked' : '') . '>'
                . $label . '</label>');
        }
        $mform->addElement('html', '</div>');

        // Step 3: brand colour.
        $mform->addElement('header', 'stepcolour', get_string('setupstep_colour', $component));
        $mform->setExpanded('stepcolour');
        $mform->addElement('text', 'primary', get_string('colour_primary', $component), ['placeholder' => '#1f4e79',
            'size' => 10, 'autocomplete' => 'off']);
        $mform->setType('primary', PARAM_RAW_TRIMMED);
        $mform->addHelpButton('primary', 'setupprimary', $component);

        // Step 4: header and login.
        $mform->addElement('header', 'steplayout', get_string('setupstep_layout', $component));
        $mform->setExpanded('steplayout');
        $mform->addElement('select', 'headervariant', get_string('headervariant', $component), [
            'classic' => get_string('header_classic', $component),
            'centered' => get_string('header_centered', $component),
            'transparent' => get_string('header_transparent', $component),
        ]);
        $mform->addElement('select', 'logindesign', get_string('logindesign', $component), [
            'split' => get_string('login_split', $component),
            'centered' => get_string('login_centered', $component),
            'fullbg' => get_string('login_fullbg', $component),
        ]);

        $this->add_action_buttons(true, get_string('setupfinish', $component));
    }

    /**
     * Validate the colour and the preset.
     *
     * @param array $data Submitted data.
     * @param array $files Files.
     * @return array Errors.
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        if (!empty($data['primary']) && colour::normalise($data['primary']) === null) {
            $errors['primary'] = get_string('invalidcolour', 'theme_lyra');
        }
        return $errors;
    }

    /**
     * File manager options for the logo.
     *
     * @return array Options.
     */
    public static function logo_options(): array {
        return [
            'maxfiles' => 1,
            'subdirs' => 0,
            'accepted_types' => ['.svg', '.png', '.jpg', '.jpeg', '.webp'],
            'maxbytes' => 2 * 1024 * 1024,
        ];
    }
}
