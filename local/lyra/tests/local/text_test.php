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
 * Tests for the plain text helpers.
 *
 * @package    local_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(text::class)]
final class text_test extends \basic_testcase {
    /**
     * Lists become a dotted line, no Markdown bullets, entities decoded, length limited.
     */
    public function test_excerpt(): void {
        $html = '<p>Plan your first team ritual.</p><ul><li>Watch the video</li><li>Try the checklist</li></ul>'
            . '<p>Q&amp;A<br>on Friday</p>';
        $this->assertSame(
            'Plan your first team ritual. Watch the video · Try the checklist · Q&A on Friday',
            text::excerpt($html, 500)
        );
        $this->assertStringNotContainsString('*', text::excerpt($html, 500));
        $this->assertSame('One · Two', text::excerpt('<ul><li>One</li><li>Two</li></ul>', 500), 'No trailing dot');
        $this->assertLessThanOrEqual(23, \core_text::strlen(text::excerpt(str_repeat('word ', 50), 20)));
    }
}
