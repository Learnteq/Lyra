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

namespace local_lyra\output;

use local_lyra\local\document;
use local_lyra\local\registry;
use local_lyra\local\render_context;
use local_lyra\local\section\base;
use local_lyra\local\style;
use local_lyra\local\visibility;

/**
 * Renders page documents section by section, with MUC caching.
 *
 * Visibility rules are evaluated before the cache lookup, so cached output never leaks
 * across audiences. Cache keys contain the revision id (immutable), the section uid,
 * the language, the theme revision and the section's own key parts.
 *
 * @package    local_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class renderer extends \plugin_renderer_base {
    /**
     * Render a whole document.
     *
     * @param array $document Normalised document.
     * @param render_context $context Render context (revision, preview, region).
     * @param bool $firstheadingh1 Whether the first heading of the page is the h1.
     * @return string HTML.
     */
    public function render_document(array $document, render_context $context, bool $firstheadingh1 = false): string {
        $html = '';
        $first = true;
        foreach ($document['sections'] as $index => $section) {
            $visible = visibility::is_visible($section['visibility']);
            if ((!$visible || !empty($section['hidden'])) && !$context->preview) {
                continue;
            }
            $html .= $this->render_section(
                $section,
                $context->for_section($section['uid'], $firstheadingh1 && $first),
                !$visible,
                $index === 0
            );
            $first = false;
        }
        return $html;
    }

    /**
     * Render one section (cached when possible).
     *
     * @param array $section Normalised section.
     * @param render_context $context Render context for this section.
     * @param bool $hidden Whether the section is hidden for the viewer (preview only).
     * @param bool $isfirst Whether this is the first section of the page.
     * @return string HTML.
     */
    public function render_section(array $section, render_context $context, bool $hidden = false, bool $isfirst = false): string {
        $class = registry::get_class($section['type']);
        if ($class === null) {
            return '';
        }
        /** @var base $instance */
        $instance = new $class($section['settings'], $section['variant'], $context);
        // Required on every render: a cached section must still get its behaviour.
        foreach ($instance->get_amd_modules() as $module) {
            $this->page->requires->js_call_amd($module, 'init');
        }
        $cacheable = $context->revisionid > 0 && !$context->preview && $instance->get_cache_scope() === base::CACHE_SITE;
        $key = null;
        if ($cacheable) {
            $key = sha1(json_encode([
                $context->revisionid, $section['uid'], current_language(), theme_get_revision(), $context->region,
                $context->firstheading, $instance->get_cache_key_parts(),
            ]));
            $cached = \cache::make('local_lyra', 'sections')->get($key);
            if ($cached !== false) {
                return $cached;
            }
        }
        try {
            $content = $this->render_from_template($instance->get_template(), $instance->export_for_template($this));
        } catch (\Throwable $e) {
            debugging('Lyra section ' . $section['type'] . ' failed: ' . $e->getMessage(), DEBUG_DEVELOPER);
            return '';
        }
        $html = $this->render_from_template('local_lyra/section_wrapper', [
            'uid' => $section['uid'],
            'type' => $section['type'],
            'variant' => $section['variant'],
            'classes' => style::classes($section['style']),
            'anchor' => $section['style']['anchor'],
            'labelledby' => str_contains($content, 'id="' . $section['uid'] . '-h"') ? $section['uid'] . '-h' : '',
            'herofirst' => $isfirst && $section['type'] === 'hero',
            'content' => $content,
            'hidden' => $hidden,
            'disabled' => !empty($section['hidden']),
            'preview' => $context->preview,
        ]);
        if ($cacheable && $key !== null) {
            \cache::make('local_lyra', 'sections')->set($key, $html);
        }
        return $html;
    }
}
