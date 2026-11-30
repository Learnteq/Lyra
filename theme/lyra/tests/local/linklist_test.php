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

namespace theme_lyra\local;

/**
 * Tests for the link list parser.
 *
 * @package    theme_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(linklist::class)]
final class linklist_test extends \advanced_testcase {
    /**
     * Groups, headings and invalid links.
     */
    public function test_parse_groups(): void {
        $this->resetAfterTest();
        $raw = "// comment\n# Learn\nAll courses|/course/index.php\nBroken|javascript:alert(1)\n\n"
            . "# Help\nFAQ|https://example.org/faq"
            . "\nMail|mailto:hello@example.org\n# Third\n# Fourth\n# Fifth";
        $groups = linklist::parse_groups($raw, \context_system::instance(), 4);
        $this->assertCount(4, $groups);
        $this->assertSame('Learn', $groups[0]['heading']);
        $this->assertCount(1, $groups[0]['links'], 'javascript: URLs are dropped');
        $this->assertStringEndsWith('/course/index.php', $groups[0]['links'][0]['url']);
        $this->assertFalse($groups[0]['links'][0]['external']);
        $this->assertTrue($groups[1]['links'][0]['external']);
        $this->assertSame('mailto:hello@example.org', $groups[1]['links'][1]['url']);
        $this->assertFalse($groups[2]['haslinks']);
    }

    /**
     * Social links accept only known networks.
     */
    public function test_parse_social(): void {
        $this->resetAfterTest();
        $social = linklist::parse_social("linkedin|https://www.linkedin.com/company/x\nmyspace|https://myspace.com\n"
            . "email|hello@example.org\nyoutube|not a url");
        $this->assertCount(2, $social);
        $this->assertSame('social/linkedin', $social[0]['icon']);
        // Brand icons are inline SVG without the licence comment; email uses the icon font.
        $this->assertStringStartsWith('<svg class="icon lyra-social__svg" aria-hidden="true"', $social[0]['svg']);
        $this->assertStringNotContainsString('<!--', $social[0]['svg']);
        $this->assertNull($social[1]['svg']);
        $this->assertSame('mailto:hello@example.org', $social[1]['url']);
    }

    /**
     * Flat links require a URL.
     */
    public function test_parse_links(): void {
        $this->resetAfterTest();
        $links = linklist::parse_links("Imprint|https://example.org/imprint\nNo url\n# heading", \context_system::instance());
        $this->assertCount(1, $links);
        $this->assertSame('Imprint', $links[0]['text']);
    }
}
