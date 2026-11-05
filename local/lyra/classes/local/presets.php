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

namespace local_lyra\local;

/**
 * Starter presets: page documents shipped as JSON files in local/lyra/presets.
 *
 * @package    local_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class presets {
    /**
     * All presets.
     *
     * @return array<string, array> name => decoded preset (title, description, document ...)
     */
    public static function get_all(): array {
        $out = [];
        foreach (glob(__DIR__ . '/../../presets/*.json') as $file) {
            $data = json_decode(file_get_contents($file), true);
            if (is_array($data) && !empty($data['lyra'])) {
                $out[basename($file, '.json')] = $data;
            }
        }
        ksort($out);
        return $out;
    }

    /**
     * Create a page from a preset.
     *
     * @param string $name Preset name.
     * @param string|null $slug Slug override.
     * @param string|null $title Title override.
     * @return int Page id.
     */
    public static function create_page(string $name, ?string $slug = null, ?string $title = null): int {
        $all = self::get_all();
        if (!isset($all[$name])) {
            throw new \moodle_exception('invalidpreset', 'local_lyra');
        }
        return page_manager::import(json_encode($all[$name]), $slug, $title);
    }
}
