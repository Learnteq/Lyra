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
 * Tests for page storage, revisions, publishing and import/export.
 *
 * @package    local_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(page_manager::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(presets::class)]
final class page_manager_test extends \advanced_testcase {
    /**
     * Simple document with one rich text section.
     *
     * @param string $text Text.
     * @return array
     */
    private function doc(string $text): array {
        return ['sections' => [['uid' => 's-test1', 'type' => 'richtext', 'settings' => ['content' => "<p>{$text}</p>"]]]];
    }

    /**
     * Draft, publish, archive, rollback.
     */
    public function test_lifecycle(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $id = page_manager::create((object) ['title' => 'Über uns', 'slug' => 'Über Uns!', 'document' => $this->doc('v1')]);
        $page = page_manager::get($id);
        $this->assertSame('ber-uns', $page->slug);
        $this->assertNull(\local_lyra\api::get_published($id));

        $rev1 = page_manager::publish($id);
        $published = \local_lyra\api::get_published($id)['document']['sections'][0]['settings']['content'];
        $this->assertStringContainsString('v1', $published);

        page_manager::save_draft($id, $this->doc('v2'));
        $this->assertStringContainsString(
            'v1',
            \local_lyra\api::get_published($id)['document']['sections'][0]['settings']['content'],
            'Drafts never change the published page'
        );
        $rev2 = page_manager::publish($id);
        $this->assertNotSame($rev1, $rev2);
        $this->assertSame('archived', $DB->get_field('local_lyra_revision', 'status', ['id' => $rev1]));
        $this->assertSame(1, $DB->count_records('local_lyra_revision', ['pageid' => $id, 'status' => 'published']));

        page_manager::rollback($rev1);
        $this->assertStringContainsString('v1', page_manager::get_draft($id)->document);
        $published = \local_lyra\api::get_published($id)['document']['sections'][0]['settings']['content'];
        $this->assertStringContainsString('v2', $published);
    }

    /**
     * Slugs are unique; duplicate, export, import and delete.
     */
    public function test_duplicate_export_import_delete(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $id = page_manager::create((object) ['title' => 'Home', 'slug' => 'home', 'document' => $this->doc('x')]);
        $this->assertFalse(page_manager::slug_available('home'));
        try {
            page_manager::create((object) ['title' => 'Home 2', 'slug' => 'home']);
            $this->fail('Duplicate slug accepted');
        } catch (\moodle_exception $e) {
            $this->assertSame('slugtaken', $e->errorcode);
        }
        $copy = page_manager::duplicate($id, 'home-copy', 'Copy');
        $this->assertStringContainsString('x', page_manager::get_draft($copy)->document);

        $json = page_manager::export($id);
        $imported = page_manager::import($json);
        $this->assertSame('home-2', page_manager::get($imported)->slug);

        set_config('frontpageid', $id, 'local_lyra');
        page_manager::delete($id);
        $this->assertFalse(page_manager::get($id, IGNORE_MISSING));
        $this->assertSame('0', get_config('local_lyra', 'frontpageid'));

        $this->expectException(\moodle_exception::class);
        page_manager::import('{"not": "lyra"}');
    }

    /**
     * Bundled presets import cleanly (no dropped sections).
     */
    public function test_presets(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $all = presets::get_all();
        $this->assertNotEmpty($all);
        foreach ($all as $name => $preset) {
            $dropped = [];
            document::normalise($preset['document'], $dropped);
            $this->assertSame([], $dropped, $name);
            $id = presets::create_page($name);
            $this->assertNotEmpty(page_manager::get($id));
        }
    }
}
