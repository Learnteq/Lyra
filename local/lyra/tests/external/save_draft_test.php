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

namespace local_lyra\external;

use core_external\external_api;

/**
 * Tests for the editor web services.
 *
 * @package    local_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(save_draft::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(upload_media::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(list_media::class)]
final class save_draft_test extends \core_external\tests\externallib_testcase {
    /**
     * Save, publish and permission checks.
     */
    public function test_save_and_publish(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $id = \local_lyra\local\page_manager::create((object) ['title' => 'WS', 'slug' => 'ws', 'pagetype' => 'landing']);
        $document = json_encode(['sections' => [['type' => 'cta', 'settings' => ['heading' => 'Saved']], ['type' => 'nope']]]);
        $result = external_api::clean_returnvalue(save_draft::execute_returns(), save_draft::execute($id, $document, false));
        $this->assertTrue($result['saved']);
        $this->assertSame(['nope'], $result['dropped']);
        $this->assertSame(0, $result['revisionid']);
        $this->assertCount(1, json_decode($result['document'], true)['sections']);
        $result = external_api::clean_returnvalue(save_draft::execute_returns(), save_draft::execute($id, $document, true));
        $this->assertGreaterThan(0, $result['revisionid']);
        $this->assertNotNull(\local_lyra\api::get_published($id));

        $this->setUser($this->getDataGenerator()->create_user());
        $this->expectException(\required_capability_exception::class);
        save_draft::execute($id, $document, false);
    }

    /**
     * Upload and list media.
     */
    public function test_media_services(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $png = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';
        $uploaded = external_api::clean_returnvalue(upload_media::execute_returns(), upload_media::execute('a.png', $png));
        $listed = external_api::clean_returnvalue(list_media::execute_returns(), list_media::execute());
        $this->assertSame($uploaded['url'], $listed[0]['url']);
    }
}
