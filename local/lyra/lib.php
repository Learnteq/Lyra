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
 * Library callbacks of the Lyra builder.
 *
 * @package    local_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Font Awesome icons used by the sections (Moodle icon API).
 *
 * @return array<string, string>
 */
function local_lyra_get_fontawesome_icon_map(): array {
    return [
        'local_lyra:feature/star' => 'fa-star',
        'local_lyra:feature/graduation' => 'fa-graduation-cap',
        'local_lyra:feature/users' => 'fa-users',
        'local_lyra:feature/clock' => 'fa-clock',
        'local_lyra:feature/certificate' => 'fa-award',
        'local_lyra:feature/chat' => 'fa-comments',
        'local_lyra:feature/device' => 'fa-laptop',
        'local_lyra:feature/chart' => 'fa-chart-line',
        'local_lyra:feature/shield' => 'fa-shield-halved',
        'local_lyra:feature/globe' => 'fa-globe',
        'local_lyra:feature/lightbulb' => 'fa-lightbulb',
        'local_lyra:feature/rocket' => 'fa-rocket',
        'local_lyra:feature/heart' => 'fa-heart',
        'local_lyra:feature/book' => 'fa-book-open',
        'local_lyra:feature/compass' => 'fa-compass',
        'local_lyra:feature/puzzle' => 'fa-puzzle-piece',
        'local_lyra:ui/calendar' => 'fa-calendar-days',
        'local_lyra:ui/location' => 'fa-location-dot',
        'local_lyra:ui/online' => 'fa-video',
        'local_lyra:ui/invite' => 'fa-envelope-open-text',
        'local_lyra:ui/progress' => 'fa-chart-pie',
        'local_lyra:ui/pause' => 'fa-pause',
        'local_lyra:ui/play' => 'fa-play',
    ];
}

/**
 * Level chip in the navigation bar (gamification).
 *
 * @param renderer_base $renderer Renderer.
 * @return string HTML.
 */
function local_lyra_render_navbar_output(renderer_base $renderer): string {
    return \local_lyra\engagement\gamification::navbar($renderer);
}

/**
 * Link to the progress overview on the profile page.
 *
 * @param \core_user\output\myprofile\tree $tree Tree.
 * @param stdClass $user User.
 * @param bool $iscurrentuser Own profile.
 * @param stdClass|null $course Course.
 */
function local_lyra_myprofile_navigation(\core_user\output\myprofile\tree $tree, $user, $iscurrentuser, $course) {
    if (!\local_lyra\engagement\progress::can_view((int) $user->id)) {
        return;
    }
    $url = new moodle_url('/local/lyra/profile.php', $iscurrentuser ? [] : ['id' => $user->id]);
    $tree->add_node(new \core_user\output\myprofile\node(
        'miscellaneous',
        'lyraprogress',
        get_string('progress_title', 'local_lyra'),
        null,
        $url
    ));
}

/**
 * Course navigation: welcome message and events.
 *
 * @param navigation_node $navigation Course node.
 * @param stdClass $course Course.
 * @param context_course $context Context.
 */
function local_lyra_extend_navigation_course(navigation_node $navigation, stdClass $course, context_course $context) {
    if (\local_lyra\engagement\config::enabled('coursewelcome') && has_capability('local/lyra:managewelcome', $context)) {
        $navigation->add(
            get_string('coursewelcome', 'local_lyra'),
            new moodle_url('/local/lyra/welcome.php', ['id' => $course->id]),
            navigation_node::TYPE_SETTING,
            null,
            'lyrawelcome',
            new pix_icon('i/messagecontentmultimediageneral', '')
        );
    }
    if (\local_lyra\engagement\config::enabled('events')) {
        $navigation->add(
            get_string('events', 'local_lyra'),
            new moodle_url('/local/lyra/events.php', ['courseid' => $course->id]),
            navigation_node::TYPE_SETTING,
            null,
            'lyraevents',
            new pix_icon('i/calendar', '')
        );
    }
}

/**
 * User preferences written by local_lyra.
 *
 * @return array
 */
function local_lyra_user_preferences(): array {
    return [
        '/^local_lyra_popup_[a-z0-9]+$/' => [
            'isregex' => true,
            'type' => PARAM_RAW_TRIMMED,
            'null' => NULL_ALLOWED,
            'default' => null,
            'permissioncallback' => [core_user::class, 'is_current_user'],
        ],
        \local_lyra\engagement\gamification::CELEBRATE => [
            'type' => PARAM_INT,
            'null' => NULL_ALLOWED,
            'default' => null,
            'permissioncallback' => [core_user::class, 'is_current_user'],
        ],
    ];
}

/**
 * Add or remove the progress overview in the user menu (setting callback).
 */
function local_lyra_sync_usermenu(): void {
    global $CFG;
    $line = 'progress_title,local_lyra|/local/lyra/profile.php';
    $lines = array_filter(
        preg_split('/\R/', (string) ($CFG->customusermenuitems ?? '')),
        static fn($l) => trim($l) !== $line
    );
    if (\local_lyra\engagement\config::enabled('progress') && get_config('local_lyra', 'progressusermenu')) {
        array_unshift($lines, $line);
    }
    set_config('customusermenuitems', implode("\n", $lines));
}
