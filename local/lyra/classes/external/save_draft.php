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
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;
use local_lyra\local\page_manager;

/**
 * Save the draft of a page from the visual editor, optionally publish it.
 *
 * @package    local_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class save_draft extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'pageid' => new external_value(PARAM_INT, 'Page id'),
            'document' => new external_value(PARAM_RAW, 'Page document (JSON)'),
            'publish' => new external_value(PARAM_BOOL, 'Publish after saving', VALUE_DEFAULT, false),
            'note' => new external_value(PARAM_TEXT, 'Revision note', VALUE_DEFAULT, ''),
            'version' => new external_value(PARAM_ALPHANUM, 'Version of the draft that was edited', VALUE_DEFAULT, ''),
        ]);
    }

    /**
     * Save (and publish).
     *
     * @param int $pageid Page.
     * @param string $document JSON.
     * @param bool $publish Publish.
     * @param string $note Note.
     * @param string $version Version of the draft that was edited ('' = do not check).
     * @return array
     */
    public static function execute(
        int $pageid,
        string $document,
        bool $publish = false,
        string $note = '',
        string $version = ''
    ): array {
        [
            'pageid' => $pageid, 'document' => $document, 'publish' => $publish, 'note' => $note, 'version' => $version,
        ] = self::validate_parameters(self::execute_parameters(), [
            'pageid' => $pageid, 'document' => $document, 'publish' => $publish, 'note' => $note, 'version' => $version,
        ]);
        $page = page_manager::get($pageid);
        $context = \context::instance_by_id($page->contextid);
        self::validate_context($context);
        require_capability('local/lyra:design', $context);
        if ($publish) {
            require_capability('local/lyra:publish', $context);
        }
        if (json_decode($document, true) === null) {
            throw new \invalid_parameter_exception('Invalid JSON');
        }
        if ($version !== '' && $version !== page_manager::draft_version($pageid)) {
            throw new \moodle_exception('editor_conflict', 'local_lyra');
        }
        $dropped = page_manager::save_draft($pageid, $document, $note);
        $revisionid = 0;
        if ($publish) {
            $revisionid = page_manager::publish($pageid, $note);
        }
        return [
            'saved' => true,
            'published' => $publish,
            'revisionid' => $revisionid,
            'dropped' => array_values(array_unique($dropped)),
            'document' => page_manager::get_draft($pageid)->document,
            'version' => page_manager::draft_version($pageid),
        ];
    }

    /**
     * Return structure.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'saved' => new external_value(PARAM_BOOL, 'Saved'),
            'published' => new external_value(PARAM_BOOL, 'Published'),
            'revisionid' => new external_value(PARAM_INT, 'Published revision id (0 when not published)'),
            'dropped' => new external_multiple_structure(new external_value(PARAM_ALPHANUMEXT, 'Unknown section type')),
            'document' => new external_value(PARAM_RAW, 'Normalised draft document (JSON)'),
            'version' => new external_value(PARAM_ALPHANUM, 'Version of the saved draft'),
        ]);
    }
}
