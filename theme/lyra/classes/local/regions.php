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
 * Additional block regions and the page layouts.
 *
 * The layouts mirror Boost (theme/boost/config.php, identical in 5.2 and 5.3). Lyra adds up to
 * four regions to the drawer layouts chosen in the settings:
 *
 * - lyra-top: band below the header, above the page header,
 * - lyra-above: above the main content,
 * - lyra-below: below the main content,
 * - lyra-bottom: band above the footer.
 *
 * Region names are at most 16 characters (database field block_instances.defaultregion).
 * Each region lays out its blocks in a grid with a configurable number of columns. Empty regions
 * render nothing unless editing is on, so the default output equals Boost.
 *
 * @package    theme_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class regions {
    /** @var array<string, string> Region key => region name. */
    public const REGIONS = [
        'top' => 'lyra-top',
        'contenttop' => 'lyra-above',
        'contentbottom' => 'lyra-below',
        'bottom' => 'lyra-bottom',
    ];

    /** @var array<string, string> Default columns per region. */
    public const DEFAULT_COLUMNS = ['top' => 'auto', 'contenttop' => '1', 'contentbottom' => '1', 'bottom' => 'auto'];

    /** @var string[] Column options. */
    public const COLUMN_OPTIONS = ['auto', '1', '2', '3', '4'];

    /** @var string[] Drawer layouts that can get the extra regions. */
    public const LAYOUTS = ['frontpage', 'mydashboard', 'mycourses', 'course', 'incourse', 'coursecategory', 'standard',
        'mypublic', 'report', 'admin'];

    /** @var string[] Layouts with extra regions by default. */
    public const DEFAULT_LAYOUTS = ['frontpage', 'mydashboard', 'mycourses', 'course', 'incourse', 'coursecategory',
        'standard', 'mypublic'];

    /**
     * Layouts with extra regions according to the settings.
     *
     * @return string[]
     */
    public static function enabled_layouts(): array {
        if (during_initial_install()) {
            return [];
        }
        $enabled = get_config('theme_lyra', 'regionsenabled');
        if ($enabled !== false && !$enabled) {
            return [];
        }
        $layouts = get_config('theme_lyra', 'regionlayouts');
        $layouts = $layouts === false ? self::DEFAULT_LAYOUTS : array_filter(explode(',', (string) $layouts));
        return array_values(array_intersect(self::LAYOUTS, $layouts));
    }

    /**
     * Theme layouts: Boost layouts plus the Lyra regions.
     *
     * @return array
     */
    public static function layouts(): array {
        $drawers = static fn(array $options = []): array => [
            'file' => 'drawers.php',
            'regions' => ['side-pre'],
            'defaultregion' => 'side-pre',
        ] + ($options ? ['options' => $options] : []);
        $layouts = [
            'base' => ['file' => 'drawers.php', 'regions' => []],
            'standard' => $drawers(),
            'course' => $drawers(['langmenu' => true]),
            'coursecategory' => $drawers(),
            'incourse' => $drawers(),
            'frontpage' => $drawers(['nonavbar' => true]),
            'admin' => $drawers(),
            'mycourses' => $drawers(['nonavbar' => true]),
            'mydashboard' => $drawers(['nonavbar' => true, 'langmenu' => true]),
            'mypublic' => $drawers(),
            'login' => ['file' => 'login.php', 'regions' => [], 'options' => ['langmenu' => true]],
            'popup' => ['file' => 'columns1.php', 'regions' => [], 'options' => ['nofooter' => true, 'nonavbar' => true,
                'activityheader' => ['notitle' => true, 'nocompletion' => true, 'nodescription' => true]]],
            'frametop' => ['file' => 'columns1.php', 'regions' => [], 'options' => ['nofooter' => true,
                'nocoursefooter' => true, 'activityheader' => ['nocompletion' => true]]],
            'embedded' => ['file' => 'embedded.php', 'regions' => ['side-pre'], 'defaultregion' => 'side-pre'],
            'maintenance' => ['file' => 'maintenance.php', 'regions' => []],
            'print' => ['file' => 'columns1.php', 'regions' => [], 'options' => ['nofooter' => true, 'nonavbar' => false,
                'noactivityheader' => true]],
            'redirect' => ['file' => 'embedded.php', 'regions' => []],
            'report' => $drawers(),
            'secure' => ['file' => 'secure.php', 'regions' => ['side-pre'], 'defaultregion' => 'side-pre',
                'options' => ['activityheader' => ['notitle' => false]]],
        ];
        foreach (self::enabled_layouts() as $layout) {
            $layouts[$layout]['regions'] = array_merge(['side-pre'], array_values(self::REGIONS));
        }
        return $layouts;
    }

    /**
     * Columns setting of a region.
     *
     * @param string $key Region key.
     * @return string
     */
    public static function columns(string $key): string {
        $value = (string) get_config('theme_lyra', 'regioncolumns' . $key);
        return in_array($value, self::COLUMN_OPTIONS, true) ? $value : self::DEFAULT_COLUMNS[$key];
    }

    /**
     * Template context of the extra regions of the current page.
     *
     * @param \moodle_page $page Page.
     * @param \renderer_base $output Renderer.
     * @return array|null Region key => ['html', 'addblockbutton', 'columns'] for regions to show, or null.
     */
    public static function context(\moodle_page $page, \renderer_base $output): ?array {
        if (!$output instanceof \core_renderer) {
            return null;
        }
        $available = $page->blocks->get_regions();
        $editing = $page->user_is_editing();
        $context = [];
        foreach (self::REGIONS as $key => $region) {
            if (!in_array($region, $available, true)) {
                continue;
            }
            $hascontent = $page->blocks->region_has_content($region, $output);
            if (!$hascontent && !$editing) {
                continue;
            }
            $columns = self::columns($key);
            $context[$key] = [
                'region' => $region,
                // Resolved here: {{#str}} in Mustache does not expand variables inside the string key.
                'label' => get_string('region-' . $region, 'theme_lyra'),
                'columns' => $columns,
                'html' => self::name_region(
                    $output->blocks($region, ['lyra-region', 'lyra-region--' . $key, 'lyra-cols-' . $columns], 'section'),
                    $region,
                    get_string('region-' . $region, 'theme_lyra')
                ),
                'addblockbutton' => $editing ? $output->addblockbutton($region) : '',
                'editing' => $editing,
            ];
        }
        if ($context) {
            $context['bandwidth'] = get_config('theme_lyra', 'regionbandwidth') === 'full' ? 'full' : 'contained';
        }
        return $context ?: null;
    }

    /**
     * Give a block region its own name instead of the generic "Blocks".
     *
     * Core labels every block region except the main and supplementary ones "Blocks", so screen
     * readers would list several landmarks with the same name.
     *
     * @param string $html Block region HTML from core_renderer::blocks().
     * @param string $region Region name.
     * @param string $label Readable region name.
     * @return string HTML.
     */
    public static function name_region(string $html, string $region, string $label): string {
        $pattern = '~(<h2\b[^>]*\bid="' . preg_quote($region, '~') . '-block-region-heading"[^>]*>).*?(</h2>)~s';
        return preg_replace_callback($pattern, fn($m) => $m[1] . s($label) . $m[2], $html, 1);
    }
}
