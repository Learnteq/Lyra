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

    /**
     * Linked and plain ticker messages sit on the same line.
     *
     * @Then /^the Lyra ticker messages share one line$/
     */
    public function the_lyra_ticker_messages_share_one_line(): void {
        $offset = $this->evaluate_script('(function() {
            var items = document.querySelectorAll(".lyra-ticker__list:not([aria-hidden]) li");
            var tops = Array.prototype.map.call(items, function(li) {
                var range = document.createRange();
                range.selectNodeContents(li.querySelector("a") || li);
                return range.getBoundingClientRect().top;
            });
            return tops.length < 2 ? -1 : Math.max.apply(null, tops) - Math.min.apply(null, tops);
        })()');
        if ($offset < 0 || $offset > 1) {
            throw new \Behat\Mink\Exception\ExpectationException('Ticker text offset: ' . $offset, $this->getSession());
        }
    }

    /**
     * Give logged in users one ticker message with a link and one without.
     *
     * @Given /^the Lyra ticker has a linked and a plain message$/
     */
    public function the_lyra_ticker_has_a_linked_and_a_plain_message(): void {
        set_config('tickerinternal', "Enrolment is open|/course/index.php\nMaintenance on Saturday", 'local_lyra');
    }

    /**
     * Give a course an uploaded square picture, like a course badge.
     *
     * @Given /^the course "(?P<shortname>(?:[^"]|\\")*)" has a square image for Lyra$/
     * @param string $shortname Course short name.
     */
    public function the_course_has_a_square_image_for_lyra(string $shortname): void {
        global $DB;
        $courseid = $DB->get_field('course', 'id', ['shortname' => $shortname], MUST_EXIST);
        $picture = imagecreatetruecolor(64, 64);
        ob_start();
        imagepng($picture);
        get_file_storage()->create_file_from_string([
            'contextid' => \context_course::instance($courseid)->id,
            'component' => 'course',
            'filearea' => 'overviewfiles',
            'itemid' => 0,
            'filepath' => '/',
            'filename' => 'badge.png',
        ], ob_get_clean());
        \cache::make('core', 'course_image')->delete($courseid);
    }

    /**
     * The uploaded course picture on the page is not cropped.
     *
     * @Then /^the Lyra card image is shown whole$/
     */
    public function the_lyra_card_image_is_shown_whole(): void {
        $fit = $this->evaluate_script('(function() {
            var img = document.querySelector("img[src*=overviewfiles]");
            if (img) {
                return getComputedStyle(img).objectFit;
            }
            var box = document.querySelector("[style*=overviewfiles]");
            return box ? getComputedStyle(box).backgroundSize : "no course picture";
        })()');
        if ($fit !== 'contain') {
            throw new \Behat\Mink\Exception\ExpectationException('Course picture: ' . $fit, $this->getSession());
        }
    }
}
