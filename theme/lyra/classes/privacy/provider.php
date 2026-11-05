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

namespace theme_lyra\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\writer;

/**
 * Privacy provider for theme_lyra.
 *
 * The theme stores no personal data in own tables. Its user related data are the
 * focus mode and display preferences, which are exported as user preferences.
 *
 * @package    theme_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\user_preference_provider {
    /** @var string Focus mode preference name. */
    public const FOCUSMODE = 'theme_lyra_focusmode';

    /**
     * Describe the stored preference.
     *
     * @param collection $collection Collection.
     * @return collection Collection.
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_user_preference(self::FOCUSMODE, 'privacy:metadata:preference:focusmode');
        $collection->add_user_preference(\theme_lyra\local\a11y::PREFERENCE, 'privacy:metadata:preference:a11y');
        return $collection;
    }

    /**
     * Export the preference of a user.
     *
     * @param int $userid User id.
     */
    public static function export_user_preferences(int $userid) {
        $value = get_user_preferences(self::FOCUSMODE, null, $userid);
        if ($value !== null) {
            writer::export_user_preference(
                'theme_lyra',
                self::FOCUSMODE,
                $value ? get_string('yes') : get_string('no'),
                get_string('privacy:metadata:preference:focusmode', 'theme_lyra')
            );
        }
        $a11y = get_user_preferences(\theme_lyra\local\a11y::PREFERENCE, null, $userid);
        if ($a11y !== null) {
            writer::export_user_preference(
                'theme_lyra',
                \theme_lyra\local\a11y::PREFERENCE,
                $a11y,
                get_string('privacy:metadata:preference:a11y', 'theme_lyra')
            );
        }
    }
}
