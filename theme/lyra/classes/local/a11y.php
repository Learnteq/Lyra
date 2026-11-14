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
        // Moodle 5.0 to 5.2 only: auto follows the site setting "Dark mode on this Moodle version".
        'colourmode' => ['auto', 'light', 'dark'],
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
     * @param array $prefs Normalised preferences.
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
     * Whether people can choose light or dark mode themselves.
     *
     * Moodle 5.3 and later have their own colour mode switch (Appearance > Boost).
     *
     * @return bool
     */
    public static function colour_mode_available(): bool {
        global $CFG;
        return (int) ($CFG->branch ?? 0) < 503 && get_config('theme_lyra', 'darkmodeswitch') !== '0';
    }

    /**
     * Colour mode for this page: the personal choice wins over the site setting.
     *
     * @param string $sitemode Site setting: off, system or dark.
     * @param array $prefs Normalised preferences.
     * @return string off (light), system or dark.
     */
    public static function colour_mode(string $sitemode, array $prefs): string {
        if (!self::colour_mode_available()) {
            return $sitemode;
        }
        return ['light' => 'off', 'dark' => 'dark'][$prefs['colourmode'] ?? 'auto'] ?? $sitemode;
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
        $colourmodes = [];
        if (self::colour_mode_available()) {
            foreach (self::OPTIONS['colourmode'] as $mode) {
                $colourmodes[] = [
                    'value' => $mode,
                    'label' => get_string('a11y_colourmode_' . $mode, 'theme_lyra'),
                    'checked' => $prefs['colourmode'] === $mode,
                ];
            }
        }
        return [
            'persist' => self::uses_preference() ? 'preference' : 'cookie',
            'sitemode' => \theme_lyra\hook_listener::dark_mode_fallback(get_config('theme_lyra')),
            'colourmodes' => $colourmodes,
            'hascolourmodes' => !empty($colourmodes),
            'sizes' => $sizes,
            'toggles' => $toggles,
            'prefs' => json_encode($prefs),
        ];
    }
}
