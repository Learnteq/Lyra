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

namespace local_lyra\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_single_structure;
use core_external\external_value;
use local_lyra\local\ai;

/**
 * Generate or rewrite the text of a field in the visual editor through the Moodle AI subsystem.
 *
 * @package    local_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class ai_generate extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'pageid' => new external_value(PARAM_INT, 'Page id'),
            'preset' => new external_value(PARAM_ALPHA, 'Ready made instruction or custom'),
            'instruction' => new external_value(PARAM_TEXT, 'Own instruction', VALUE_DEFAULT, ''),
            'current' => new external_value(PARAM_RAW, 'Current text of the field', VALUE_DEFAULT, ''),
            'field' => new external_value(PARAM_TEXT, 'Field label'),
            'section' => new external_value(PARAM_TEXT, 'Section type name'),
            'html' => new external_value(PARAM_BOOL, 'Answer as HTML', VALUE_DEFAULT, false),
        ]);
    }

    /**
     * Generate.
     *
     * @param int $pageid Page.
     * @param string $preset Preset.
     * @param string $instruction Instruction.
     * @param string $current Current text.
     * @param string $field Field label.
     * @param string $section Section name.
     * @param bool $html HTML.
     * @return array
     */
    public static function execute(
        int $pageid,
        string $preset,
        string $instruction,
        string $current,
        string $field,
        string $section,
        bool $html
    ): array {
        $params = self::validate_parameters(self::execute_parameters(), compact(
            'pageid',
            'preset',
            'instruction',
            'current',
            'field',
            'section',
            'html'
        ));
        $page = \local_lyra\local\page_manager::get($params['pageid']);
        $context = \context::instance_by_id($page->contextid);
        self::validate_context($context);
        require_capability('local/lyra:design', $context);
        require_capability('local/lyra:useaiassist', \context_system::instance());
        if (!ai::available()) {
            throw new \moodle_exception('ai_unavailable', 'local_lyra');
        }
        global $USER;
        if (!\core_ai\manager::get_user_policy_status((int) $USER->id)) {
            throw new \moodle_exception('ai_policy', 'local_lyra');
        }
        $prompt = ai::prompt(
            $params['preset'],
            $params['instruction'],
            $params['current'],
            $params['field'],
            $params['section'],
            $params['html'],
            format_string($page->title)
        );
        return ['text' => ai::generate($prompt, $params['html'])];
    }

    /**
     * Return structure.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'text' => new external_value(PARAM_RAW, 'Generated text'),
        ]);
    }
}
