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

use stdClass;

/**
 * Storage of builder pages and their revisions.
 *
 * Every page has at most one draft and one published revision; older published
 * revisions are kept as "archived" for rollback. A revision stores the whole
 * page document, so publishing, rollback, duplication and export are simple copies.
 *
 * @package    local_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class page_manager {
    /** @var string[] Page types. */
    public const PAGETYPES = ['landing', 'frontpage', 'block', 'dashboard', 'login', 'category'];

    /** @var string Draft revision status. */
    public const DRAFT = 'draft';

    /** @var string Published revision status. */
    public const PUBLISHED = 'published';

    /** @var string Archived revision status. */
    public const ARCHIVED = 'archived';

    /** @var int How many archived revisions are kept per page. */
    public const KEEPARCHIVED = 30;

    /**
     * Normalise and validate a slug.
     *
     * @param string $slug Raw slug.
     * @return string Clean slug (lower case letters, digits, hyphens).
     */
    public static function clean_slug(string $slug): string {
        $slug = \core_text::strtolower(trim($slug));
        $slug = preg_replace('/[^a-z0-9]+/', '-', $slug);
        return trim(substr($slug, 0, 100), '-');
    }

    /**
     * Whether a slug is free.
     *
     * @param string $slug Slug.
     * @param int $exceptid Page to ignore.
     * @return bool
     */
    public static function slug_available(string $slug, int $exceptid = 0): bool {
        global $DB;
        return $slug !== '' && !$DB->record_exists_select('local_lyra_page', 'slug = ? AND id <> ?', [$slug, $exceptid]);
    }

    /**
     * Create a page with an empty draft.
     *
     * @param stdClass $data title, slug, pagetype, requirelogin (optional), document (optional).
     * @return int Page id.
     */
    public static function create(stdClass $data): int {
        global $DB, $USER;
        $slug = self::clean_slug($data->slug ?? $data->title);
        if (!self::slug_available($slug)) {
            throw new \moodle_exception('slugtaken', 'local_lyra', '', $slug);
        }
        $now = time();
        $page = (object) [
            'slug' => $slug,
            'title' => clean_param($data->title, PARAM_TEXT),
            'pagetype' => in_array($data->pagetype ?? '', self::PAGETYPES, true) ? $data->pagetype : 'landing',
            'contextid' => \context_system::instance()->id,
            'publishedrevid' => null,
            'seo' => json_encode(self::clean_seo($data->seo ?? [])),
            'visible' => 1,
            'requirelogin' => empty($data->requirelogin) ? 0 : 1,
            'timecreated' => $now,
            'timemodified' => $now,
            'usermodified' => $USER->id,
        ];
        $transaction = $DB->start_delegated_transaction();
        $page->id = $DB->insert_record('local_lyra_page', $page);
        self::save_draft($page->id, $data->document ?? document::empty(), get_string('revision_created', 'local_lyra'));
        $transaction->allow_commit();
        return $page->id;
    }

    /**
     * Update page meta data.
     *
     * @param int $pageid Page id.
     * @param stdClass $data title, slug, pagetype, requirelogin, visible, seo.
     */
    public static function update(int $pageid, stdClass $data): void {
        global $DB, $USER;
        $page = self::get($pageid);
        // The settings of a published page take effect at once, so they need the right to publish.
        if ($page->publishedrevid) {
            require_capability('local/lyra:publish', \context_system::instance());
        }
        if (isset($data->slug)) {
            $slug = self::clean_slug($data->slug);
            if (!self::slug_available($slug, $pageid)) {
                throw new \moodle_exception('slugtaken', 'local_lyra', '', $slug);
            }
            $page->slug = $slug;
        }
        foreach (['title' => PARAM_TEXT] as $field => $type) {
            if (isset($data->$field)) {
                $page->$field = clean_param($data->$field, $type);
            }
        }
        if (isset($data->pagetype) && in_array($data->pagetype, self::PAGETYPES, true)) {
            $page->pagetype = $data->pagetype;
        }
        foreach (['requirelogin', 'visible'] as $flag) {
            if (isset($data->$flag)) {
                $page->$flag = empty($data->$flag) ? 0 : 1;
            }
        }
        if (isset($data->seo)) {
            $page->seo = json_encode(self::clean_seo($data->seo));
        }
        $page->timemodified = time();
        $page->usermodified = $USER->id;
        $DB->update_record('local_lyra_page', $page);
        self::purge($pageid);
    }

    /**
     * Clean SEO data.
     *
     * @param mixed $seo Raw data.
     * @return array
     */
    public static function clean_seo($seo): array {
        $seo = is_array($seo) ? $seo : (array) $seo;
        return [
            'description' => \core_text::substr(clean_param($seo['description'] ?? '', PARAM_TEXT), 0, 300),
            'noindex' => !empty($seo['noindex']),
        ];
    }

    /**
     * Get a page.
     *
     * @param int $pageid Page id.
     * @param int $strictness MUST_EXIST or IGNORE_MISSING.
     * @return stdClass|false
     */
    public static function get(int $pageid, int $strictness = MUST_EXIST) {
        global $DB;
        return $DB->get_record('local_lyra_page', ['id' => $pageid], '*', $strictness);
    }

    /**
     * Get a page by slug.
     *
     * @param string $slug Slug.
     * @return stdClass|false
     */
    public static function get_by_slug(string $slug) {
        global $DB;
        return $DB->get_record('local_lyra_page', ['slug' => self::clean_slug($slug)]);
    }

    /**
     * All pages, optionally of one type.
     *
     * @param string|null $pagetype Page type.
     * @return stdClass[]
     */
    public static function get_all(?string $pagetype = null): array {
        global $DB;
        return $DB->get_records('local_lyra_page', $pagetype ? ['pagetype' => $pagetype] : [], 'title ASC');
    }

    /**
     * The draft revision of a page, created from the published one if necessary.
     *
     * @param int $pageid Page id.
     * @return stdClass Revision record.
     */
    public static function get_draft(int $pageid): stdClass {
        global $DB;
        $draft = $DB->get_record('local_lyra_revision', ['pageid' => $pageid, 'status' => self::DRAFT]);
        if (!$draft) {
            $published = self::get_published_revision($pageid);
            self::save_draft($pageid, $published ? $published->document : document::empty());
            $draft = $DB->get_record('local_lyra_revision', ['pageid' => $pageid, 'status' => self::DRAFT], '*', MUST_EXIST);
        }
        return $draft;
    }

    /**
     * Version of the draft, to notice that somebody else saved in between.
     *
     * @param int $pageid Page id.
     * @return string
     */
    public static function draft_version(int $pageid): string {
        return sha1(self::get_draft($pageid)->document);
    }

    /**
     * Save the draft document.
     *
     * @param int $pageid Page id.
     * @param array|string $document Document (normalised before saving).
     * @param string $note Optional note.
     * @return array Dropped section types (unknown types).
     */
    public static function save_draft(int $pageid, $document, string $note = ''): array {
        global $DB, $USER;
        $dropped = [];
        $document = document::normalise($document, $dropped);
        $now = time();
        $draft = $DB->get_record('local_lyra_revision', ['pageid' => $pageid, 'status' => self::DRAFT]);
        // Without a draft the published page is what restricted sections are compared with: they stay.
        $previous = $draft ?: self::get_published_revision($pageid);
        $document = self::enforce_capabilities($pageid, $document, $previous ? $previous->document : null, $dropped);
        if ($draft) {
            $draft->document = document::encode($document);
            $draft->note = \core_text::substr($note, 0, 255) ?: $draft->note;
            $draft->usercreated = $USER->id;
            $draft->timemodified = $now;
            $DB->update_record('local_lyra_revision', $draft);
        } else {
            $DB->insert_record('local_lyra_revision', (object) [
                'pageid' => $pageid,
                'status' => self::DRAFT,
                'document' => document::encode($document),
                'schemaversion' => document::SCHEMAVERSION,
                'note' => \core_text::substr($note, 0, 255),
                'usercreated' => $USER->id,
                'timecreated' => $now,
                'timemodified' => $now,
            ]);
        }
        $DB->set_field('local_lyra_page', 'timemodified', $now, ['id' => $pageid]);
        return $dropped;
    }

    /**
     * Sections that need a capability (for example custom HTML) can only be added or changed by
     * people who have it. Others keep the stored version of such a section unchanged.
     *
     * @param int $pageid Page.
     * @param array $document Normalised new document.
     * @param string|null $previous Previous draft or published document (JSON).
     * @param array $dropped Receives dropped types.
     * @return array Document.
     */
    private static function enforce_capabilities(int $pageid, array $document, ?string $previous, array &$dropped): array {
        global $DB;
        $contextid = (int) $DB->get_field('local_lyra_page', 'contextid', ['id' => $pageid]);
        $context = $contextid ? \context::instance_by_id($contextid, IGNORE_MISSING) : null;
        $context = $context ?: \context_system::instance();
        $old = [];
        foreach ((document::normalise($previous ?? '[]'))['sections'] as $section) {
            $old[$section['uid']] = $section;
        }
        $sections = [];
        foreach ($document['sections'] as $section) {
            $capability = registry::get_class($section['type'])::get_required_capability();
            if ($capability === null || has_capability($capability, $context)) {
                $sections[] = $section;
            } else if (isset($old[$section['uid']]) && $old[$section['uid']]['type'] === $section['type']) {
                $sections[] = $old[$section['uid']];
            } else {
                $dropped[] = $section['type'];
            }
        }
        $document['sections'] = $sections;
        return $document;
    }

    /**
     * Publish the draft: it becomes the published revision, the previous one is archived.
     *
     * @param int $pageid Page id.
     * @param string $note Optional note.
     * @return int Published revision id.
     */
    public static function publish(int $pageid, string $note = ''): int {
        global $DB, $USER;
        $transaction = $DB->start_delegated_transaction();
        $draft = self::get_draft($pageid);
        $DB->set_field('local_lyra_revision', 'status', self::ARCHIVED, ['pageid' => $pageid, 'status' => self::PUBLISHED]);
        $draft->status = self::PUBLISHED;
        $draft->note = \core_text::substr($note, 0, 255) ?: $draft->note;
        $draft->usercreated = $USER->id;
        $draft->timemodified = time();
        $DB->update_record('local_lyra_revision', $draft);
        $DB->update_record('local_lyra_page', (object) [
            'id' => $pageid, 'publishedrevid' => $draft->id, 'timemodified' => time(), 'usermodified' => $USER->id,
        ]);
        self::prune_archive($pageid);
        $transaction->allow_commit();
        self::purge($pageid);
        return (int) $draft->id;
    }

    /**
     * Delete old archived revisions beyond the retention count.
     *
     * @param int $pageid Page id.
     */
    private static function prune_archive(int $pageid): void {
        global $DB;
        $ids = $DB->get_fieldset_select(
            'local_lyra_revision',
            'id',
            'pageid = ? AND status = ? ORDER BY timemodified DESC, id DESC',
            [$pageid, self::ARCHIVED]
        );
        $old = array_slice($ids, self::KEEPARCHIVED);
        if ($old) {
            $DB->delete_records_list('local_lyra_revision', 'id', $old);
        }
    }

    /**
     * Published revision of a page.
     *
     * @param int $pageid Page id.
     * @return stdClass|false
     */
    public static function get_published_revision(int $pageid) {
        global $DB;
        return $DB->get_record('local_lyra_revision', ['pageid' => $pageid, 'status' => self::PUBLISHED]);
    }

    /**
     * Revisions of a page, newest first.
     *
     * @param int $pageid Page id.
     * @return stdClass[]
     */
    public static function get_revisions(int $pageid): array {
        global $DB;
        return $DB->get_records(
            'local_lyra_revision',
            ['pageid' => $pageid],
            'timemodified DESC, id DESC',
            'id, pageid, status, note, usercreated, timecreated, timemodified'
        );
    }

    /**
     * Roll back: copy a revision into the draft.
     *
     * @param int $revisionid Revision id.
     * @return int Page id.
     */
    public static function rollback(int $revisionid): int {
        global $DB;
        $revision = $DB->get_record('local_lyra_revision', ['id' => $revisionid], '*', MUST_EXIST);
        self::save_draft(
            $revision->pageid,
            $revision->document,
            get_string('revision_restored', 'local_lyra', userdate($revision->timemodified))
        );
        return (int) $revision->pageid;
    }

    /**
     * Duplicate a page (its draft becomes the new page's draft).
     *
     * @param int $pageid Page id.
     * @param string $slug New slug.
     * @param string $title New title.
     * @return int New page id.
     */
    public static function duplicate(int $pageid, string $slug, string $title): int {
        $page = self::get($pageid);
        return self::create((object) [
            'title' => $title,
            'slug' => $slug,
            'pagetype' => $page->pagetype,
            'requirelogin' => $page->requirelogin,
            'seo' => json_decode((string) $page->seo, true) ?: [],
            'document' => self::get_draft($pageid)->document,
        ]);
    }

    /**
     * Delete a page with all revisions.
     *
     * @param int $pageid Page id.
     */
    public static function delete(int $pageid): void {
        global $DB;
        $DB->delete_records('local_lyra_revision', ['pageid' => $pageid]);
        $DB->delete_records('local_lyra_formsub', ['pageid' => $pageid]);
        $DB->delete_records('local_lyra_page', ['id' => $pageid]);
        if ((int) get_config('local_lyra', 'frontpageid') === $pageid) {
            set_config('frontpageid', 0, 'local_lyra');
        }
        for ($i = 1; $i <= \local_lyra\api::FRONTPAGE_RULES; $i++) {
            if ((int) get_config('local_lyra', 'frontrule' . $i . 'page') === $pageid) {
                set_config('frontrule' . $i . 'page', 0, 'local_lyra');
            }
        }
        self::purge($pageid);
    }

    /**
     * Export a page (meta data and draft document) as JSON.
     *
     * @param int $pageid Page id.
     * @return string JSON.
     */
    public static function export(int $pageid): string {
        $page = self::get($pageid);
        return json_encode([
            'lyra' => 1,
            'title' => $page->title,
            'slug' => $page->slug,
            'pagetype' => $page->pagetype,
            'requirelogin' => (bool) $page->requirelogin,
            'seo' => json_decode((string) $page->seo, true) ?: [],
            'document' => document::normalise(self::get_draft($pageid)->document),
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /**
     * Import a page from JSON (as produced by export() or a preset file).
     *
     * @param string $json JSON.
     * @param string|null $slug Slug override.
     * @param string|null $title Title override.
     * @return int New page id.
     */
    public static function import(string $json, ?string $slug = null, ?string $title = null): int {
        $data = json_decode($json, true);
        if (!is_array($data) || empty($data['lyra']) || !isset($data['document'])) {
            throw new \moodle_exception('invalidimport', 'local_lyra');
        }
        $slug = self::clean_slug($slug ?: ($data['slug'] ?? 'imported'));
        $base = $slug;
        $i = 2;
        while (!self::slug_available($slug)) {
            $slug = $base . '-' . $i++;
        }
        return self::create((object) [
            'title' => $title ?: ($data['title'] ?? $slug),
            'slug' => $slug,
            'pagetype' => $data['pagetype'] ?? 'landing',
            'requirelogin' => !empty($data['requirelogin']),
            'seo' => $data['seo'] ?? [],
            'document' => $data['document'],
        ]);
    }

    /**
     * Purge caches for a page.
     *
     * @param int $pageid Page id.
     */
    public static function purge(int $pageid): void {
        \cache::make('local_lyra', 'pages')->purge();
        \cache::make('local_lyra', 'sections')->purge();
    }
}
