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

use local_lyra\local\document;
use local_lyra\local\render_context;

/**
 * Security tests for builder documents: hostile values are dropped or escaped.
 *
 * @package    local_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(renderer::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_lyra\local\document::class)]
final class security_test extends \advanced_testcase {
    /** @var string Markup that must never reach the page unescaped. */
    private const XSS = '"><script>alert(1)</script><img src=x onerror=alert(2)>';

    /**
     * Render a document as a site administrator in preview mode.
     *
     * @param array $sections Raw sections.
     * @return array [normalised document, html]
     */
    private function render(array $sections): array {
        global $PAGE;
        $this->setAdminUser();
        $PAGE->set_url('/');
        $doc = document::normalise(['sections' => $sections]);
        $html = $PAGE->get_renderer('local_lyra')->render_document($doc, new render_context(\context_system::instance()), true);
        return [$doc, $html];
    }

    /**
     * Unknown variants and icons fall back to safe defaults.
     */
    public function test_unknown_variant_and_icon_are_dropped(): void {
        $this->resetAfterTest();
        [$doc, $html] = $this->render([
            ['type' => 'stats', 'variant' => 'evil" onmouseover="x', 'settings' => ['items' => [
                ['icon' => '../../../x" onerror="y', 'source' => 'manual', 'value' => '1', 'label' => 'A'],
                ['icon' => 'rocket', 'source' => 'manual', 'value' => '2', 'label' => 'B'],
            ]]],
        ]);
        $section = $doc['sections'][0];
        $this->assertSame('band', $section['variant']);
        $this->assertSame('none', $section['settings']['items'][0]['icon']);
        $this->assertSame('rocket', $section['settings']['items'][1]['icon']);
        $this->assertStringNotContainsString('onmouseover', $html);
        $this->assertStringNotContainsString('../../../x', $html);
        $this->assertStringContainsString('lyra-variant--band', $html);
    }

    /**
     * Script markup in text fields of the new variants is escaped.
     */
    public function test_text_fields_are_escaped(): void {
        $this->resetAfterTest();
        [, $html] = $this->render([
            ['type' => 'stats', 'variant' => 'tiles', 'settings' => ['heading' => self::XSS, 'items' => [
                ['icon' => 'heart', 'source' => 'manual', 'value' => self::XSS, 'suffix' => self::XSS, 'label' => self::XSS],
            ]]],
            ['type' => 'hero', 'variant' => 'inset', 'settings' => ['heading' => self::XSS, 'lead' => self::XSS,
                'primarylabel' => 'Go', 'primaryurl' => '/course/index.php']],
            ['type' => 'mediatext', 'variant' => 'panelright', 'settings' => ['heading' => self::XSS,
                'text' => '<p>ok</p>' . self::XSS]],
        ]);
        $this->assertStringNotContainsString('<script>alert(1)', $html);
        $this->assertStringNotContainsString('<img src=x', $html);
        $this->assertStringNotContainsString('onerror=alert', $html);
        $this->assertStringContainsString('lyra-variant--tiles', $html);
        $this->assertStringContainsString('lyra-variant--inset', $html);
        $this->assertStringContainsString('lyra-variant--panelright', $html);
    }

    /**
     * Links and images never accept javascript: addresses.
     */
    public function test_javascript_urls_are_dropped(): void {
        $this->resetAfterTest();
        [, $html] = $this->render([
            ['type' => 'hero', 'variant' => 'inset', 'settings' => ['heading' => 'H', 'image' => 'javascript:alert(3)',
                'primarylabel' => 'Go', 'primaryurl' => 'javascript:alert(4)']],
            ['type' => 'mediatext', 'variant' => 'panelleft', 'settings' => ['heading' => 'M', 'image' => 'javascript:alert(5)',
                'primarylabel' => 'Go', 'primaryurl' => 'JaVaScRiPt:alert(6)']],
        ]);
        $this->assertDoesNotMatchRegularExpression('/javascript:/i', $html);
    }
}
