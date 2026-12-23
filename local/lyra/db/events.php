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
 * Event observers: purge data driven section output when courses or categories change, record
 * active learning days, celebrate course completions and clean up when courses or users go.
 *
 * @package    local_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$observers = [];
foreach (
    [
    '\core\event\course_created', '\core\event\course_updated', '\core\event\course_deleted',
    '\core\event\course_restored', '\core\event\course_category_created', '\core\event\course_category_updated',
    '\core\event\course_category_deleted', '\core\event\course_content_deleted', '\core\event\cohort_member_added',
    '\core\event\cohort_member_removed',
    ] as $eventname
) {
    $observers[] = [
        'eventname' => $eventname,
        'callback' => '\local_lyra\observer::purge_sections',
    ];
}

// Engagement: active learning days, celebrations.
$engagementevents = [
    '\\core\\event\\course_viewed',
    '\\core\\event\\course_module_completion_updated',
    '\\core\\event\\user_loggedin',
];
foreach ($engagementevents as $eventname) {
    $observers[] = [
        'eventname' => $eventname,
        'callback' => '\\local_lyra\\engagement\\activity::record',
    ];
}
$observers[] = [
    'eventname' => '\\core\\event\\calendar_event_deleted',
    'callback' => '\\local_lyra\\engagement\\events::calendar_deleted',
];
$observers[] = [
    'eventname' => '\\core\\event\\course_reset_ended',
    'callback' => '\\local_lyra\\engagement\\events::course_reset',
];
$observers[] = [
    'eventname' => '\\core\\event\\course_completed',
    'callback' => '\\local_lyra\\engagement\\gamification::course_completed',
];
$observers[] = [
    'eventname' => '\\core\\event\\course_deleted',
    'callback' => '\\local_lyra\\observer::course_deleted',
];
$observers[] = [
    'eventname' => '\\core\\event\\user_deleted',
    'callback' => '\\local_lyra\\observer::user_deleted',
];
