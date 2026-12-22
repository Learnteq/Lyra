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
 * Parser for the simple link list syntax used by footer and mega menu settings.
 *
 * Syntax (one entry per line, same spirit as Moodle custom menu items):
 *
 *     # Column or group heading
 *     Link text|https://example.org/page
 *     Link text|/course/index.php
 *     -Nested link|/local/page.php        (mega menu only: belongs to the previous group)
 *
 * Empty lines and lines starting with // are ignored. Texts are passed through
 * format_string() so the multilang filter works.
 *
 * @package    theme_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class linklist {
    /** @var string[] Social networks with a matching Font Awesome brand icon. */
    public const NETWORKS = [
        'bluesky', 'facebook', 'github', 'instagram', 'linkedin', 'mastodon',
        'threads', 'tiktok', 'x', 'xing', 'youtube', 'website', 'email',
    ];

    /**
     * Resolve a URL from the settings to an absolute, safe URL.
     *
     * @param string $raw The raw URL part.
     * @return string|null Absolute URL, or null when the value is not acceptable.
     */
    public static function clean_url(string $raw): ?string {
        $raw = trim($raw);
        if ($raw === '') {
            return null;
        }
        if (str_starts_with($raw, 'mailto:')) {
            $email = clean_param(substr($raw, 7), PARAM_EMAIL);
            return $email !== '' ? 'mailto:' . $email : null;
        }
        if (str_starts_with($raw, '/')) {
            $local = clean_param($raw, PARAM_LOCALURL);
            return $local !== '' ? (new \core\url($local))->out(false) : null;
        }
        $url = clean_param($raw, PARAM_URL);
        if ($url === '' || !preg_match('#^https?://#i', $url)) {
            return null;
        }
        return $url;
    }

    /**
     * Parse a "text|url" line.
     *
     * @param string $line The line.
     * @param \context $context Context for format_string().
     * @return array|null ['text' => string, 'url' => string|null, 'external' => bool]
     */
    public static function parse_link(string $line, \context $context): ?array {
        $parts = array_map('trim', explode('|', $line, 2));
        if ($parts[0] === '') {
            return null;
        }
        $url = isset($parts[1]) ? self::clean_url($parts[1]) : null;
        if (isset($parts[1]) && $parts[1] !== '' && $url === null) {
            // Invalid URL: drop the entry rather than render a broken link.
            return null;
        }
        $external = $url !== null && preg_match('#^https?://#i', $url)
            && !str_starts_with($url, (new \core\url('/'))->out(false));
        return [
            'text' => format_string($parts[0], true, ['context' => $context]),
            'url' => $url,
            'external' => (bool) $external,
        ];
    }

    /**
     * Parse grouped links (footer columns, mega menu panels).
     *
     * @param string|null $raw Setting value.
     * @param \context $context Context for format_string().
     * @param int $maxgroups Maximum number of groups.
     * @return array List of ['heading' => string, 'links' => array, 'haslinks' => bool]
     */
    public static function parse_groups(?string $raw, \context $context, int $maxgroups = 4): array {
        $groups = [];
        $current = null;
        foreach (preg_split('/\R/', (string) $raw) as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '//')) {
                continue;
            }
            if (str_starts_with($line, '#')) {
                if ($current !== null) {
                    $groups[] = $current;
                }
                $current = [
                    'heading' => format_string(trim(substr($line, 1)), true, ['context' => $context]),
                    'links' => [],
                ];
                continue;
            }
            $nested = str_starts_with($line, '-');
            $link = self::parse_link(ltrim($line, '- '), $context);
            if ($link === null) {
                continue;
            }
            if ($current === null) {
                $current = ['heading' => '', 'links' => []];
            }
            $link['nested'] = $nested;
            $current['links'][] = $link;
        }
        if ($current !== null) {
            $groups[] = $current;
        }
        $groups = array_slice($groups, 0, $maxgroups);
        foreach ($groups as $i => $group) {
            $groups[$i]['haslinks'] = !empty($group['links']);
            $groups[$i]['hasheading'] = $group['heading'] !== '';
        }
        return $groups;
    }

    /**
     * Parse flat links (legal links).
     *
     * @param string|null $raw Setting value.
     * @param \context $context Context.
     * @return array List of links.
     */
    public static function parse_links(?string $raw, \context $context): array {
        $links = [];
        foreach (preg_split('/\R/', (string) $raw) as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '//') || str_starts_with($line, '#')) {
                continue;
            }
            $link = self::parse_link($line, $context);
            if ($link !== null && $link['url'] !== null) {
                $links[] = $link;
            }
        }
        return $links;
    }

    /**
     * Parse social links ("network|url").
     *
     * @param string|null $raw Setting value.
     * @return array List of ['network' => string, 'label' => string, 'url' => string, 'icon' => string]
     */
    public static function parse_social(?string $raw): array {
        $out = [];
        foreach (preg_split('/\R/', (string) $raw) as $line) {
            $parts = array_map('trim', explode('|', trim($line), 2));
            if (count($parts) !== 2) {
                continue;
            }
            $network = strtolower($parts[0]);
            if (!in_array($network, self::NETWORKS, true)) {
                continue;
            }
            $url = self::clean_url($network === 'email' && !str_starts_with($parts[1], 'mailto:')
                ? 'mailto:' . $parts[1] : $parts[1]);
            if ($url === null) {
                continue;
            }
            $out[] = [
                'network' => $network,
                'label' => get_string('social_' . $network, 'theme_lyra'),
                'url' => $url,
                'icon' => 'social/' . $network,
                'svg' => self::brand_svg($network),
            ];
        }
        return $out;
    }

    /**
     * Inline SVG of a brand icon (pix/social), so the footer does not load the Font Awesome brands
     * font (about 120 KB) for a few icons. Website and email use the solid icon font, which Moodle loads anyway.
     *
     * @param string $network Network key from NETWORKS.
     * @return string|null SVG markup, or null when there is no brand file.
     */
    public static function brand_svg(string $network): ?string {
        global $CFG;
        $file = $CFG->dirroot . '/theme/lyra/pix/social/' . $network . '.svg';
        // The files for website and email are only the fallback of the icon map, the footer keeps the font icon.
        if (in_array($network, ['website', 'email'], true) || !in_array($network, self::NETWORKS, true) || !is_readable($file)) {
            return null;
        }
        // The licence comment stays in the file (pix/social/LICENSE-FontAwesome.txt), not in every page.
        $svg = preg_replace('/<!--.*?-->/s', '', (string) file_get_contents($file));
        $attributes = 'class="icon lyra-social__svg" aria-hidden="true" focusable="false" fill="currentColor"';
        return str_replace('<svg ', '<svg ' . $attributes . ' ', $svg);
    }
}
