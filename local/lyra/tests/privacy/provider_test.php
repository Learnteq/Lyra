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

namespace local_lyra\privacy;

use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\writer;
use local_lyra\local\page_manager;

/**
 * Privacy provider tests.
 *
 * @package    local_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(provider::class)]
final class provider_test extends \core_privacy\tests\provider_testcase {
    /**
     * Export and anonymisation of authorship.
     */
    public function test_export_and_delete(): void {
        global $DB;
        $this->resetAfterTest();
        $author = $this->getDataGenerator()->create_user();
        $this->setUser($author);
        $id = page_manager::create((object) ['title' => 'Mine', 'slug' => 'mine']);
        page_manager::publish($id, 'first');
        $context = \context_system::instance();

        $contexts = provider::get_contexts_for_userid($author->id)->get_contextids();
        $this->assertContains((string) $context->id, array_map('strval', $contexts));

        provider::export_user_data(new approved_contextlist($author, 'local_lyra', [$context->id]));
        $data = writer::with_context($context)->get_data([get_string('privacy:path', 'local_lyra')]);
        $this->assertSame('Mine', $data->revisions[0]['page']);

        provider::delete_data_for_user(new approved_contextlist($author, 'local_lyra', [$context->id]));
        $this->assertFalse($DB->record_exists('local_lyra_revision', ['usercreated' => $author->id]));
        $this->assertFalse($DB->record_exists('local_lyra_page', ['usermodified' => $author->id]));
        $this->assertTrue($DB->record_exists('local_lyra_page', ['id' => $id]), 'Content stays, authorship goes');
    }
}
