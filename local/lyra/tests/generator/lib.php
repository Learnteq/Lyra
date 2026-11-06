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

/**
 * Data generator of local_lyra.
 *
 * @package    local_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class local_lyra_generator extends component_generator_base {
    /**
     * Create a page, optionally from a preset or with sections, optionally published.
     *
     * @param array|stdClass $record title, slug, pagetype, preset, sections (JSON), patterns (comma separated
     *                               pattern keys), published
     * @return stdClass Page record.
     */
    public function create_page($record): stdClass {
        $record = (array) $record;
        $title = $record['title'] ?? 'Lyra page';
        $slug = $record['slug'] ?? \local_lyra\local\page_manager::clean_slug($title);
        if (!empty($record['preset'])) {
            $id = \local_lyra\local\presets::create_page($record['preset'], $slug, $title);
        } else {
            $id = \local_lyra\local\page_manager::create((object) ['title' => $title, 'slug' => $slug,
                'pagetype' => $record['pagetype'] ?? 'landing']);
        }
        $sections = !empty($record['sections']) ? json_decode($record['sections'], true) : [];
        foreach (array_filter(array_map('trim', explode(',', (string) ($record['patterns'] ?? '')))) as $key) {
            $file = __DIR__ . '/../../patterns/' . clean_param($key, PARAM_ALPHANUMEXT) . '.json';
            $section = json_decode(file_get_contents($file), true)['section'];
            $section['uid'] = 's-' . substr(md5($key), 0, 8);
            $sections[] = $section;
        }
        if ($sections) {
            \local_lyra\local\page_manager::save_draft($id, ['sections' => $sections]);
        }
        if (!empty($record['published'])) {
            \local_lyra\local\page_manager::publish($id);
        }
        return \local_lyra\local\page_manager::get($id);
    }
}
