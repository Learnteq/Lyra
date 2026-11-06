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

namespace theme_lyra\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_single_structure;
use core_external\external_value;
use theme_lyra\local\customizer;

/**
 * Save the design values of the live customizer.
 *
 * @package    theme_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class customizer_save extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'values' => new external_value(PARAM_RAW, 'Setting values as JSON object'),
        ]);
    }

    /**
     * Execute.
     *
     * @param string $values JSON.
     * @return array
     */
    public static function execute(string $values): array {
        ['values' => $values] = self::validate_parameters(self::execute_parameters(), ['values' => $values]);
        $context = \context_system::instance();
        self::validate_context($context);
        require_capability('moodle/site:config', $context);
        $decoded = json_decode($values, true);
        if (!is_array($decoded)) {
            throw new \invalid_parameter_exception('Invalid JSON');
        }
        return ['changed' => customizer::save(customizer::clean($decoded))];
    }

    /**
     * Return structure.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'changed' => new external_value(PARAM_INT, 'Number of changed settings'),
        ]);
    }
}
