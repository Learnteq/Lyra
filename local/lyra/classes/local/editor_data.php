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
 * Data for the visual editor: section types with labelled schemas, patterns, style and
 * visibility options. Labels come from the language pack:
 *
 * - prop_<property> for settings (fallback: the property name),
 * - opt_<property>_<value> or opt_<value> for choices (fallback: the value),
 * - section_<type> and section_<type>_desc for the library.
 *
 * @package    local_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class editor_data {
    /**
     * A string if it exists.
     *
     * @param string $key Key.
     * @param string $component Component.
     * @param string $fallback Fallback.
     * @return string
     */
    private static function str(string $key, string $component, string $fallback): string {
        $manager = get_string_manager();
        if ($manager->string_exists($key, $component)) {
            return get_string($key, $component);
        }
        if ($component !== 'local_lyra' && $manager->string_exists($key, 'local_lyra')) {
            return get_string($key, 'local_lyra');
        }
        return $fallback;
    }

    /**
     * Label a schema property (recursively for item lists).
     *
     * @param string $name Property.
     * @param array $definition Definition.
     * @param string $component Component.
     * @return array
     */
    public static function property(string $name, array $definition, string $component): array {
        $out = [
            'name' => $name,
            'type' => $definition['type'] ?? 'string',
            'label' => self::str('prop_' . $name, $component, ucfirst($name)),
            'help' => self::str('prop_' . $name . '_help', $component, ''),
            'default' => schema::default_value($definition),
        ];
        foreach (['maxLength', 'minimum', 'maximum', 'maxItems'] as $key) {
            if (isset($definition[$key])) {
                $out[$key] = $definition[$key];
            }
        }
        if (($definition['type'] ?? '') === 'enum') {
            $out['options'] = array_map(static fn($value) => [
                'value' => (string) $value,
                'label' => self::str(
                    'opt_' . $name . '_' . $value,
                    $component,
                    self::str('opt_' . $value, $component, (string) $value)
                ),
            ], $definition['enum'] ?? []);
        }
        if (($definition['type'] ?? '') === 'items') {
            $out['itemlabel'] = self::str('item_' . $name, $component, get_string('item', 'local_lyra'));
            $out['properties'] = [];
            foreach ($definition['items']['properties'] ?? [] as $child => $childdef) {
                $out['properties'][] = self::property($child, $childdef, $component);
            }
        }
        return $out;
    }

    /**
     * Section types the current user may add, with labelled schemas.
     *
     * @param \context $context Page context.
     * @return array
     */
    public static function types(\context $context): array {
        $types = [];
        foreach (registry::get_types() as $type => $class) {
            $component = $class::get_component();
            $capability = $class::get_required_capability();
            $properties = [];
            foreach ($class::get_schema()['properties'] ?? [] as $name => $definition) {
                $properties[] = self::property($name, $definition, $component);
            }
            $types[] = [
                'type' => $type,
                'name' => $class::get_name(),
                'description' => self::str('section_' . $type . '_desc', $component, ''),
                'category' => $class::get_schema()['category'] ?? 'content',
                'allowed' => $capability === null || has_capability($capability, $context),
                'variants' => array_map(static fn($variant) => [
                    'value' => $variant,
                    'label' => self::str('variant_' . $variant, $component, ucfirst($variant)),
                ], $class::get_variants()),
                'properties' => $properties,
                'defaults' => $class::normalise_settings([]),
            ];
        }
        return $types;
    }

    /**
     * Patterns: preconfigured sections from patterns/*.json of local_lyra.
     *
     * Sample texts come in the language of the person editing when patterns/lang/<lang>/<key>.json
     * exists (also for variants such as de_du, which fall back to de); otherwise in English.
     *
     * @param string|null $lang Language code, default the current language.
     * @return array
     */
    public static function patterns(?string $lang = null): array {
        $dir = __DIR__ . '/../../patterns';
        $langs = array_unique(array_filter([$lang ?? current_language(), explode('_', $lang ?? current_language())[0]]));
        $patterns = [];
        foreach (glob($dir . '/*.json') ?: [] as $file) {
            $key = basename($file, '.json');
            foreach ($langs as $code) {
                $localised = $dir . '/lang/' . clean_param($code, PARAM_ALPHANUMEXT) . '/' . $key . '.json';
                if (is_readable($localised)) {
                    $file = $localised;
                    break;
                }
            }
            $data = json_decode(file_get_contents($file), true);
            if (!is_array($data) || !isset($data['section']['type']) || !registry::get_class($data['section']['type'])) {
                continue;
            }
            $document = document::normalise(['sections' => [$data['section']]]);
            if (!$document['sections']) {
                continue;
            }
            $section = $document['sections'][0];
            unset($section['uid']);
            $patterns[] = [
                'key' => $key,
                'name' => self::str('pattern_' . $key, 'local_lyra', $key),
                'category' => (string) ($data['category'] ?? 'content'),
                'type' => $section['type'],
                'section' => $section,
            ];
        }
        usort($patterns, static fn($a, $b) => strcmp($a['name'], $b['name']));
        return $patterns;
    }

    /**
     * Style options with labels.
     *
     * @return array
     */
    public static function style_options(): array {
        $out = [];
        foreach (style::OPTIONS as $key => $values) {
            $out[] = [
                'name' => $key,
                'label' => get_string('style_' . $key, 'local_lyra'),
                'options' => array_map(static fn($value) => [
                    'value' => $value,
                    'label' => get_string('style_' . $key . '_' . $value, 'local_lyra'),
                ], $values),
            ];
        }
        return $out;
    }

    /**
     * Visibility options: audiences, roles, cohorts, languages.
     *
     * @return array
     */
    public static function visibility_options(): array {
        global $CFG;
        require_once($CFG->dirroot . '/cohort/lib.php');
        $roles = [];
        foreach (role_fix_names(get_all_roles()) as $role) {
            if (!in_array($role->archetype, ['guest', 'user', 'frontpage'], true)) {
                $roles[] = ['value' => $role->shortname, 'label' => $role->localname];
            }
        }
        $cohorts = [];
        foreach (\cohort_get_all_cohorts(0, 500)['cohorts'] as $cohort) {
            $cohorts[] = ['value' => (int) $cohort->id, 'label' => format_string($cohort->name)];
        }
        $langs = [];
        foreach (get_string_manager()->get_list_of_translations() as $code => $name) {
            $langs[] = ['value' => $code, 'label' => $name];
        }
        return [
            'audiences' => array_map(static fn($value) => ['value' => $value,
                'label' => get_string('audience_' . $value, 'local_lyra')], visibility::AUDIENCES),
            'roles' => $roles,
            'cohorts' => $cohorts,
            'langs' => $langs,
            'breakpoints' => array_map(static fn($value) => ['value' => $value,
                'label' => get_string('breakpoint_' . $value, 'local_lyra')], style::BREAKPOINTS),
        ];
    }

    /**
     * Demo images that ship with the plugin (for the image picker).
     *
     * @return array
     */
    public static function demo_images(): array {
        global $OUTPUT;
        $out = [];
        foreach (glob(__DIR__ . '/../../pix/demo/*.{svg,png,jpg}', GLOB_BRACE) ?: [] as $file) {
            $name = pathinfo($file, PATHINFO_FILENAME);
            $out[] = ['url' => 'pix:demo/' . $name, 'previewurl' => $OUTPUT->image_url('demo/' . $name, 'local_lyra')->out(false),
                'filename' => $name];
        }
        return $out;
    }

    /** @var string[] Library categories in display order. */
    public const CATEGORIES = ['header', 'text', 'media', 'courses', 'trust', 'action'];

    /**
     * Labels of the library categories.
     *
     * @return array<string, string>
     */
    public static function categories(): array {
        $out = [];
        foreach (self::CATEGORIES as $category) {
            $out[$category] = get_string('category_' . $category, 'local_lyra');
        }
        return $out;
    }

    /**
     * Icons used by the editor, rendered with the icon API.
     *
     * @param \renderer_base $output Renderer.
     * @return array<string, string>
     */
    public static function icons(\renderer_base $output): array {
        $icons = [];
        foreach (
            ['drag' => 'i/dragdrop', 'up' => 't/up', 'down' => 't/down', 'hide' => 't/hide', 'show' => 't/show',
                'duplicate' => 't/copy', 'delete' => 't/delete'] as $key => $pix
        ) {
            $icons[$key] = $output->pix_icon($pix, '', 'core', ['aria-hidden' => 'true']);
        }
        return $icons;
    }
}
