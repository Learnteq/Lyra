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

/**
 * Web services of the visual editor.
 *
 * @package    local_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$functions = [
    'local_lyra_save_draft' => [
        'classname' => \local_lyra\external\save_draft::class,
        'description' => 'Save the draft of a Lyra page, optionally publish it.',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'local/lyra:design',
    ],
    'local_lyra_upload_media' => [
        'classname' => \local_lyra\external\upload_media::class,
        'description' => 'Upload an image to the Lyra media library.',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'local/lyra:design',
    ],
    'local_lyra_list_media' => [
        'classname' => \local_lyra\external\list_media::class,
        'description' => 'List the images of the Lyra media library.',
        'type' => 'read',
        'ajax' => true,
        'capabilities' => 'local/lyra:design',
    ],
    'local_lyra_ai_generate' => [
        'classname' => \local_lyra\external\ai_generate::class,
        'description' => 'Generate or rewrite text in the visual editor through the Moodle AI subsystem.',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'local/lyra:useaiassist',
    ],
];
