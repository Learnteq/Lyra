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
 * Validation and normalisation of section settings against a JSON schema.
 *
 * Lyra uses a small, explicit subset of JSON schema ("properties" with a "type" per
 * property). Supported types:
 *
 * * string   single line text (maxLength, default)
 * * text     multi line plain text (maxLength)
 * * html     rich text, cleaned with the Moodle HTML purifier on output
 * * url      absolute http(s) URL, site relative path, mailto: or #anchor
 * * image    like url, plus "pix:" references to images shipped with a plugin
 * * datetime timestamp (0 = not set)
 * * boolean, integer (minimum, maximum), enum (enum: [...])
 * * intlist  list of positive integers (course or category ids)
 * * items    list of objects ("items": {"properties": ...}, maxItems)
 *
 * Unknown properties are dropped, invalid values fall back to the default.
 *
 * @package    local_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class schema {
    /**
     * Normalise a settings array against schema properties.
     *
     * @param array $properties Schema "properties".
     * @param mixed $input Settings.
     * @return array Clean settings containing every property.
     */
    public static function normalise(array $properties, $input): array {
        $input = is_array($input) ? $input : [];
        $out = [];
        foreach ($properties as $name => $definition) {
            $out[$name] = self::value($definition, array_key_exists($name, $input) ? $input[$name] : null);
        }
        return $out;
    }

    /**
     * Default value of a property.
     *
     * @param array $definition Property definition.
     * @return mixed
     */
    public static function default_value(array $definition) {
        if (array_key_exists('default', $definition)) {
            return $definition['default'];
        }
        return match ($definition['type'] ?? 'string') {
            'boolean' => false,
            'integer' => (int) ($definition['minimum'] ?? 0),
            'enum' => $definition['enum'][0] ?? '',
            'intlist', 'items' => [],
            default => '',
        };
    }

    /**
     * Normalise one value.
     *
     * @param array $definition Property definition.
     * @param mixed $value Raw value (null = missing).
     * @return mixed Clean value.
     */
    public static function value(array $definition, $value) {
        $default = self::default_value($definition);
        if ($value === null) {
            return $default;
        }
        switch ($definition['type'] ?? 'string') {
            case 'string':
                if (!is_scalar($value)) {
                    return $default;
                }
                $value = trim(preg_replace('/\s+/u', ' ', (string) $value));
                return \core_text::substr($value, 0, (int) ($definition['maxLength'] ?? 255));
            case 'text':
                if (!is_scalar($value)) {
                    return $default;
                }
                return \core_text::substr(trim((string) $value), 0, (int) ($definition['maxLength'] ?? 2000));
            case 'html':
                if (!is_scalar($value)) {
                    return $default;
                }
                // Stored as authored; always passed through format_text() when rendered.
                return \core_text::substr((string) $value, 0, (int) ($definition['maxLength'] ?? 20000));
            case 'url':
            case 'image':
                return is_scalar($value) ? (self::clean_url((string) $value, $definition['type'] === 'image') ?? $default)
                    : $default;
            case 'boolean':
                return is_bool($value) ? $value : in_array($value, [1, '1', 'true', 'yes'], true);
            case 'datetime':
                return is_numeric($value) ? max(0, (int) $value) : $default;
            case 'integer':
                if (!is_numeric($value)) {
                    return $default;
                }
                $value = (int) $value;
                if (isset($definition['minimum'])) {
                    $value = max((int) $definition['minimum'], $value);
                }
                if (isset($definition['maximum'])) {
                    $value = min((int) $definition['maximum'], $value);
                }
                return $value;
            case 'enum':
                return in_array($value, $definition['enum'] ?? [], true) ? $value : $default;
            case 'intlist':
                if (!is_array($value)) {
                    return $default;
                }
                $ids = array_values(array_unique(array_filter(array_map('intval', $value), static fn($v) => $v > 0)));
                return array_slice($ids, 0, (int) ($definition['maxItems'] ?? 100));
            case 'items':
                if (!is_array($value)) {
                    return $default;
                }
                $items = [];
                foreach (array_slice(array_values($value), 0, (int) ($definition['maxItems'] ?? 24)) as $item) {
                    $items[] = self::normalise($definition['items']['properties'] ?? [], $item);
                }
                return $items;
        }
        return $default;
    }

    /**
     * Clean a URL or image reference.
     *
     * @param string $raw Raw value.
     * @param bool $image Whether "pix:" references are allowed.
     * @return string|null Clean value, or null when not acceptable ('' stays '').
     */
    public static function clean_url(string $raw, bool $image = false): ?string {
        $raw = trim($raw);
        if ($raw === '') {
            return '';
        }
        if ($image && preg_match('#^pix:[a-z0-9_/-]+$#', $raw)) {
            return $raw;
        }
        if (preg_match('/^#[A-Za-z][A-Za-z0-9_-]*$/', $raw)) {
            return $raw;
        }
        if (str_starts_with($raw, 'mailto:') && !$image) {
            $email = clean_param(substr($raw, 7), PARAM_EMAIL);
            return $email !== '' ? 'mailto:' . $email : null;
        }
        if (str_starts_with($raw, '/')) {
            $local = clean_param($raw, PARAM_LOCALURL);
            return $local !== '' ? $raw : null;
        }
        $url = clean_param($raw, PARAM_URL);
        return ($url !== '' && preg_match('#^https?://#i', $url)) ? $url : null;
    }

    /**
     * Resolve a stored URL or image reference to an absolute URL for output.
     *
     * @param string $value Clean value.
     * @param string $component Component for "pix:" references.
     * @return string Absolute URL or ''.
     */
    public static function resolve_url(string $value, string $component = 'local_lyra'): string {
        global $OUTPUT;
        if (
            $value === '' || str_starts_with($value, '#') || str_starts_with($value, 'mailto:')
                || preg_match('#^https?://#i', $value)
        ) {
            return $value;
        }
        if (str_starts_with($value, 'pix:')) {
            return $OUTPUT->image_url(substr($value, 4), $component)->out(false);
        }
        return (new \core\url($value))->out(false);
    }
}
