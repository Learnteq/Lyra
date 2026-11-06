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

/**
 * Upload an image to the Lyra media library (used by the visual editor).
 *
 * @package    local_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class upload_media extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'filename' => new external_value(PARAM_FILE, 'File name'),
            'content' => new external_value(PARAM_RAW, 'File content, base64 encoded'),
        ]);
    }

    /**
     * Store the image.
     *
     * @param string $filename File name.
     * @param string $content Base64.
     * @return array
     */
    public static function execute(string $filename, string $content): array {
        ['filename' => $filename, 'content' => $content] = self::validate_parameters(
            self::execute_parameters(),
            ['filename' => $filename, 'content' => $content]
        );
        $context = \context_system::instance();
        self::validate_context($context);
        require_capability('local/lyra:design', $context);
        $media = \local_lyra\local\media::store($filename, $content);
        return $media;
    }

    /**
     * Return structure.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'url' => new external_value(PARAM_RAW, 'Value to store in the section (local path)'),
            'previewurl' => new external_value(PARAM_URL, 'Absolute URL'),
            'filename' => new external_value(PARAM_FILE, 'File name'),
        ]);
    }
}
