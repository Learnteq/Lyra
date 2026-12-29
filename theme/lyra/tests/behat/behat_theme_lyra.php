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
     * The tabs of the secondary navigation start where the header starts, not at the window edge.
     *
     * @Then /^the Lyra secondary navigation starts at the header edge$/
     */
    public function the_lyra_secondary_navigation_starts_at_the_header_edge(): void {
        $m = $this->evaluate_script('(function() {
            var nav = document.querySelector(".secondary-navigation").getBoundingClientRect();
            var header = document.querySelector(".lyra-header__inner").getBoundingClientRect();
            return {window: window.innerWidth, nav: Math.round(nav.left), navwidth: Math.round(nav.width),
                header: Math.round(header.left), headerwidth: Math.round(header.width)};
        })()');
        if (abs($m['nav'] - $m['header']) > 2 || abs($m['navwidth'] - $m['headerwidth']) > 2) {
            throw new ExpectationException('Secondary navigation: ' . json_encode($m), $this->getSession());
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
                // The navigation bar of the module (previous, next) is part of the player.
                navheight: document.querySelector("#scorm_navpanel") ? Math.round(box("#scorm_navpanel").height) : 0,
                navbelow: document.querySelector("#scorm_navpanel")
                    ? Math.round(box("#scorm_navpanel").bottom - layout.bottom) : 0,
                // Narrow windows: the button of the contents list has its own line above the module.
                contenttop: Math.round(content.top - layout.top),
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
        // The frame shares that height with the navigation bar of the module, which must not hang out of the player,
        // and on narrow windows with the line of the contents button.
        $low = $m['frameheight'] + $m['navheight'] + $m['contenttop'] < max(350, $left - 20);
        if ($narrow || $m['below'] > 0 || $m['scroll'] > 2 || $low || $m['navbelow'] > 1) {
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
        // My courses loads its cards after the page.
        $this->spin(function () {
            return $this->evaluate_script('!!document.querySelector("img[src*=overviewfiles], [style*=overviewfiles]")');
        }, [], false, new ExpectationException('No course picture', $this->getSession()));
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

    /**
     * The notification and message toggles in the header are large enough to hit (WCAG 2.5.8: 24 by 24 pixels).
     *
     * @Then /^the Lyra header toggles are large enough to hit$/
     */
    public function the_lyra_header_toggles_are_large_enough_to_hit(): void {
        $small = $this->evaluate_script('(function() {
            var out = [];
            Array.prototype.forEach.call(document.querySelectorAll(".navbar .popover-region-toggle"), function(toggle) {
                var r = toggle.getBoundingClientRect();
                if (r.width > 0 && (r.width < 24 || r.height < 24)) {
                    out.push(Math.round(r.width) + "x" + Math.round(r.height));
                }
            });
            return document.querySelector(".navbar .popover-region-toggle") ? out.join("; ") : "no toggle";
        })()');
        if ($small !== '') {
            throw new ExpectationException('Header toggles: ' . $small, $this->getSession());
        }
    }

    /**
     * Restrict an activity to a date far in the future, so that the course page shows its availability note.
     *
     * @Given /^the activity "(?P<idnumber>(?:[^"]|\\")*)" is restricted for Lyra$/
     * @param string $idnumber ID number of the activity.
     */
    public function the_activity_is_restricted_for_lyra(string $idnumber): void {
        global $DB;
        $cm = $DB->get_record('course_modules', ['idnumber' => $idnumber], 'id, course', MUST_EXIST);
        $availability = ['op' => '&', 'showc' => [true], 'c' => [['type' => 'date', 'd' => '>=', 't' => 4102444800]]];
        $DB->set_field('course_modules', 'availability', json_encode($availability), ['id' => $cm->id]);
        rebuild_course_cache($cm->course, true);
    }

    /**
     * Give an activity two restrictions, so that its availability note is long enough for the "Show more" button.
     *
     * @Given /^the activity "(?P<idnumber>(?:[^"]|\\")*)" has two restrictions for Lyra$/
     * @param string $idnumber ID number of the activity.
     */
    public function the_activity_has_two_restrictions_for_lyra(string $idnumber): void {
        global $DB;
        $cm = $DB->get_record('course_modules', ['idnumber' => $idnumber], 'id, course', MUST_EXIST);
        $availability = ['op' => '&', 'showc' => [true, true], 'c' => [
            ['type' => 'date', 'd' => '>=', 't' => 4102444800],
            ['type' => 'date', 'd' => '<', 't' => 4133980800],
        ]];
        $DB->set_field('course_modules', 'availability', json_encode($availability), ['id' => $cm->id]);
        rebuild_course_cache($cm->course, true);
    }

    /**
     * The availability note of a restricted activity has readable text in dark mode (WCAG AA, 4.5:1).
     *
     * @Then /^the Lyra availability note is readable in dark mode$/
     */
    public function the_lyra_availability_note_is_readable_in_dark_mode(): void {
        $this->execute_script('document.documentElement.setAttribute("data-bs-theme", "dark")');
        $ratio = (float) $this->evaluate_script('(function() {
            var context = document.createElement("canvas").getContext("2d");
            var light = function(colour) {
                context.clearRect(0, 0, 1, 1);
                context.fillStyle = colour;
                context.fillRect(0, 0, 1, 1);
                var channels = Array.prototype.slice.call(context.getImageData(0, 0, 1, 1).data, 0, 3).map(function(value) {
                    value = value / 255;
                    return value <= 0.03928 ? value / 12.92 : Math.pow((value + 0.055) / 1.055, 2.4);
                });
                return 0.2126 * channels[0] + 0.7152 * channels[1] + 0.0722 * channels[2];
            };
            var note = document.querySelector(".activity-availability");
            if (!note) {
                return 0;
            }
            var text = light(getComputedStyle(note).color);
            var bar = light(getComputedStyle(note).backgroundColor);
            return (Math.max(text, bar) + 0.05) / (Math.min(text, bar) + 0.05);
        })()');
        if ($ratio < 4.5) {
            throw new ExpectationException('Availability note contrast: ' . round($ratio, 2), $this->getSession());
        }
    }

    /**
     * Switch completion tracking on for a course and its activities, so that the course cards show progress.
     *
     * @Given /^the course "(?P<shortname>(?:[^"]|\\")*)" tracks completion for Lyra$/
     * @param string $shortname Course short name.
     */
    public function the_course_tracks_completion_for_lyra(string $shortname): void {
        global $DB;
        $courseid = $DB->get_field('course', 'id', ['shortname' => $shortname], MUST_EXIST);
        $DB->set_field('course', 'enablecompletion', 1, ['id' => $courseid]);
        $DB->set_field('course_modules', 'completion', 1, ['course' => $courseid]);
        rebuild_course_cache($courseid, true);
    }

    /**
     * The progress text on a course card has readable text in dark mode (WCAG AA, 4.5:1).
     *
     * @Then /^the Lyra course progress text is readable in dark mode$/
     */
    public function the_lyra_course_progress_text_is_readable_in_dark_mode(): void {
        // My courses loads its cards after the page.
        $this->spin(function () {
            return $this->evaluate_script('!!document.querySelector(".block-cards .progress-text")');
        }, [], false, new ExpectationException('No progress text', $this->getSession()));
        $this->execute_script('document.documentElement.setAttribute("data-bs-theme", "dark")');
        $ratio = (float) $this->evaluate_script('(function() {
            var context = document.createElement("canvas").getContext("2d", {willReadFrequently: true});
            var pixel = function(colour) {
                context.clearRect(0, 0, 1, 1);
                context.fillStyle = colour;
                context.fillRect(0, 0, 1, 1);
                return context.getImageData(0, 0, 1, 1).data;
            };
            var light = function(colour) {
                var channels = Array.prototype.slice.call(pixel(colour), 0, 3).map(function(value) {
                    value = value / 255;
                    return value <= 0.03928 ? value / 12.92 : Math.pow((value + 0.055) / 1.055, 2.4);
                });
                return 0.2126 * channels[0] + 0.7152 * channels[1] + 0.0722 * channels[2];
            };
            var note = document.querySelector(".block-cards .progress-text");
            var box = note;
            while (box.parentElement && pixel(getComputedStyle(box).backgroundColor)[3] < 250) {
                box = box.parentElement;
            }
            var text = light(getComputedStyle(note).color);
            var card = light(getComputedStyle(box).backgroundColor);
            return (Math.max(text, card) + 0.05) / (Math.min(text, card) + 0.05);
        })()');
        if ($ratio < 4.5) {
            throw new ExpectationException('Progress text contrast: ' . round($ratio, 2), $this->getSession());
        }
    }

    /**
     * Complete an activity automatically by a grade, so that its page shows the condition as a badge.
     *
     * @Given /^the activity "(?P<idnumber>(?:[^"]|\\")*)" is completed by a grade for Lyra$/
     * @param string $idnumber ID number of the activity.
     */
    public function the_activity_is_completed_by_a_grade_for_lyra(string $idnumber): void {
        global $DB;
        $cm = $DB->get_record('course_modules', ['idnumber' => $idnumber], 'id, course', MUST_EXIST);
        $DB->set_field('course', 'enablecompletion', 1, ['id' => $cm->course]);
        $DB->set_field('course_modules', 'completion', 2, ['id' => $cm->id]);
        $DB->set_field('course_modules', 'completiongradeitemnumber', 0, ['id' => $cm->id]);
        rebuild_course_cache($cm->course, true);
    }

    /**
     * Turn the open page into a quiz report with one highlighted word, as far as the style sheet is concerned.
     *
     * The report itself cannot be opened here: on Moodle 5.3 it uses a deprecated core class, which stops the run.
     *
     * @Given /^the Lyra page shows a quiz report highlight$/
     */
    public function the_lyra_page_shows_a_quiz_report_highlight(): void {
        $this->execute_script('(function() {
            document.body.id = "page-mod-quiz-report";
            var word = document.createElement("span");
            word.className = "highlight";
            word.textContent = "Highest grade";
            document.querySelector("#region-main").appendChild(word);
        })()');
    }

    /**
     * Contrast of the text in the first element that matches, against the nearest opaque background behind it.
     *
     * A blend mode on the way up changes the painted colours, so it counts as unreadable (0).
     *
     * @param string $css CSS selector.
     * @return float Contrast ratio, 0 if nothing matches.
     */
    protected function lyra_text_contrast(string $css): float {
        return (float) $this->evaluate_script('(function() {
            var context = document.createElement("canvas").getContext("2d", {willReadFrequently: true});
            var pixel = function(colour) {
                context.clearRect(0, 0, 1, 1);
                context.fillStyle = colour;
                context.fillRect(0, 0, 1, 1);
                return context.getImageData(0, 0, 1, 1).data;
            };
            var light = function(colour) {
                var channels = Array.prototype.slice.call(pixel(colour), 0, 3).map(function(value) {
                    value = value / 255;
                    return value <= 0.03928 ? value / 12.92 : Math.pow((value + 0.055) / 1.055, 2.4);
                });
                return 0.2126 * channels[0] + 0.7152 * channels[1] + 0.0722 * channels[2];
            };
            var note = document.querySelector(' . json_encode($css) . ');
            if (!note) {
                return 0;
            }
            var box = note;
            while (box.parentElement && pixel(getComputedStyle(box).backgroundColor)[3] < 250) {
                if (getComputedStyle(box).mixBlendMode !== "normal") {
                    return 0;
                }
                box = box.parentElement;
            }
            if (getComputedStyle(box).mixBlendMode !== "normal") {
                return 0;
            }
            var text = light(getComputedStyle(note).color);
            var back = light(getComputedStyle(box).backgroundColor);
            return (Math.max(text, back) + 0.05) / (Math.min(text, back) + 0.05);
        })()');
    }

    /**
     * The text of an element is readable (WCAG AA, 4.5:1).
     *
     * @Then /^the Lyra text in "(?P<css>(?:[^"]|\\")*)" is readable$/
     * @param string $css CSS selector.
     */
    public function the_lyra_text_is_readable(string $css): void {
        $ratio = $this->lyra_text_contrast($css);
        if ($ratio < 4.5) {
            throw new ExpectationException('Contrast of ' . $css . ': ' . round($ratio, 2), $this->getSession());
        }
    }

    /**
     * The text of an element is readable in dark mode (WCAG AA, 4.5:1).
     *
     * @Then /^the Lyra text in "(?P<css>(?:[^"]|\\")*)" is readable in dark mode$/
     * @param string $css CSS selector.
     */
    public function the_lyra_text_is_readable_in_dark_mode(string $css): void {
        // Buttons fade their colour: without transitions the colours are final when they are measured.
        $this->execute_script('(function() {
            var style = document.createElement("style");
            style.textContent = "*, *::before, *::after { transition: none !important; }";
            document.head.appendChild(style);
            document.documentElement.setAttribute("data-bs-theme", "dark");
        })()');
        $this->the_lyra_text_is_readable($css);
    }

    /**
     * Load a page in a frame as wide as a phone: the browser window of the test site does not get narrower than 500 pixels.
     *
     * @When /^I open "(?P<url>(?:[^"]|\\")*)" as a Lyra phone page$/
     * @param string $url Local URL.
     */
    public function i_open_as_a_lyra_phone_page(string $url): void {
        $src = json_encode((new \moodle_url($url))->out(false));
        $this->execute_script('(function() {
            var frame = document.createElement("iframe");
            frame.id = "lyra-phone";
            frame.style.cssText = "position:fixed;left:0;top:0;width:375px;height:700px;border:0;z-index:99999";
            frame.onload = function() { frame.setAttribute("data-loaded", "1"); };
            frame.src = ' . $src . ';
            document.body.appendChild(frame);
        })()');
        $this->spin(function () {
            return $this->evaluate_script('(function() {
                var frame = document.getElementById("lyra-phone");
                return !!frame.getAttribute("data-loaded") && !!frame.contentDocument.querySelector("#region-main");
            })()');
        }, [], false, new ExpectationException('The phone page did not load', $this->getSession()));
    }

    /**
     * Open a category page at phone width.
     *
     * @When /^I open the category "(?P<idnumber>(?:[^"]|\\")*)" as a Lyra phone page$/
     * @param string $idnumber Category idnumber.
     */
    public function i_open_the_category_as_a_lyra_phone_page(string $idnumber): void {
        global $DB;
        $id = $DB->get_field('course_categories', 'id', ['idnumber' => $idnumber], MUST_EXIST);
        $this->i_open_as_a_lyra_phone_page('/course/index.php?categoryid=' . $id);
    }

    /**
     * The phone page is not wider than the phone.
     *
     * @Then /^the Lyra phone page does not scroll sideways$/
     */
    public function the_lyra_phone_page_does_not_scroll_sideways(): void {
        $over = (int) $this->evaluate_script('(function() {
            var doc = document.getElementById("lyra-phone").contentDocument.documentElement;
            return doc.scrollWidth - doc.clientWidth;
        })()');
        if ($over > 0) {
            throw new ExpectationException('Phone page is ' . $over . ' pixels too wide', $this->getSession());
        }
    }

    /**
     * Give the course overview on the phone page the filter row of Moodle 5.0.0, which had no wrapping of its own.
     *
     * @Given /^the Lyra phone page has the course filter row of Moodle 5\.0\.0$/
     */
    public function the_lyra_phone_page_has_the_course_filter_row_of_moodle_500(): void {
        $this->execute_script('(function() {
            var doc = document.getElementById("lyra-phone").contentDocument;
            doc.querySelector(".block-myoverview [data-region=filter] > .d-flex").className = "d-flex g-0";
        })()');
    }

    /**
     * The heading of the phone page has room for a word beside or above the buttons of the page header.
     *
     * @Then /^the Lyra phone page heading has room for a word$/
     */
    public function the_lyra_phone_page_heading_has_room_for_a_word(): void {
        $width = (int) $this->evaluate_script('(function() {
            var doc = document.getElementById("lyra-phone").contentDocument;
            return Math.round(doc.querySelector("#page-header .page-header-headings").getBoundingClientRect().width);
        })()');
        if ($width < 120) {
            throw new ExpectationException('Phone page heading is ' . $width . ' pixels wide', $this->getSession());
        }
    }

    /**
     * No entry of the breadcrumbs on the phone page is shortened (Moodle clips the link inside the entry).
     *
     * @Then /^the Lyra phone breadcrumbs are not cut off$/
     */
    public function the_lyra_phone_breadcrumbs_are_not_cut_off(): void {
        $cut = (string) $this->evaluate_script('(function() {
            var doc = document.getElementById("lyra-phone").contentDocument;
            var items = Array.prototype.slice.call(doc.querySelectorAll(".breadcrumb li > a, .breadcrumb li > span"));
            var cut = items.filter(function(item) { return item.scrollWidth > item.clientWidth + 1; });
            return items.length ? cut.map(function(item) { return item.textContent.trim(); }).join(", ") : "no breadcrumbs";
        })()');
        if ($cut !== '') {
            throw new ExpectationException('Cut off breadcrumbs: ' . $cut, $this->getSession());
        }
    }

    /**
     * A highlighted search hit has enough contrast on its course card in dark mode (WCAG AA, 4.5).
     *
     * @Then /^the Lyra search hits are readable in dark mode$/
     */
    public function the_lyra_search_hits_are_readable_in_dark_mode(): void {
        $this->execute_script('document.documentElement.setAttribute("data-bs-theme", "dark")');
        $ratio = (float) $this->evaluate_script('(function() {
            var context = document.createElement("canvas").getContext("2d");
            var light = function(colour) {
                context.clearRect(0, 0, 1, 1);
                context.fillStyle = colour;
                context.fillRect(0, 0, 1, 1);
                var channels = Array.prototype.slice.call(context.getImageData(0, 0, 1, 1).data, 0, 3).map(function(value) {
                    value = value / 255;
                    return value <= 0.03928 ? value / 12.92 : Math.pow((value + 0.055) / 1.055, 2.4);
                });
                return 0.2126 * channels[0] + 0.7152 * channels[1] + 0.0722 * channels[2];
            };
            var hit = document.querySelector(".coursebox .highlight");
            var text = light(getComputedStyle(hit).color);
            var card = light(getComputedStyle(hit.closest(".coursebox")).backgroundColor);
            return (Math.max(text, card) + 0.05) / (Math.min(text, card) + 0.05);
        })()');
        if ($ratio < 4.5) {
            throw new ExpectationException('Search hit contrast: ' . round($ratio, 2), $this->getSession());
        }
    }
}
