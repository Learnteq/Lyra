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
 * Cache for output that every page prints but that rarely changes.
 *
 * Only for texts entered by administrators in the theme settings, formatted in the system context:
 * their output does not depend on the viewer apart from the language.
 *
 * @package    theme_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class outputcache {
    /**
     * format_text() of an admin text in the system context, cached per text and language.
     *
     * @param string $text HTML entered in the theme settings.
     * @param array $options Options for format_text (the context is always the system context).
     * @return string
     */
    public static function format_text(string $text, array $options = []): string {
        $key = 'ft_' . sha1($text . '|' . current_language() . '|' . json_encode($options));
        $cache = \cache::make('theme_lyra', 'output');
        $html = $cache->get($key);
        if ($html === false) {
            $html = format_text($text, FORMAT_HTML, ['context' => \context_system::instance()] + $options);
            $cache->set($key, $html);
        }
        return $html;
    }

    /**
     * Footer logos (url and alternative text), cached per language.
     *
     * Saving the logo setting calls reset() (theme_lyra_footerlogos_updated).
     *
     * @return array[] List of ['url' => string, 'alt' => string].
     */
    public static function footer_logos(): array {
        $key = 'logos_' . current_language();
        $cache = \cache::make('theme_lyra', 'output');
        $logos = $cache->get($key);
        if ($logos !== false) {
            return json_decode($logos, true);
        }
        $context = \context_system::instance();
        $logos = [];
        $files = get_file_storage()->get_area_files($context->id, 'theme_lyra', 'footerlogos', 0, 'sortorder, filename', false);
        foreach ($files as $file) {
            if (!$file->is_valid_image()) {
                continue;
            }
            $alt = preg_replace('/[-_]+/', ' ', pathinfo($file->get_filename(), PATHINFO_FILENAME));
            $logos[] = [
                'url' => \core\url::make_pluginfile_url($context->id, 'theme_lyra', 'footerlogos', 0, '/', $file->get_filename())
                    ->out(false),
                'alt' => format_string($alt),
            ];
        }
        $cache->set($key, json_encode($logos));
        return $logos;
    }

    /**
     * Drop all cached output, for example after the footer logos changed.
     */
    public static function reset(): void {
        \cache::make('theme_lyra', 'output')->purge();
    }
}
