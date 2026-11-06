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
}
