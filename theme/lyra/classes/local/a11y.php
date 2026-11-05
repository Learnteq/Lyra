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

namespace theme_lyra\local;

/**
 * Personal display preferences ("Darstellung anpassen" panel).
 *
 * Logged in users store them in the user preference theme_lyra_a11y, everybody else in
 * a first party cookie. The server turns them into attributes on the html element, so the
 * page is painted correctly from the first byte.
 *
 * @package    theme_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class a11y {
    /** @var string User preference name. */
    public const PREFERENCE = 'theme_lyra_a11y';

    /** @var string Cookie name for visitors who are not logged in. */
    public const COOKIE = 'lyra_a11y';

    /** @var array<string, string[]> Option name => allowed values (first value is the default). */
    public const OPTIONS = [
        'textsize' => ['m', 'l', 'xl'],
        'spacing' => ['normal', 'wide'],
        'links' => ['auto', 'underline'],
        'contrast' => ['normal', 'high'],
        'motion' => ['auto', 'reduce'],
        'font' => ['brand', 'legible'],
    ];

    /**
     * Normalise a preference set: unknown keys are dropped, invalid values reset to the default.
     *
     * @param mixed $raw Array, JSON string or null.
     * @return array<string, string>
     */
    public static function normalise($raw): array {
        if (is_string($raw)) {
            $raw = json_decode($raw, true);
        }
        $raw = is_array($raw) ? $raw : [];
        $out = [];
        foreach (self::OPTIONS as $key => $values) {
            $value = isset($raw[$key]) ? (string) $raw[$key] : $values[0];
            $out[$key] = in_array($value, $values, true) ? $value : $values[0];
        }
        return $out;
    }

    /**
     * Whether the current user stores preferences server side.
     *
     * @return bool
     */
    public static function uses_preference(): bool {
        return isloggedin() && !isguestuser();
    }

    /**
     * Current preferences of the visitor.
     *
     * @return array<string, string>
     */
    public static function current(): array {
        if (self::uses_preference()) {
            return self::normalise(get_user_preferences(self::PREFERENCE, null));
        }
        // phpcs:ignore moodle.Files.MoodleInternal.MoodleInternalGlobalState
        $cookie = $_COOKIE[self::COOKIE] ?? null;
        return self::normalise(is_string($cookie) ? rawurldecode($cookie) : null);
    }

    /**
     * Html attributes for the non default preferences.
     *
     * @param array<string, string> $prefs Normalised preferences.
     * @return array<string, string> Attribute name => value.
     */
    public static function attributes(array $prefs): array {
        $out = [];
        foreach (self::OPTIONS as $key => $values) {
            if (($prefs[$key] ?? $values[0]) !== $values[0]) {
                $out['data-lyra-' . $key] = $prefs[$key];
            }
        }
        return $out;
    }

    /**
     * Template context for the panel.
     *
     * @return array
     */
    public static function panel_context(): array {
        $prefs = self::current();
        $sizes = [];
        foreach (self::OPTIONS['textsize'] as $size) {
            $sizes[] = [
                'value' => $size,
                'label' => get_string('a11y_textsize_' . $size, 'theme_lyra'),
                'checked' => $prefs['textsize'] === $size,
            ];
        }
        $toggles = [];
        foreach (
            ['spacing' => 'wide', 'links' => 'underline', 'contrast' => 'high', 'motion' => 'reduce',
                'font' => 'legible'] as $key => $on
        ) {
            $toggles[] = [
                'name' => $key,
                'on' => $on,
                'off' => self::OPTIONS[$key][0],
                'label' => get_string('a11y_' . $key, 'theme_lyra'),
                'checked' => $prefs[$key] === $on,
            ];
        }
        return [
            'persist' => self::uses_preference() ? 'preference' : 'cookie',
            'sizes' => $sizes,
            'toggles' => $toggles,
            'prefs' => json_encode($prefs),
        ];
    }
}
