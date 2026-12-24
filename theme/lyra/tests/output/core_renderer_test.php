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
 * Tests for the Lyra renderer additions.
 *
 * @package    theme_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(core_renderer::class)]
final class core_renderer_test extends \advanced_testcase {
    /**
     * Get a Lyra renderer for a page.
     *
     * @param string $layout Page layout.
     * @return core_renderer
     */
    private function renderer(string $layout = 'standard'): core_renderer {
        global $PAGE;
        $PAGE = new \moodle_page();
        $PAGE->set_context(\context_system::instance());
        $PAGE->set_url('/');
        $PAGE->set_pagelayout($layout);
        $PAGE->force_theme('lyra');
        return $PAGE->get_renderer('core', null, RENDERER_TARGET_GENERAL);
    }

    /**
     * Mega menu columns are built from the custom menu syntax.
     */
    public function test_megamenu(): void {
        $this->resetAfterTest();
        set_config('megamenu', "Programmes\n-Degrees\n--Bachelor|/course/index.php\n--Master|/course/index.php\n"
            . "-Help|/help.php\nContact|/contact.php", 'theme_lyra');
        $items = $this->renderer()->lyra_megamenu();
        $this->assertCount(2, $items);
        $this->assertTrue($items[0]['haspanel']);
        $this->assertCount(2, $items[0]['columns']);
        $this->assertSame('', $items[0]['columns'][0]['heading'], 'Loose links come first');
        $this->assertSame('Degrees', $items[0]['columns'][1]['heading']);
        $this->assertCount(2, $items[0]['columns'][1]['links']);
        $this->assertFalse($items[1]['haspanel']);
    }

    /**
     * The footer can be switched off and defaults its copyright line.
     */
    public function test_footer_context(): void {
        $this->resetAfterTest();
        set_config('footerlayout', 'none', 'theme_lyra');
        $this->assertNull($this->renderer()->lyra_footer_context());

        set_config('footerlayout', 'columns', 'theme_lyra');
        set_config('footercopyright', '', 'theme_lyra');
        $context = $this->renderer()->lyra_footer_context();
        $this->assertStringContainsString(date('Y'), $context['copyright']);
        $this->assertFalse($context['compact']);

        $this->assertNull($this->renderer('embedded')->lyra_footer_context());
    }

    /**
     * The SCORM start page gets the content width of the course page; the player and the reports keep full width.
     */
    public function test_scorm_view_has_limited_width(): void {
        global $PAGE;
        $this->resetAfterTest();
        $renderer = $this->renderer('incourse');
        $PAGE->set_pagetype('mod-scorm-view');
        $this->assertStringContainsString('limitedwidth', $renderer->body_attributes());
        // The layout asks for the attributes while the header is printed; the page's own list of body classes is
        // closed then, so it must not be touched.
        $this->assertStringNotContainsString('limitedwidth', $PAGE->bodyclasses);
        $this->assertSame(1, substr_count($renderer->body_attributes(), 'limitedwidth'), 'The class is added once');

        foreach (['mod-scorm-player', 'mod-scorm-report'] as $pagetype) {
            $renderer = $this->renderer('incourse');
            $PAGE->set_pagetype($pagetype);
            $this->assertStringNotContainsString('limitedwidth', $renderer->body_attributes(), $pagetype);
        }
    }

    /**
     * Focus mode is only offered on course pages for logged in users.
     */
    public function test_focus_mode_available(): void {
        global $PAGE;
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $this->setUser($this->getDataGenerator()->create_user());
        $PAGE = new \moodle_page();
        $PAGE->set_course($course);
        $PAGE->set_pagelayout('course');
        $this->assertTrue(core_renderer::focus_mode_available($PAGE));
        set_config('focusmode', 0, 'theme_lyra');
        $this->assertFalse(core_renderer::focus_mode_available($PAGE));
        set_config('focusmode', 1, 'theme_lyra');
        $PAGE = new \moodle_page();
        $PAGE->set_context(\context_system::instance());
        $PAGE->set_pagelayout('standard');
        $this->assertFalse(core_renderer::focus_mode_available($PAGE));
    }
}
