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
 * Font library: the fonts shipped with Lyra, fonts uploaded by administrators and the CSS that
 * loads only the fonts in use.
 *
 * Every shipped font is licensed under the SIL Open Font License 1.1 (fonts/library/OFL-*.txt),
 * stored flat as fonts/lib-<font>-<subset>.woff2 (Moodle 5.2 serves no font subfolders),
 * self hosted and split into a Latin and a Latin Extended file, so browsers only download what a
 * page needs. No request leaves the site.
 *
 * Font keys:
 * - display, text, brand, system: the built in Lyra families,
 * - lib-<key>: a shipped library font,
 * - up-<slug>: a family uploaded in the font library setting,
 * - custom: the legacy single file settings (fontheadingfile, fontbodyfile).
 *
 * @package    theme_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class fonts {
    /** @var string Unicode range of the Latin files. */
    public const RANGE_LATIN = 'U+0000-00FF,U+0131,U+0152-0153,U+02BB-02BC,U+02C6,U+02DA,U+02DC,U+0304,U+0308,U+0329,'
        . 'U+2000-206F,U+20AC,U+2122,U+2191,U+2193,U+2212,U+2215,U+FEFF,U+FFFD';

    /** @var string Unicode range of the Latin Extended files. */
    public const RANGE_LATINEXT = 'U+0100-02BA,U+02BD-02C5,U+02C7-02CC,U+02CE-02D7,U+02DD-02FF,U+0304,U+0308,U+0329,'
        . 'U+1D00-1DBF,U+1E00-1E9F,U+1EF2-1EFF,U+2020,U+20A0-20AB,U+20AD-20C0,U+2113,U+2C60-2C7F,U+A720-A7FF';

    /** @var array<string, array> Shipped fonts: name, category, weight range (variable) or static weights. */
    public const LIBRARY = [
        'inter' => ['name' => 'Inter', 'category' => 'sans', 'weights' => '100 900'],
        'source-sans-3' => ['name' => 'Source Sans 3', 'category' => 'sans', 'weights' => '200 900'],
        'open-sans' => ['name' => 'Open Sans', 'category' => 'sans', 'weights' => '300 800'],
        'noto-sans' => ['name' => 'Noto Sans', 'category' => 'sans', 'weights' => '100 900'],
        'ibm-plex-sans' => ['name' => 'IBM Plex Sans', 'category' => 'sans', 'weights' => '100 700'],
        'dm-sans' => ['name' => 'DM Sans', 'category' => 'sans', 'weights' => '100 1000'],
        'figtree' => ['name' => 'Figtree', 'category' => 'sans', 'weights' => '300 900'],
        'nunito' => ['name' => 'Nunito', 'category' => 'rounded', 'weights' => '200 1000'],
        'montserrat' => ['name' => 'Montserrat', 'category' => 'display', 'weights' => '100 900'],
        'raleway' => ['name' => 'Raleway', 'category' => 'display', 'weights' => '100 900'],
        'outfit' => ['name' => 'Outfit', 'category' => 'display', 'weights' => '100 900'],
        'playfair-display' => ['name' => 'Playfair Display', 'category' => 'serif', 'weights' => '400 900'],
        'lora' => ['name' => 'Lora', 'category' => 'serif', 'weights' => '400 700'],
        'merriweather' => ['name' => 'Merriweather', 'category' => 'serif', 'weights' => '300 900'],
        'literata' => ['name' => 'Literata', 'category' => 'serif', 'weights' => '200 900'],
        'lexend' => ['name' => 'Lexend', 'category' => 'readable', 'weights' => '100 900'],
        'andika' => ['name' => 'Andika', 'category' => 'readable', 'weights' => [400, 700]],
        'jetbrains-mono' => ['name' => 'JetBrains Mono', 'category' => 'mono', 'weights' => '100 800'],
    ];

    /** @var array<string, string> Fallback stacks per category. */
    public const FALLBACKS = [
        'sans' => 'system-ui, -apple-system, "Segoe UI", Roboto, "Noto Sans", "Helvetica Neue", Arial, sans-serif',
        'rounded' => 'system-ui, -apple-system, "Segoe UI", Roboto, "Noto Sans", "Helvetica Neue", Arial, sans-serif',
        'display' => 'system-ui, -apple-system, "Segoe UI", Roboto, "Noto Sans", "Helvetica Neue", Arial, sans-serif',
        'readable' => 'Verdana, system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif',
        'serif' => 'Georgia, Cambria, "Times New Roman", Times, serif',
        'mono' => 'ui-monospace, SFMono-Regular, Menlo, Consolas, "Liberation Mono", monospace',
    ];

    /** @var array<string, int> Weight words in file names of uploaded fonts. */
    public const WEIGHT_WORDS = [
        'hairline' => 100, 'thin' => 100, 'extralight' => 200, 'ultralight' => 200, 'light' => 300, 'regular' => 400,
        'normal' => 400, 'book' => 400, 'medium' => 500, 'semibold' => 600, 'demibold' => 600, 'bold' => 700,
        'extrabold' => 800, 'ultrabold' => 800, 'black' => 900, 'heavy' => 900,
    ];

    /** @var array|null Uploaded families (request cache). */
    private static ?array $uploaded = null;

    /**
     * Families uploaded in the font library setting.
     *
     * @return array<string, array> key => ['name', 'files' => [['url', 'weight', 'style', 'format']]]
     */
    public static function uploaded(): array {
        if (self::$uploaded !== null) {
            return self::$uploaded;
        }
        self::$uploaded = [];
        if (during_initial_install()) {
            return self::$uploaded;
        }
        $context = \context_system::instance();
        $files = get_file_storage()->get_area_files($context->id, 'theme_lyra', 'fontlibrary', 0, 'filename', false);
        foreach ($files as $file) {
            $parsed = self::parse_filename($file->get_filename());
            if (!$parsed) {
                continue;
            }
            $key = 'up-' . $parsed['slug'];
            self::$uploaded[$key] = self::$uploaded[$key] ?? ['name' => $parsed['family'], 'category' => 'sans', 'files' => []];
            self::$uploaded[$key]['files'][] = [
                'url' => \moodle_url::make_pluginfile_url(
                    $context->id,
                    'theme_lyra',
                    'fontlibrary',
                    0,
                    '/',
                    $file->get_filename()
                )->out(false),
                'weight' => $parsed['weight'],
                'style' => $parsed['style'],
                'format' => $parsed['format'],
            ];
        }
        return self::$uploaded;
    }

    /**
     * Reset the request cache (tests, after uploads).
     */
    public static function reset(): void {
        self::$uploaded = null;
    }

    /**
     * Family, weight and style from a font file name such as "Brand-SemiBoldItalic.woff2" or
     * "Brand[wght].woff2" (variable).
     *
     * @param string $filename File name.
     * @return array|null ['family', 'slug', 'weight', 'style', 'format'] or null when not a font.
     */
    public static function parse_filename(string $filename): ?array {
        $formats = ['woff2' => 'woff2', 'woff' => 'woff', 'ttf' => 'truetype', 'otf' => 'opentype'];
        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        if (!isset($formats[$extension])) {
            return null;
        }
        $base = str_replace(['_', ' '], '-', pathinfo($filename, PATHINFO_FILENAME));
        $weight = '400';
        $style = 'normal';
        if (preg_match('/\[[^\]]*\]|variable/i', $base)) {
            $weight = '100 900';
            $base = preg_replace('/\[[^\]]*\]|-?variable(font)?/i', '', $base);
        }
        if (preg_match('/italic|oblique/i', $base)) {
            $style = 'italic';
            $base = preg_replace('/-?(italic|oblique)/i', '', $base);
        }
        $tokens = array_values(array_filter(explode('-', $base), 'strlen'));
        $last = strtolower((string) end($tokens));
        $lasttwo = count($tokens) > 1 ? strtolower($tokens[count($tokens) - 2] . $last) : '';
        $words = array_keys(self::WEIGHT_WORDS);
        usort($words, static fn($x, $y) => strlen($y) <=> strlen($x));
        if ($lasttwo !== '' && isset(self::WEIGHT_WORDS[$lasttwo])) {
            $weight = (string) self::WEIGHT_WORDS[$lasttwo];
            array_splice($tokens, -2);
        } else if (isset(self::WEIGHT_WORDS[$last])) {
            $weight = (string) self::WEIGHT_WORDS[$last];
            array_pop($tokens);
        } else if (preg_match('/^[1-9]00$/', $last) && count($tokens) > 1) {
            $weight = $last;
            array_pop($tokens);
        } else if ($tokens && preg_match('/^(.+?)(' . implode('|', $words) . ')$/i', $tokens[count($tokens) - 1], $match)) {
            // CamelCase without separator, for example "BrandSemiBold".
            $weight = (string) self::WEIGHT_WORDS[strtolower($match[2])];
            $tokens[count($tokens) - 1] = $match[1];
        }
        $base = implode('-', $tokens);
        // Camel case such as "MyBrandSans" becomes "My Brand Sans"; separators become spaces.
        $family = trim(preg_replace('/\s+/', ' ', preg_replace('/(?<=[a-z])(?=[A-Z])/', ' ', str_replace(
            ['-', '_'],
            ' ',
            $base
        ))));
        // The name ends up in CSS: letters, digits and spaces only.
        $family = trim(preg_replace('/\s+/', ' ', preg_replace('/[^\p{L}\p{N} ]+/u', '', $family)));
        $slug = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower(\core_text::specialtoascii($family))), '-');
        if ($slug === '') {
            return null;
        }
        return ['family' => $family, 'slug' => $slug, 'weight' => $weight, 'style' => $style,
            'format' => $formats[$extension]];
    }

    /**
     * Whether a font key exists.
     *
     * @param string $key Key.
     * @return bool
     */
    public static function exists(string $key): bool {
        if (in_array($key, ['display', 'text', 'brand', 'system', 'custom'], true)) {
            return true;
        }
        if (str_starts_with($key, 'lib-')) {
            return isset(self::LIBRARY[substr($key, 4)]);
        }
        return str_starts_with($key, 'up-') && isset(self::uploaded()[$key]);
    }

    /**
     * CSS font family name of a library or uploaded font (prefixed, so a locally installed font
     * with the same name is never used instead).
     *
     * @param string $key Key.
     * @return string
     */
    public static function family(string $key): string {
        if (str_starts_with($key, 'lib-')) {
            return 'Lyra ' . self::LIBRARY[substr($key, 4)]['name'];
        }
        return 'Lyra ' . (self::uploaded()[$key]['name'] ?? 'Font');
    }

    /**
     * Font stack of a library or uploaded font.
     *
     * @param string $key Key.
     * @return string|null
     */
    public static function stack(string $key): ?string {
        if (!str_starts_with($key, 'lib-') && !str_starts_with($key, 'up-')) {
            return null;
        }
        if (!self::exists($key)) {
            return null;
        }
        $category = str_starts_with($key, 'lib-') ? self::LIBRARY[substr($key, 4)]['category'] : 'sans';
        return '"' . self::family($key) . '", ' . self::FALLBACKS[$category];
    }

    /**
     * Font face rules for the given keys (library and uploaded fonts only).
     *
     * @param string[] $keys Keys in use.
     * @return string CSS
     */
    public static function fontface(array $keys): string {
        global $PAGE;
        $css = '';
        foreach (array_unique($keys) as $key) {
            // Built in families are declared in the compiled theme CSS.
            if (!(str_starts_with($key, 'lib-') || str_starts_with($key, 'up-')) || !self::exists($key)) {
                continue;
            }
            $family = self::family($key);
            if (str_starts_with($key, 'lib-')) {
                $slug = substr($key, 4);
                $weights = self::LIBRARY[$slug]['weights'];
                $variants = is_array($weights) ? array_map(static fn($w) => [$slug . '-' . $w, (string) $w], $weights)
                    : [[$slug, $weights]];
                foreach ($variants as [$file, $weight]) {
                    foreach (['latin' => self::RANGE_LATIN, 'latin-ext' => self::RANGE_LATINEXT] as $subset => $range) {
                        $url = $PAGE->theme->font_url('lib-' . $file . '-' . $subset . '.woff2', 'theme');
                        $css .= '@font-face{font-family:"' . $family . '";src:url("' . $url->out(false) . '") format("woff2");'
                            . 'font-weight:' . $weight . ';font-style:normal;font-display:swap;unicode-range:' . $range . '}';
                    }
                }
            } else {
                foreach (self::uploaded()[$key]['files'] as $file) {
                    $url = str_replace(['"', '\\', "\n", "\r", ')'], ['%22', '%5C', '', '', '%29'], $file['url']);
                    $css .= '@font-face{font-family:"' . $family . '";src:url("' . $url . '") format("'
                        . $file['format'] . '");font-weight:' . $file['weight'] . ';font-style:' . $file['style']
                        . ';font-display:swap}';
                }
            }
        }
        return $css;
    }

    /**
     * URL of the main file of a font for preloading (Latin subset of library fonts).
     *
     * @param string $key Key.
     * @return string|null
     */
    public static function preload_url(string $key): ?string {
        global $PAGE;
        if (!str_starts_with($key, 'lib-') || !self::exists($key)) {
            return null;
        }
        $slug = substr($key, 4);
        $file = is_array(self::LIBRARY[$slug]['weights']) ? $slug . '-400' : $slug;
        return $PAGE->theme->font_url('lib-' . $file . '-latin.woff2', 'theme')->out(false);
    }

    /**
     * Choices for the heading and body font settings, grouped.
     *
     * @param bool $heading For headings (offers the display font first).
     * @return array Grouped choices for admin_setting_configselect.
     */
    public static function choices(bool $heading): array {
        $str = static fn(string $id) => get_string($id, 'theme_lyra');
        $builtin = $heading
            ? ['display' => $str('font_display'), 'text' => $str('font_text'), 'brand' => $str('font_brand')]
            : ['text' => $str('font_text'), 'brand' => $str('font_brand')];
        $builtin['system'] = $str('font_system');
        $choices = [$str('fontgroup_lyra') => $builtin];
        foreach (self::LIBRARY as $key => $font) {
            $choices[$str('fontcategory_' . $font['category'])]['lib-' . $key] = $font['name'];
        }
        $uploaded = [];
        foreach (self::uploaded() as $key => $font) {
            $uploaded[$key] = $font['name'];
        }
        $uploaded['custom'] = $str('font_custom');
        $choices[$str('fontgroup_uploaded')] = $uploaded;
        return $choices;
    }
}
