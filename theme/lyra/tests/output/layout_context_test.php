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
}
