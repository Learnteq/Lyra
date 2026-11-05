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
 * Tests for schema normalisation and the document model.
 *
 * @package    local_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(schema::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(document::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(style::class)]
final class schema_test extends \advanced_testcase {
    /**
     * Every property type is normalised; unknown keys are dropped.
     */
    public function test_normalise_types(): void {
        $properties = [
            's' => ['type' => 'string', 'maxLength' => 5, 'default' => 'x'],
            'b' => ['type' => 'boolean'],
            'i' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 10],
            'e' => ['type' => 'enum', 'enum' => ['a', 'b']],
            'u' => ['type' => 'url'],
            'img' => ['type' => 'image'],
            'ids' => ['type' => 'intlist', 'maxItems' => 2],
            'items' => ['type' => 'items', 'maxItems' => 1, 'items' => ['properties' => ['t' => ['type' => 'string']]]],
        ];
        $clean = schema::normalise($properties, [
            's' => "  hello   world  ", 'b' => '1', 'i' => 99, 'e' => 'z', 'u' => 'javascript:alert(1)',
            'img' => 'pix:demo/hero', 'ids' => ['3', -1, 3, 'x', 7, 9], 'items' => [['t' => 'one', 'evil' => 1], ['t' => 'two']],
            'unknown' => 'dropped',
        ]);
        $this->assertSame('hello', $clean['s']);
        $this->assertTrue($clean['b']);
        $this->assertSame(10, $clean['i']);
        $this->assertSame('a', $clean['e']);
        $this->assertSame('', $clean['u'], 'javascript: URLs are rejected');
        $this->assertSame('pix:demo/hero', $clean['img']);
        $this->assertSame([3, 7], $clean['ids']);
        $this->assertSame([['t' => 'one']], $clean['items']);
        $this->assertArrayNotHasKey('unknown', $clean);
    }

    /**
     * URL cleaning accepts safe forms only.
     */
    public function test_clean_url(): void {
        $this->assertSame('/course/index.php', schema::clean_url('/course/index.php'));
        $this->assertSame('https://example.org/x', schema::clean_url('https://example.org/x'));
        $this->assertSame('#anchor', schema::clean_url('#anchor'));
        $this->assertSame('mailto:a@example.org', schema::clean_url('mailto:a@example.org'));
        $this->assertNull(schema::clean_url('data:text/html;base64,xx'));
        $this->assertNull(schema::clean_url('pix:demo/hero'), 'pix only for images');
    }

    /**
     * Documents: unknown types dropped, duplicate uids replaced, variants and styles normalised.
     */
    public function test_document_normalise(): void {
        $dropped = [];
        $doc = document::normalise(json_encode(['sections' => [
            ['uid' => 's-aaaa', 'type' => 'hero', 'variant' => 'nope', 'style' => ['spacing' => 'xl', 'background' => 'pink']],
            ['uid' => 's-aaaa', 'type' => 'richtext', 'settings' => ['content' => '<p>x</p>']],
            ['type' => 'doesnotexist'],
            'garbage',
        ]]), $dropped);
        $this->assertCount(2, $doc['sections']);
        $this->assertSame(['doesnotexist'], $dropped);
        $this->assertSame('split', $doc['sections'][0]['variant']);
        $this->assertSame('xl', $doc['sections'][0]['style']['spacing']);
        $this->assertSame('none', $doc['sections'][0]['style']['background']);
        $this->assertNotSame('s-aaaa', $doc['sections'][1]['uid']);
        $this->assertSame(document::SCHEMAVERSION, $doc['schemaversion']);
        $this->assertArrayHasKey('heading', $doc['sections'][0]['settings']);
        $this->assertStringContainsString('lyra-space-xl', style::classes($doc['sections'][0]['style']));
    }

    /**
     * Every built in section has a valid schema with variants and defaults.
     */
    public function test_builtin_schemas(): void {
        foreach (registry::get_types() as $type => $class) {
            $schema = $class::get_schema();
            $this->assertSame($type, $schema['type']);
            $this->assertNotEmpty($class::get_variants(), $type);
            $this->assertIsArray($class::normalise_settings([]), $type);
        }
        $this->assertCount(count(registry::BUILTIN), registry::get_types());
    }
}
