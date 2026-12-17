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

use Behat\Mink\Exception\ExpectationException;
use Moodle\BehatExtension\Exception\SkippedException;

/**
 * Behat steps of theme_lyra.
 *
 * @package    theme_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class behat_theme_lyra extends behat_base {
    /**
     * Skip the scenario on Moodle versions older than the given branch.
     *
     * Used for scenarios that test core features which only exist in newer
     * releases, for example the core colour modes of Moodle 5.3.
     *
     * @Given /^the Moodle branch is at least "(?P<branch>\d+)" for Lyra$/
     * @param string $branch Moodle branch number, for example 503.
     */
    public function the_moodle_branch_is_at_least_for_lyra(string $branch): void {
        global $CFG;
        if ((int) $CFG->branch < (int) $branch) {
            throw new SkippedException("Requires Moodle branch {$branch}, this site is {$CFG->branch}.");
        }
    }

    /**
     * Set the size of the browser window.
     *
     * @Given /^the Lyra browser window is (?P<width>\d+) by (?P<height>\d+) pixels$/
     * @param string $width Width in pixels.
     * @param string $height Height in pixels.
     */
    public function the_lyra_browser_window_is(string $width, string $height): void {
        $this->getSession()->resizeWindow((int) $width, (int) $height);
    }

    /**
     * The page content has the "Content width" of the theme, like the header, and nothing scrolls sideways.
     *
     * @Then /^the Lyra page content is as wide as the header$/
     */
    public function the_lyra_page_content_is_as_wide_as_the_header(): void {
        $m = $this->evaluate_script('(function() {
            var main = document.querySelector("#page.drawers .main-inner");
            var root = document.documentElement;
            return {window: window.innerWidth, content: Math.round(main.getBoundingClientRect().width),
                setting: parseInt(getComputedStyle(root).getPropertyValue("--lyra-container"), 10),
                sideways: root.scrollWidth - window.innerWidth};
        })()');
        if (abs($m['content'] - $m['setting']) > 2 || $m['sideways'] > 0) {
            throw new ExpectationException('Page width: ' . json_encode($m), $this->getSession());
        }
    }

    /**
     * The module frame of the SCORM player uses its column and the layout, and the player ends inside the window.
     *
     * @Then /^the Lyra SCORM player fills its space$/
     */
    public function the_lyra_scorm_player_fills_its_space(): void {
        $m = $this->evaluate_script('(function() {
            var box = function(s) { return document.querySelector(s).getBoundingClientRect(); };
            var layout = box("#scorm_layout"), content = box("#scorm_content"), frame = box("#scorm_object");
            var main = box("#page.drawers .main-inner");
            var above = [], e = document.querySelector("#scorm_layout");
            var name = function(n) {
                return n.id ? "#" + n.id : n.tagName.toLowerCase() + "." + String(n.className).split(" ")[0];
            };
            var size = function(n) { return name(n) + "=" + Math.round(n.getBoundingClientRect().height); };
            var end = document.documentElement.scrollHeight - 30;
            var last = Array.prototype.filter.call(document.querySelectorAll("body *"), function(n) {
                return n.getBoundingClientRect().bottom + window.scrollY >= end;
            }).slice(0, 8).map(size);
            var head = Array.prototype.map.call(
                document.querySelectorAll("#page-header > * > *, .secondary-navigation, .secondary-navigation *:not(li *)"),
                size).slice(0, 12);
            while (e && e !== document.body) {
                for (var p = e.previousElementSibling; p; p = p.previousElementSibling) {
                    var h = Math.round(p.getBoundingClientRect().height);
                    if (h > 0) { above.push(name(p) + "=" + h); }
                }
                e = e.parentElement;
                var s = getComputedStyle(e);
                above.push("in " + name(e) + " top=" + Math.round(e.getBoundingClientRect().top + window.scrollY)
                    + " pad=" + s.paddingTop + " mar=" + s.marginTop);
            }
            return {last: last.join("; "), head: head.join("; "),
                above: above.join("; "), window: window.innerWidth + "x" + window.innerHeight, main: Math.round(main.width),
                layout: Math.round(layout.width), toc: Math.round(box("#scorm_toc").width),
                content: Math.round(content.width), frame: Math.round(frame.width), frameheight: Math.round(frame.height),
                gapright: Math.round(layout.right - content.right), layouttop: Math.round(layout.top + window.scrollY),
                below: Math.round(layout.bottom + window.scrollY - window.innerHeight),
                // Behat sites print the help footer in the page (Boost does that so tests can click its links);
                // on a real site it is a popover and takes no room.
                scroll: document.documentElement.scrollHeight - window.innerHeight
                    - document.querySelector("aside.lyra-helpfooter")
                        .getBoundingClientRect().height,
                contentclass: document.querySelector("#scorm_content").className,
                tocclass: document.querySelector("#scorm_toc").className, bodyclass: document.body.className};
        })()');
        $narrow = $m['frame'] < $m['content'] - 2 || $m['gapright'] > 2;
        // The frame takes the height that is left below the page header; how much that is depends on the window.
        $left = (int) explode('x', $m['window'])[1] - $m['layouttop'];
        $low = $m['frameheight'] < max(350, $left - 20);
        if ($narrow || $m['below'] > 0 || $m['scroll'] > 2 || $low) {
            throw new ExpectationException('SCORM player: ' . json_encode($m), $this->getSession());
        }
    }

    /**
     * The fixed drawer buttons do not cover the course tabs, the heading or the course header when a page opens.
     *
     * @Then /^the Lyra drawer buttons cover nothing$/
     */
    public function the_lyra_drawer_buttons_cover_nothing(): void {
        $covered = $this->evaluate_script('(function() {
            var visible = function(n) { var r = n.getBoundingClientRect(); return r.width > 0 && r.height > 0; };
            var pick = function(s) { return Array.prototype.filter.call(document.querySelectorAll(s), visible); };
            var targets = pick(".secondary-navigation .nav-link, #page-header h1, .lyra-coursehero h1, "
                + ".lyra-coursehero a, .lyra-coursehero button");
            var hits = [];
            pick(".drawer-toggles .drawer-toggler .btn").forEach(function(button) {
                var a = button.getBoundingClientRect();
                targets.forEach(function(target) {
                    var b = target.getBoundingClientRect();
                    if (a.left < b.right && b.left < a.right && a.top < b.bottom && b.top < a.bottom) {
                        hits.push(target.textContent.trim().slice(0, 30) + " button=" + Math.round(a.left) + "/"
                            + Math.round(a.top) + " target=" + Math.round(b.left) + "/" + Math.round(b.top));
                    }
                });
            });
            return hits.join("; ");
        })()');
        if ($covered !== '') {
            throw new ExpectationException('Covered by a drawer button: ' . $covered, $this->getSession());
        }
    }

    /**
     * Words of the page heading are not hyphenated.
     *
     * @Then /^the Lyra page heading is not hyphenated$/
     */
    public function the_lyra_page_heading_is_not_hyphenated(): void {
        $hyphens = $this->evaluate_script('getComputedStyle(document.querySelector("#page-header h1")).hyphens');
        if ($hyphens !== 'manual') {
            throw new ExpectationException('Heading hyphens: ' . $hyphens, $this->getSession());
        }
    }

    /**
     * Give a course an uploaded square picture, like a course badge.
     *
     * @Given /^the course "(?P<shortname>(?:[^"]|\\")*)" has a square picture$/
     * @param string $shortname Course short name.
     */
    public function the_course_has_a_square_picture(string $shortname): void {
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
     * @Then /^the Lyra course picture is shown whole$/
     */
    public function the_lyra_course_picture_is_shown_whole(): void {
        $fit = $this->evaluate_script('(function() {
            var img = document.querySelector("img[src*=overviewfiles]");
            if (img) {
                return getComputedStyle(img).objectFit;
            }
            var box = document.querySelector("[style*=overviewfiles]");
            return box ? getComputedStyle(box).backgroundSize : "no course picture";
        })()');
        if ($fit !== 'contain') {
            throw new ExpectationException('Course picture: ' . $fit, $this->getSession());
        }
    }
}
