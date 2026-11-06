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

use stdClass;

/**
 * Live customizer: the design settings that can be changed with instant preview, the preview
 * CSS for unsaved values and saving them.
 *
 * Field labels and choices are taken from the admin settings, so the customizer and the
 * settings pages always show the same options.
 *
 * @package    theme_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class customizer {
    /** @var array<string, string[]> Groups and their settings, in display order. */
    public const GROUPS = [
        'skin' => ['preset'],
        'colours' => ['primary', 'accent', 'ink', 'canvas', 'surface'],
        'coloursdark' => ['primarydark', 'accentdark', 'canvasdark', 'surfacedark'],
        'typography' => ['headingfont', 'bodyfont', 'basefontsize', 'typescale'],
        'shape' => ['radius', 'density', 'shadow', 'layoutwidth', 'headerstyle'],
        'buttons' => ['buttonstyle', 'buttonhover', 'buttonsize', 'buttonweight', 'buttontransform', 'linkeffect', 'cardhover',
            'accentline', 'linkstyle'],
    ];

    /**
     * All setting names of the customizer.
     *
     * @return string[]
     */
    public static function names(): array {
        return array_merge(...array_values(self::GROUPS));
    }

    /**
     * Find the admin setting objects of theme_lyra by name.
     *
     * @return array<string, \admin_setting>
     */
    public static function admin_settings(): array {
        global $CFG;
        require_once($CFG->libdir . '/adminlib.php');
        $page = admin_get_root(false, true)->locate('themesettinglyra');
        $out = [];
        if (!$page) {
            return $out;
        }
        foreach ($page->get_tabs() as $tab) {
            foreach ($tab->settings as $setting) {
                if ($setting->plugin === 'theme_lyra') {
                    $out[$setting->name] = $setting;
                }
            }
        }
        return $out;
    }

    /**
     * Field definitions for the customizer form.
     *
     * @return array Groups with fields.
     */
    public static function fields(): array {
        $settings = self::admin_settings();
        $config = get_config('theme_lyra');
        $tokens = tokens::resolve($config);
        $groups = [];
        foreach (self::GROUPS as $group => $names) {
            $fields = [];
            foreach ($names as $name) {
                $setting = $settings[$name] ?? null;
                if (!$setting) {
                    continue;
                }
                $value = (string) ($config->{$name} ?? $setting->get_defaultsetting() ?? '');
                $field = [
                    'name' => $name,
                    'label' => $setting->visiblename,
                    'value' => $value,
                    'colour' => $setting instanceof \theme_lyra\admin\setting_colour,
                    'placeholder' => (string) ($tokens[$name] ?? ''),
                    'options' => [],
                ];
                if ($setting instanceof \admin_setting_configselect) {
                    $setting->load_choices();
                    $grouped = [];
                    foreach ($setting->optgroups ?? [] as $options) {
                        $grouped += $options;
                    }
                    $option = static fn($key, $label) => ['value' => (string) $key, 'label' => (string) $label,
                        'selected' => (string) $key === $value];
                    foreach ($setting->choices as $key => $label) {
                        if (!array_key_exists($key, $grouped)) {
                            $field['options'][] = $option($key, $label);
                        }
                    }
                    $field['groups'] = [];
                    foreach ($setting->optgroups ?? [] as $grouplabel => $options) {
                        $field['groups'][] = ['label' => $grouplabel, 'options' => array_map(
                            $option,
                            array_keys($options),
                            $options
                        )];
                    }
                }
                $fields[] = $field;
            }
            $groups[] = ['key' => $group, 'label' => get_string('customizer_' . $group, 'theme_lyra'), 'fields' => $fields,
                'open' => $group === 'skin' || $group === 'colours'];
        }
        return $groups;
    }

    /**
     * Clean submitted values: only known settings, only allowed values.
     *
     * @param array $values Name => value.
     * @return array<string, string>
     */
    public static function clean(array $values): array {
        $settings = self::admin_settings();
        $clean = [];
        foreach (self::names() as $name) {
            if (!array_key_exists($name, $values) || !isset($settings[$name])) {
                continue;
            }
            $value = trim((string) $values[$name]);
            $setting = $settings[$name];
            if ($setting instanceof \theme_lyra\admin\setting_colour) {
                $value = $value === '' ? '' : (colour::normalise($value) ?? null);
            } else if ($setting instanceof \admin_setting_configselect) {
                $setting->load_choices();
                $value = array_key_exists($value, $setting->choices) ? $value : null;
            }
            if ($value !== null) {
                $clean[$name] = $value;
            }
        }
        return $clean;
    }

    /**
     * Config with unsaved values applied.
     *
     * @param array<string, string> $values Clean values.
     * @return stdClass
     */
    public static function config(array $values): stdClass {
        $config = clone get_config('theme_lyra');
        foreach ($values as $name => $value) {
            $config->{$name} = $value;
        }
        return $config;
    }

    /**
     * Preview data: token CSS, html attributes and a contrast report.
     *
     * @param array<string, string> $values Clean values.
     * @return array
     */
    public static function preview(array $values): array {
        $config = self::config($values);
        $tokens = tokens::resolve($config);
        $attributes = tokens::style_attributes($tokens);
        $attributes['data-lyra-layout'] = ($config->layoutwidth ?? 'boxed') === 'full' ? 'full' : 'boxed';
        $headerstyle = (string) ($config->headerstyle ?? 'light');
        $attributes['data-lyra-headerstyle'] = in_array($headerstyle, ['light', 'brand', 'dark', 'glass', 'custom'], true)
            ? $headerstyle : 'light';
        $roles = tokens::colour_roles(
            $tokens['primary'],
            $tokens['accent'],
            $tokens['ink'],
            $tokens['canvas'],
            $tokens['surface']
        );
        $report = [];
        foreach (
            [
            // Brand colour: decorative and large elements only, so the 3:1 rule for non-text contrast applies.
            'reportbrand' => ['lyra-brand', 'lyra-canvas', colour::AA_UI],
            'reportprimary' => ['lyra-primary', 'lyra-on-primary', colour::AA_TEXT],
            'reportlink' => ['lyra-link', 'lyra-canvas', colour::AA_TEXT],
            'reportink' => ['lyra-ink', 'lyra-canvas', colour::AA_TEXT],
            'reportmuted' => ['lyra-ink-muted', 'lyra-canvas', colour::AA_TEXT],
            ] as $key => [$fg, $bg, $minimum]
        ) {
            $ratio = colour::contrast($roles[$fg], $roles[$bg]);
            $report[] = ['label' => get_string('customizer_' . $key, 'theme_lyra'), 'colour' => $roles[$fg],
                'background' => $roles[$bg], 'ratio' => number_format($ratio, 1), 'pass' => $ratio >= $minimum];
        }
        $adjusted = strtolower($roles['lyra-primary']) !== strtolower($roles['lyra-brand']);
        return [
            'css' => fonts::fontface([$tokens['headingfont'], $tokens['bodyfont']]) . tokens::css($config),
            'attributes' => array_map(
                static fn($name, $value) => ['name' => $name, 'value' => (string) $value],
                array_keys($attributes),
                $attributes
            ),
            'report' => $report,
            'note' => $adjusted ? get_string('customizer_adjusted', 'theme_lyra', (object) ['brand' => $roles['lyra-brand'],
                'primary' => $roles['lyra-primary']]) : '',
        ];
    }

    /**
     * Save values (only those that changed).
     *
     * @param array<string, string> $values Clean values.
     * @return int Number of changed settings.
     */
    public static function save(array $values): int {
        $changed = 0;
        foreach ($values as $name => $value) {
            $old = get_config('theme_lyra', $name);
            if ((string) $old !== $value) {
                set_config($name, $value, 'theme_lyra');
                add_to_config_log($name, (string) $old, $value, 'theme_lyra');
                $changed++;
            }
        }
        // Tokens and style attributes are applied at runtime: no theme cache reset (no SCSS recompile) is needed.
        return $changed;
    }
}
