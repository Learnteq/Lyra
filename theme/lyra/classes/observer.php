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

namespace theme_lyra;

/**
 * Event observers.
 *
 * Failed attempts are counted per browser session only. The login page therefore never
 * reveals anything about a particular account (no account enumeration); the account
 * specific count is shown only after a successful login, to the account owner.
 *
 * @package    theme_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class observer {
    /**
     * Count a failed login attempt in the current session.
     *
     * @param \core\event\user_login_failed $event Event.
     */
    public static function user_login_failed(\core\event\user_login_failed $event): void {
        global $SESSION;
        $SESSION->lyra_loginfailures = (int) ($SESSION->lyra_loginfailures ?? 0) + 1;
    }

    /**
     * Reset the session counter and remember to show the security notice once.
     *
     * @param \core\event\user_loggedin $event Event.
     */
    public static function user_loggedin(\core\event\user_loggedin $event): void {
        global $SESSION;
        unset($SESSION->lyra_loginfailures);
        $SESSION->lyra_failnotice = 1;
    }
}
