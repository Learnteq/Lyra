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

namespace theme_lyra\output;

use moodle_page;

/**
 * Adds the Lyra specific values to a Boost layout context.
 *
 * Keeping this out of the layout files means the layout files stay a near
 * verbatim copy of Boost and are easy to diff on upgrades.
 *
 * @package    theme_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class layout_context {
    /**
     * Extend a layout template context.
     *
     * @param array $context Boost layout context.
     * @param moodle_page $page Page.
     * @param \renderer_base $output Renderer (the Lyra core renderer).
     * @return array Extended context.
     */
    public static function extend(array $context, moodle_page $page, \renderer_base $output): array {
        global $CFG;
        $config = get_config('theme_lyra');
        $variant = in_array($config->headervariant ?? '', ['classic', 'centered', 'transparent'], true)
            ? $config->headervariant : 'classic';
        if ($variant === 'transparent' && $page->pagelayout !== 'frontpage') {
            $variant = 'classic';
        }

        $megamenu = $output instanceof core_renderer ? $output->lyra_megamenu() : [];
        foreach ($megamenu as $i => $item) {
            $children = [];
            foreach ($item['columns'] as $column) {
                foreach ($column['links'] as $link) {
                    $children[] = ['text' => $link['text'], 'url' => $link['url'], 'isactive' => false];
                }
            }
            $context['mobileprimarynav'][] = [
                'text' => $item['text'],
                'url' => $item['url'] ?? '#',
                'isactive' => false,
                'haschildren' => !empty($children),
                'children' => $children,
                'sort' => 'lyra' . $i,
            ];
        }

        $context = self::unmark_home($context, (string) $page->pagetype);

        \theme_lyra\local\perks::require_js($page);
        $context['lyra'] = [
            // Moodle 5.3 introduced the React primary navigation partials and the colour modes,
            // Moodle 5.2 the course index drawer heading and the sidebar toggle icons.
            'compat' => [
                'moodle52' => (int) ($CFG->branch ?? 0) >= 502,
                'moodle53' => (int) ($CFG->branch ?? 0) >= 503,
            ],
            'header' => [
                'variant' => $variant,
                'classic' => $variant === 'classic',
                'centered' => $variant === 'centered',
                'transparent' => $variant === 'transparent',
                'sticky' => ($config->headersticky ?? 'fixed') === 'smart' ? 'smart' : 'fixed',
                'megamenu' => $megamenu,
                'hasmegamenu' => !empty($megamenu),
                'focustoggle' => $output instanceof core_renderer ? $output->lyra_focus_toggle() : '',
                'colourtoggle' => $output instanceof core_renderer ? $output->lyra_colourmode_toggle() : '',
                'a11ypanel' => $output instanceof core_renderer ? $output->lyra_a11y_panel() : '',
                'palette' => \theme_lyra\local\perks::for_page($page)['palette'],
                'navalign' => in_array($config->headernavalign ?? 'start', ['start', 'center', 'end'], true)
                    ? ($config->headernavalign ?? 'start') : 'start',
                'showsitename' => !empty($config->headersitename),
                // Brand and dark headers switch Bootstrap components inside them to the dark scheme.
                'darkscope' => self::header_is_dark($config),
            ],
            'announcement' => $output instanceof core_renderer ? $output->lyra_announcement() : null,
            'builder' => self::builder_context($page),
            'regions' => \theme_lyra\local\regions::context($page, $output),
            'ticker' => class_exists('\\local_lyra\\api') ? \local_lyra\api::ticker_html() : '',
            'footer' => $output instanceof core_renderer ? $output->lyra_footer_context() : null,
            'jsonld' => $output instanceof core_renderer ? $output->lyra_jsonld() : '',
        ];
        return $context;
    }

    /**
     * Mark "Home" in the primary navigation only on the site home page.
     *
     * Moodle marks "Home" as the active primary item whenever no other item matches, for example
     * on course pages, activities and Lyra's own pages (found on the live site). Only the site home
     * page (page type site-index) is home; the mega menu or a custom menu item can still mark
     * other pages.
     *
     * @param array $context Template context with primarymoremenu and mobileprimarynav.
     * @param string $pagetype Page type.
     * @return array
     */
    public static function unmark_home(array $context, string $pagetype): array {
        if ($pagetype === 'site-index') {
            return $context;
        }
        foreach ($context['primarymoremenu']['nodearray'] ?? [] as $i => $node) {
            if (($node['key'] ?? '') === 'home') {
                $context['primarymoremenu']['nodearray'][$i]['isactive'] = false;
            }
        }
        // Moodle 5.3 passes the items to the React navigation as a JSON string.
        if (!empty($context['primarymoremenu']['reactprops'])) {
            $props = json_decode($context['primarymoremenu']['reactprops'], true);
            foreach ($props['items'] ?? [] as $i => $item) {
                if (($item['key'] ?? '') === 'home') {
                    $props['items'][$i]['active'] = false;
                }
            }
            $context['primarymoremenu']['reactprops'] = json_encode($props);
        }
        foreach ($context['mobileprimarynav'] ?? [] as $i => $node) {
            if (($node['key'] ?? '') === 'home') {
                $context['mobileprimarynav'][$i]['isactive'] = false;
            }
        }
        return $context;
    }

    /**
     * Whether the header renders light text on a dark or brand background.
     *
     * @param \stdClass $config Theme config.
     * @return bool
     */
    public static function header_is_dark(\stdClass $config): bool {
        $custom = \theme_lyra\local\colour::normalise($config->headerbg ?? null);
        if ($custom) {
            return \theme_lyra\local\colour::readable_on($custom) === '#ffffff';
        }
        return in_array($config->headerstyle ?? 'light', ['brand', 'dark'], true);
    }

    /**
     * Front page content from the Lyra builder (local_lyra), if installed and configured.
     *
     * The layout puts the builder output and the core main content marker into one main
     * landmark. In "replace" mode the core front page items are hidden with CSS
     * (html[data-lyra-frontreplace]); the sections themselves stay visible.
     *
     * @param moodle_page $page Page.
     * @return array|null ['html' => string, 'above' => bool, 'needsheading' => bool, 'heading' => string] or null.
     */
    public static function builder_context(moodle_page $page): ?array {
        if (!class_exists('\\local_lyra\\api') || !\local_lyra\api::is_frontpage($page)) {
            return null;
        }
        $html = \local_lyra\api::frontpage_html();
        if ($html === '') {
            return null;
        }
        return [
            'html' => $html,
            'above' => get_config('local_lyra', 'frontpagemode') === 'above',
            // Moodle hides the page heading on the front page: without a heading of its own in the
            // sections the page would have no main heading for screen readers.
            'needsheading' => !preg_match('/<h1[\s>]/i', $html),
            'heading' => format_string(get_site()->fullname, true, ['context' => \context_system::instance()]),
        ];
    }
}
