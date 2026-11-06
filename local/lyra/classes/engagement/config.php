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

namespace local_lyra\engagement;

/**
 * Access to the engagement settings. Every feature has an "enabled" switch (default off,
 * except the progress overview) and its own options.
 *
 * @package    local_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class config {
    /** @var array<string, bool> Feature switches and their defaults. */
    public const FEATURES = [
        'ticker' => false,
        'loginpopup' => false,
        'sitepopup' => false,
        'coursewelcome' => false,
        'gamification' => false,
        'progress' => true,
        'events' => false,
        'catalogue' => true,
        'forms' => true,
        'aiassist' => false,
    ];

    /**
     * Whether a feature is enabled.
     *
     * @param string $feature Feature key (see FEATURES).
     * @return bool
     */
    public static function enabled(string $feature): bool {
        $value = get_config('local_lyra', $feature . 'enabled');
        return $value === false ? (self::FEATURES[$feature] ?? false) : (bool) $value;
    }

    /**
     * A setting value with default.
     *
     * @param string $name Setting name.
     * @param mixed $default Default.
     * @return mixed
     */
    public static function get(string $name, $default = '') {
        $value = get_config('local_lyra', $name);
        return ($value === false || $value === '') ? $default : $value;
    }

    /**
     * Whether "now" is inside an optional start/end window (settings "<prefix>start", "<prefix>end").
     *
     * @param string $prefix Setting prefix.
     * @param int|null $now Timestamp.
     * @return bool
     */
    public static function in_window(string $prefix, ?int $now = null): bool {
        $now = $now ?? time();
        $start = self::get($prefix . 'start') ? strtotime((string) self::get($prefix . 'start')) : false;
        $end = self::get($prefix . 'end') ? strtotime((string) self::get($prefix . 'end')) : false;
        return !(($start && $now < $start) || ($end && $now > $end));
    }
}
