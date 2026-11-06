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
 * The page document: an ordered list of sections with settings, style and visibility.
 *
 *     {"schemaversion": 1, "sections": [{"uid": "s-1a2b", "type": "hero", "variant": "split",
 *       "settings": {...}, "style": {...}, "visibility": {...}}]}
 *
 * @package    local_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class document {
    /** @var int Current document schema version. */
    public const SCHEMAVERSION = 1;

    /** @var int Maximum number of sections per page. */
    public const MAXSECTIONS = 60;

    /**
     * An empty document.
     *
     * @return array
     */
    public static function empty(): array {
        return ['schemaversion' => self::SCHEMAVERSION, 'sections' => []];
    }

    /**
     * Decode and normalise a document. Unknown section types are dropped.
     *
     * @param array|string|null $raw Raw document (array or JSON).
     * @param array $dropped Receives the types that were dropped.
     * @return array Normalised document.
     */
    public static function normalise($raw, array &$dropped = []): array {
        if (is_string($raw)) {
            $raw = json_decode($raw, true);
        }
        $raw = is_array($raw) ? $raw : [];
        $sections = [];
        $uids = [];
        foreach (array_slice(is_array($raw['sections'] ?? null) ? $raw['sections'] : [], 0, self::MAXSECTIONS) as $section) {
            if (!is_array($section)) {
                continue;
            }
            $type = (string) ($section['type'] ?? '');
            $class = registry::get_class($type);
            if ($class === null) {
                $dropped[] = $type;
                continue;
            }
            $uid = strtolower((string) ($section['uid'] ?? ''));
            if (!preg_match('/^[a-z0-9-]{4,40}$/', $uid) || isset($uids[$uid])) {
                $uid = self::new_uid();
            }
            $uids[$uid] = true;
            $variants = $class::get_variants();
            $sections[] = [
                'uid' => $uid,
                'type' => $type,
                'variant' => in_array($section['variant'] ?? null, $variants, true) ? $section['variant'] : $variants[0],
                'settings' => $class::normalise_settings($section['settings'] ?? []),
                'style' => style::normalise($section['style'] ?? []),
                'visibility' => visibility::normalise($section['visibility'] ?? []),
                'hidden' => !empty($section['hidden']),
            ];
        }
        return ['schemaversion' => self::SCHEMAVERSION, 'sections' => $sections];
    }

    /**
     * New random section uid.
     *
     * @return string
     */
    public static function new_uid(): string {
        return 's-' . substr(bin2hex(random_bytes(6)), 0, 10);
    }

    /**
     * Encode for storage.
     *
     * @param array $document Normalised document.
     * @return string JSON.
     */
    public static function encode(array $document): string {
        return json_encode($document, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    }
}
