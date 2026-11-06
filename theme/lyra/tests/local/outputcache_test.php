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
 * Tests for the output cache.
 *
 * @package    theme_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(outputcache::class)]
final class outputcache_test extends \advanced_testcase {
    /**
     * Formatted texts are cleaned, cached, and a changed text is formatted again.
     */
    public function test_format_text(): void {
        $this->resetAfterTest();
        $first = outputcache::format_text('<p>Hello<script>alert(1)</script></p>');
        $this->assertStringContainsString('Hello', $first);
        $this->assertStringNotContainsString('<script>', $first);
        $this->assertSame($first, outputcache::format_text('<p>Hello<script>alert(1)</script></p>'));
        $this->assertStringContainsString('Changed', outputcache::format_text('<p>Changed</p>'));
        $this->assertStringNotContainsString('<p>', outputcache::format_text('Plain', ['para' => false]));
    }

    /**
     * Footer logos are cached until the setting callback resets them.
     */
    public function test_footer_logos(): void {
        $this->resetAfterTest();
        $this->assertSame([], outputcache::footer_logos());
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==');
        get_file_storage()->create_file_from_string(['contextid' => \context_system::instance()->id, 'component' => 'theme_lyra',
            'filearea' => 'footerlogos', 'itemid' => 0, 'filepath' => '/', 'filename' => 'partner-school.png'], $png);
        // Cached: a new file shows up only after the setting callback ran.
        $this->assertSame([], outputcache::footer_logos());
        theme_lyra_footerlogos_updated();
        $logos = outputcache::footer_logos();
        $this->assertCount(1, $logos);
        $this->assertSame('partner school', $logos[0]['alt']);
        $this->assertStringContainsString('/theme_lyra/footerlogos/0/partner-school.png', $logos[0]['url']);
    }
}
