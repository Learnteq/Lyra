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

namespace local_lyra\output;

use local_lyra\local\page_manager;
use local_lyra\local\registry;
use local_lyra\local\render_context;

/**
 * Tests for section rendering and caching.
 *
 * @package    local_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(renderer::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_lyra\api::class)]
final class renderer_test extends \advanced_testcase {
    /**
     * Renderer instance.
     *
     * @return renderer
     */
    private function renderer(): renderer {
        global $PAGE;
        $PAGE->set_url('/');
        return $PAGE->get_renderer('local_lyra');
    }

    /**
     * Every built in section renders with default settings and every variant.
     */
    public function test_all_sections_render(): void {
        $this->resetAfterTest();
        $this->getDataGenerator()->create_course(['fullname' => 'Visible course']);
        foreach (registry::get_types() as $type => $class) {
            foreach ($class::get_variants() as $variant) {
                $doc = \local_lyra\local\document::normalise(['sections' => [[
                    'type' => $type, 'variant' => $variant,
                    'settings' => ['heading' => 'Heading ' . $type, 'items' => [['title' => 'T', 'question' => 'Q?',
                        'label' => 'L', 'value' => '1']]],
                ]]]);
                $html = $this->renderer()->render_document($doc, new render_context(\context_system::instance()), true);
                $this->assertStringContainsString('data-lyra-type="' . $type . '"', $html, "$type/$variant");
                $this->assertStringContainsString('lyra-variant--' . $variant, $html);
            }
        }
    }

    /**
     * The first heading becomes the h1; hidden sections are skipped except in preview.
     */
    public function test_headings_and_visibility(): void {
        $this->resetAfterTest();
        $doc = \local_lyra\local\document::normalise(['sections' => [
            ['type' => 'hero', 'settings' => ['heading' => 'Welcome']],
            ['type' => 'cta', 'settings' => ['heading' => 'Members only'], 'visibility' => ['audience' => 'loggedin']],
            ['type' => 'richtext', 'settings' => ['heading' => 'More']],
        ]]);
        $this->setUser(0);
        $html = $this->renderer()->render_document($doc, new render_context(\context_system::instance()), true);
        $this->assertMatchesRegularExpression('/<h1[^>]*>Welcome<\/h1>/', $html);
        $this->assertMatchesRegularExpression('/<h2[^>]*>More<\/h2>/', $html);
        $this->assertStringNotContainsString('Members only', $html);
        $this->assertStringContainsString('data-lyra-hero="1"', $html);
        $previewcontext = new render_context(\context_system::instance(), 0, '', false, true);
        $preview = $this->renderer()->render_document($doc, $previewcontext, true);
        $this->assertStringContainsString('Members only', $preview);
    }

    /**
     * Rich text is cleaned; course grids respect course visibility; output is cached per revision.
     */
    public function test_security_visibility_cache(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $gen = $this->getDataGenerator();
        $gen->create_course(['fullname' => 'Open course']);
        $gen->create_course(['fullname' => 'Secret course', 'visible' => 0]);
        $id = page_manager::create((object) ['title' => 'P', 'slug' => 'p', 'document' => ['sections' => [
            ['type' => 'richtext', 'settings' => ['content' => '<p>Hi<script>alert(1)</script></p>']],
            ['type' => 'coursegrid', 'settings' => ['source' => 'alphabetical']],
        ]]]);
        page_manager::publish($id);

        $this->setUser($gen->create_user());
        $html = \local_lyra\api::render_page($id);
        $this->assertStringNotContainsString('<script>alert', $html);
        $this->assertStringContainsString('Open course', $html);
        $this->assertStringNotContainsString('Secret course', $html, 'Hidden courses stay hidden');

        // Cached: changing the data source without an event keeps the cached output.
        global $DB;
        $DB->set_field('course', 'fullname', 'Renamed silently', ['fullname' => 'Open course']);
        $this->assertStringContainsString('Open course', \local_lyra\api::render_page($id));
        // Course events purge the cache.
        \local_lyra\observer::purge_sections(\core\event\course_updated::create([
            'objectid' => $DB->get_field('course', 'id', ['fullname' => 'Renamed silently']),
            'context' => \context_system::instance(),
        ]));
        $this->assertStringContainsString('Renamed silently', \local_lyra\api::render_page($id));

        // Pages that require login render nothing for visitors.
        $this->setAdminUser();
        page_manager::update($id, (object) ['requirelogin' => 1]);
        $this->setUser(0);
        $this->assertSame('', \local_lyra\api::render_page($id));
    }

    /**
     * Interactive sections get their JavaScript also when the HTML comes from the cache.
     */
    public function test_cached_sections_keep_their_javascript(): void {
        global $PAGE;
        $this->resetAfterTest();
        $this->setAdminUser();
        $id = page_manager::create((object) ['title' => 'P', 'slug' => 'p', 'document' => ['sections' => [
            ['type' => 'tabs', 'settings' => ['items' => [['title' => 'A', 'content' => '<p>a</p>'],
                ['title' => 'B', 'content' => '<p>b</p>']]]],
            ['type' => 'countdown', 'settings' => ['target' => time() + DAYSECS]],
        ]]]);
        page_manager::publish($id);

        // First render fills the section cache.
        \local_lyra\api::render_page($id);
        // Second render on a fresh page comes from the cache and must still require the modules.
        $PAGE = new \moodle_page();
        $PAGE->set_url('/');
        $PAGE->set_context(\context_system::instance());
        $html = \local_lyra\api::render_page($id);
        $this->assertStringContainsString('data-region="lyra-tabs"', $html);
        $code = $PAGE->requires->get_end_code();
        $this->assertStringContainsString('local_lyra/tabs', $code);
        $this->assertStringContainsString('local_lyra/countdown', $code);
    }
}
