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

/**
 * Tests for the layout context of Lyra.
 *
 * @package    theme_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(layout_context::class)]
final class layout_context_test extends \advanced_testcase {
    /**
     * Context as drawers.php builds it, with "Home" marked active by core.
     *
     * @return array
     */
    private function context(): array {
        $item = ['key' => 'home', 'text' => 'Home', 'isactive' => true];
        return [
            'primarymoremenu' => [
                'nodearray' => [$item],
                'reactprops' => json_encode(['items' => [['key' => 'home', 'active' => true]]]),
            ],
            'mobileprimarynav' => [$item],
        ];
    }

    /**
     * Only the site home page marks "Home" active: not Lyra's own pages, courses or activities.
     */
    public function test_unmark_home(): void {
        $context = layout_context::unmark_home($this->context(), 'local-lyra-page');
        $this->assertFalse($context['primarymoremenu']['nodearray'][0]['isactive']);
        $this->assertFalse($context['mobileprimarynav'][0]['isactive']);
        $this->assertFalse(json_decode($context['primarymoremenu']['reactprops'], true)['items'][0]['active']);

        $context = layout_context::unmark_home($this->context(), 'course-view-topics');
        $this->assertFalse($context['primarymoremenu']['nodearray'][0]['isactive'], 'Course page');
        $context = layout_context::unmark_home($this->context(), 'mod-forum-view');
        $this->assertFalse($context['mobileprimarynav'][0]['isactive'], 'Activity');

        $context = layout_context::unmark_home($this->context(), 'site-index');
        $this->assertTrue($context['primarymoremenu']['nodearray'][0]['isactive']);
        $this->assertTrue(json_decode($context['primarymoremenu']['reactprops'], true)['items'][0]['active']);

        $this->assertSame([], layout_context::unmark_home([], 'local-lyra-catalogue'), 'Works without navigation');
    }

    /**
     * Builder sections on the front page get a hidden main heading only when they have none.
     */
    public function test_builder_context_heading(): void {
        $this->resetAfterTest();
        $generator = $this->getDataGenerator()->get_plugin_generator('local_lyra');
        $page = new \moodle_page();
        $page->set_pagetype('site-index');
        $page->set_pagelayout('frontpage');
        $this->assertNull(layout_context::builder_context($page), 'No front page configured');

        foreach (['<h2>Welcome</h2>' => true, '<h1 class="x">Welcome</h1>' => false] as $content => $needsheading) {
            $lyrapage = $generator->create_page([
                'title' => 'Home', 'slug' => 'home' . (int) $needsheading, 'pagetype' => 'frontpage', 'published' => 1,
                'sections' => json_encode([['type' => 'richtext', 'settings' => ['content' => $content]]]),
            ]);
            set_config('frontpageid', $lyrapage->id, 'local_lyra');
            \local_lyra\api::reset_frontpage_cache();
            $context = layout_context::builder_context($page);
            $this->assertStringContainsString('Welcome', $context['html']);
            $this->assertSame($needsheading, $context['needsheading'], $content);
            $this->assertSame(format_string(get_site()->fullname), $context['heading']);
        }

        $page = new \moodle_page();
        $page->set_pagetype('course-view-topics');
        $page->set_pagelayout('course');
        $this->assertNull(layout_context::builder_context($page), 'Only on the front page');
    }
}
