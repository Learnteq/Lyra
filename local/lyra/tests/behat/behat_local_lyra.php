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

// NOTE: no MOODLE_INTERNAL test here, this file may be required by behat before including /config.php.

require_once(__DIR__ . '/../../../../lib/behat/behat_base.php');

/**
 * Behat steps of local_lyra.
 *
 * @package    local_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class behat_local_lyra extends behat_base {
    /**
     * Open the Lyra course information page of a course.
     *
     * @Given /^I visit the course info page of "(?P<fullname>(?:[^"]|\\")*)" for Lyra$/
     * @param string $fullname Course full name.
     */
    public function i_visit_the_course_info_page_of_for_lyra(string $fullname): void {
        global $DB;
        $id = $DB->get_field('course', 'id', ['fullname' => $fullname], MUST_EXIST);
        $this->execute('behat_general::i_visit', [new moodle_url('/local/lyra/course.php', ['id' => $id])]);
    }

    /**
     * Use a Lyra page as the site front page.
     *
     * @Given /^the Lyra page "(?P<slug>(?:[^"]|\\")*)" is the front page in "(?P<mode>replace|above)" mode$/
     * @param string $slug Page slug.
     * @param string $mode Placement next to the core front page content.
     */
    public function the_lyra_page_is_the_front_page_in_mode(string $slug, string $mode): void {
        global $DB;
        $id = $DB->get_field('local_lyra_page', 'id', ['slug' => $slug], MUST_EXIST);
        set_config('frontpageid', $id, 'local_lyra');
        set_config('frontpagemode', $mode, 'local_lyra');
        \local_lyra\api::reset_frontpage_cache();
    }
}
