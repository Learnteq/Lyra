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

namespace block_lyra;

/**
 * Tests for block_lyra.
 *
 * @package    block_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\block_lyra::class)]
final class block_test extends \advanced_testcase {
    /**
     * The block renders the published page selected in its configuration.
     */
    public function test_renders_page(): void {
        global $CFG;
        require_once($CFG->dirroot . '/blocks/moodleblock.class.php');
        require_once($CFG->dirroot . '/blocks/lyra/block_lyra.php');
        $this->resetAfterTest();
        $this->setAdminUser();
        $id = \local_lyra\local\page_manager::create((object) ['title' => 'Box', 'slug' => 'box', 'pagetype' => 'block',
            'document' => ['sections' => [['type' => 'cta', 'settings' => ['heading' => 'Hello block']]]]]);
        \local_lyra\local\page_manager::publish($id);
        $this->assertArrayHasKey($id, \local_lyra\api::get_block_pages());

        $page = new \moodle_page();
        $page->set_url('/my/');
        $page->set_context(\context_system::instance());
        $instance = $this->getDataGenerator()->create_block('lyra', ['parentcontextid' => \context_system::instance()->id,
            'configdata' => base64_encode(serialize((object) ['title' => '', 'pageid' => $id]))]);
        $block = block_instance('lyra', $instance, $page);
        $this->assertStringContainsString('Hello block', $block->get_content()->text);
        $this->assertTrue($block->hide_header());
    }
}
