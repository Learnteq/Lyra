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

namespace local_lyra;

use local_lyra\local\document;
use local_lyra\local\page_manager;
use local_lyra\local\render_context;

/**
 * Public API of the Lyra builder, used by theme_lyra and block_lyra.
 *
 * @package    local_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class api {
    /** @var array|null Page rendered as the main content of the current request (for head meta data). */
    private static ?array $current = null;

    /**
     * Published document of a page (cached).
     *
     * @param int $pageid Page id.
     * @return array|null ['page' => stdClass, 'revisionid' => int, 'document' => array] or null.
     */
    public static function get_published(int $pageid): ?array {
        $cache = \cache::make('local_lyra', 'pages');
        $entry = $cache->get('p' . $pageid);
        if ($entry === false) {
            $page = page_manager::get($pageid, IGNORE_MISSING);
            $revision = $page && $page->publishedrevid ? page_manager::get_published_revision($pageid) : null;
            $entry = $revision ? [
                'page' => $page,
                'revisionid' => (int) $revision->id,
                'document' => document::normalise($revision->document),
            ] : ['page' => null];
            $cache->set('p' . $pageid, $entry);
        }
        return $entry['page'] ? $entry : null;
    }

    /**
     * Render the published version of a page.
     *
     * @param int $pageid Page id.
     * @param string $region page, frontpage or block.
     * @param bool $firstheadingh1 Whether the page's h1 comes from the first section.
     * @return string HTML ('' when not published, hidden or not accessible).
     */
    public static function render_page(int $pageid, string $region = 'page', bool $firstheadingh1 = false): string {
        global $PAGE;
        $published = self::get_published($pageid);
        if (!$published || !$published['page']->visible) {
            return '';
        }
        if ($published['page']->requirelogin && (!isloggedin() || isguestuser())) {
            return '';
        }
        /** @var output\renderer $renderer */
        $renderer = $PAGE->get_renderer('local_lyra');
        $context = new render_context(
            \context::instance_by_id($published['page']->contextid),
            $published['revisionid'],
            '',
            false,
            false,
            $region,
            $pageid
        );
        return $renderer->render_document($published['document'], $context, $firstheadingh1);
    }

    /** @var int Number of role based front page rules in the settings. */
    public const FRONTPAGE_RULES = 5;

    /** @var int|null Request cache of the front page for the current user. */
    private static ?int $frontpageid = null;

    /**
     * The builder page shown on the front page for the current user.
     *
     * The role based rules (Lyra builder > Settings) are checked from top to bottom; the first rule
     * whose published page exists and whose audience and roles match wins. Otherwise the default
     * front page applies. Uses the same checks as the visibility rules of sections.
     *
     * @return int Page id, 0 when the front page shows no builder page.
     */
    public static function frontpage_id(): int {
        if (self::$frontpageid !== null) {
            return self::$frontpageid;
        }
        $config = get_config('local_lyra');
        for ($i = 1; $i <= self::FRONTPAGE_RULES; $i++) {
            $pageid = (int) ($config->{'frontrule' . $i . 'page'} ?? 0);
            if (!$pageid || self::get_published($pageid) === null) {
                continue;
            }
            $roles = trim((string) ($config->{'frontrule' . $i . 'roles'} ?? ''));
            $rules = local\visibility::normalise([
                'audience' => $config->{'frontrule' . $i . 'audience'} ?? 'all',
                'roles' => $roles === '' ? [] : explode(',', $roles),
            ]);
            if (local\visibility::is_visible($rules)) {
                return self::$frontpageid = $pageid;
            }
        }
        return self::$frontpageid = (int) ($config->frontpageid ?? 0);
    }

    /**
     * Ids of all pages that are used as a front page (default or in a role based rule).
     *
     * @return int[]
     */
    public static function frontpage_ids(): array {
        $config = get_config('local_lyra');
        $ids = [(int) ($config->frontpageid ?? 0)];
        for ($i = 1; $i <= self::FRONTPAGE_RULES; $i++) {
            $ids[] = (int) ($config->{'frontrule' . $i . 'page'} ?? 0);
        }
        return array_values(array_unique(array_filter($ids)));
    }

    /**
     * Reset the request caches (tests, user switches).
     */
    public static function reset_frontpage_cache(): void {
        self::$frontpageid = null;
        local\visibility::reset_caches();
    }

    /**
     * Whether a page is the site front page.
     *
     * Moodle error pages ("No access", "Section error") keep the page type site-index, but use
     * another layout; checking both keeps the builder front page off error pages.
     *
     * @param \moodle_page $page Page.
     * @return bool
     */
    public static function is_frontpage(\moodle_page $page): bool {
        return $page->pagetype === 'site-index' && $page->pagelayout === 'frontpage';
    }

    /**
     * Front page content, if a builder page is assigned to the front page.
     *
     * @return string HTML.
     */
    public static function frontpage_html(): string {
        $pageid = self::frontpage_id();
        if (!$pageid) {
            return '';
        }
        self::set_current($pageid);
        return self::render_page($pageid, 'frontpage', true);
    }

    /**
     * Whether the front page currently shows a builder page.
     *
     * @return bool
     */
    public static function frontpage_active(): bool {
        $pageid = self::frontpage_id();
        return $pageid && self::get_published($pageid) !== null;
    }

    /**
     * Remember the page rendered as main content (meta description, hero detection).
     *
     * @param int $pageid Page id.
     */
    public static function set_current(int $pageid): void {
        self::$current = self::get_published($pageid);
    }

    /**
     * The page rendered as main content, if any.
     *
     * @return array|null
     */
    public static function get_current(): ?array {
        return self::$current;
    }

    /**
     * Whether the first visible section of the current page is a hero.
     *
     * @return bool
     */
    public static function current_starts_with_hero(): bool {
        if (!self::$current) {
            return false;
        }
        foreach (self::$current['document']['sections'] as $section) {
            if (local\visibility::is_visible($section['visibility'])) {
                return $section['type'] === 'hero';
            }
        }
        return false;
    }

    /**
     * Pages that can be shown in a block.
     *
     * @return array<int, string> id => title
     */
    public static function get_block_pages(): array {
        $out = [];
        foreach (page_manager::get_all() as $page) {
            if (in_array($page->pagetype, ['block', 'landing', 'dashboard', 'category'], true)) {
                $out[$page->id] = format_string($page->title);
            }
        }
        return $out;
    }

    /**
     * News ticker HTML for the current visitor ('' when switched off or empty).
     *
     * @return string
     */
    public static function ticker_html(): string {
        global $OUTPUT;
        $context = engagement\ticker::context();
        return $context ? $OUTPUT->render_from_template('local_lyra/ticker', $context) : '';
    }

    /**
     * Upcoming events as HTML (block_lyra and themes). '' when events are switched off.
     *
     * @param string $scope auto, site, mine or course.
     * @param int $limit Number of events.
     * @param int $courseid Course of the current page.
     * @param string $variant list, cards or compact.
     * @return string
     */
    public static function events_html(string $scope, int $limit, int $courseid, string $variant = 'compact'): string {
        global $OUTPUT;
        if (!engagement\config::enabled('events')) {
            return '';
        }
        if ($scope === 'auto') {
            $scope = $courseid !== (int) SITEID ? 'course' : (isloggedin() && !isguestuser() ? 'mine' : 'site');
        }
        $context = engagement\events::list_context($scope, $scope === 'course' ? $courseid : 0, max(1, min(24, $limit)), $variant);
        return $OUTPUT->render_from_template('local_lyra/events_list', $context);
    }

    /** @var string Meta description of the current non builder Lyra page (catalogue, course page). */
    private static string $metadescription = '';

    /**
     * Set the meta description of the current page (printed by the head hook).
     *
     * @param string $text Plain text.
     */
    public static function set_meta_description(string $text): void {
        self::$metadescription = shorten_text(trim(preg_replace('/\s+/u', ' ', $text)), 160);
    }

    /**
     * Meta description of the current page.
     *
     * @return string
     */
    public static function get_meta_description(): string {
        return self::$metadescription;
    }

    /** @var bool Whether the current page must not be indexed. */
    private static bool $noindex = false;

    /**
     * Mark the current page as not to be indexed by search engines.
     */
    public static function set_noindex(): void {
        self::$noindex = true;
    }

    /**
     * Whether the current page must not be indexed.
     *
     * @return bool
     */
    public static function is_noindex(): bool {
        return self::$noindex;
    }
}
