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
 * Tests for the editor backend: labelled schemas, patterns, hidden sections, capability guard,
 * the fragment callback, new section types and the media library.
 *
 * @package    local_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(editor_data::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(media::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(page_manager::class)]
final class editor_test extends \advanced_testcase {
    /**
     * Every type has labels for its properties and every pattern is a valid section.
     */
    public function test_editor_data(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $types = editor_data::types(\context_system::instance());
        $this->assertCount(count(registry::BUILTIN), $types);
        foreach ($types as $type) {
            $this->assertNotSame('', $type['description'], $type['type']);
            $this->assertContains($type['category'], editor_data::CATEGORIES, $type['type']);
            foreach ($type['properties'] as $property) {
                $this->assertTrue(
                    get_string_manager()->string_exists('prop_' . $property['name'], 'local_lyra'),
                    $type['type'] . '.' . $property['name']
                );
            }
        }
        $patterns = editor_data::patterns();
        $this->assertGreaterThanOrEqual(20, count($patterns));
        foreach ($patterns as $pattern) {
            $this->assertNotSame($pattern['key'], $pattern['name']);
            $this->assertContains($pattern['category'], editor_data::CATEGORIES);
        }
        $this->assertNotEmpty(editor_data::visibility_options()['audiences']);
        $this->assertCount(4, editor_data::style_options());
    }

    /**
     * Every section type renders its defaults and all patterns without errors.
     */
    public function test_render_all_types(): void {
        global $PAGE;
        $this->resetAfterTest();
        $this->setAdminUser();
        $PAGE->set_url('/');
        $context = \context_system::instance();
        /** @var \local_lyra\output\renderer $renderer */
        $renderer = $PAGE->get_renderer('local_lyra');
        $sections = [];
        foreach (array_keys(registry::get_types()) as $type) {
            $sections[] = ['type' => $type];
        }
        foreach (editor_data::patterns() as $pattern) {
            $sections[] = $pattern['section'];
        }
        $document = document::normalise(['sections' => $sections]);
        foreach ($document['sections'] as $section) {
            $html = $renderer->render_section($section, new render_context($context, 0, $section['uid'], false, true));
            $this->assertStringContainsString('data-lyra-section="' . $section['uid'] . '"', $html, $section['type']);
        }
    }

    /**
     * Patterns come with German sample texts for German and its variants, English otherwise.
     */
    public function test_localised_patterns(): void {
        $find = static fn(array $patterns, string $key) => array_values(array_filter($patterns, fn($p) => $p['key'] === $key))[0];
        $en = editor_data::patterns('en');
        $de = editor_data::patterns('de');
        $this->assertSame('Contact us', $find($en, 'form-contact')['section']['settings']['heading']);
        $this->assertSame('Kontakt', $find($de, 'form-contact')['section']['settings']['heading']);
        $this->assertSame('Kontakt', $find(editor_data::patterns('de_du'), 'form-contact')['section']['settings']['heading']);
        // The German files keep the structure: same keys, same section types.
        $this->assertSame(array_column($en, 'key'), array_column($de, 'key'));
        foreach ($en as $i => $pattern) {
            $this->assertSame($pattern['type'], $de[$i]['type'], $pattern['key']);
            $this->assertSame($pattern['category'], $de[$i]['category'], $pattern['key']);
        }
    }

    /**
     * Hidden sections are kept in the document but not rendered on the published page.
     */
    public function test_hidden_section(): void {
        global $PAGE;
        $this->resetAfterTest();
        $this->setAdminUser();
        $PAGE->set_url('/');
        $document = document::normalise(['sections' => [
            ['type' => 'richtext', 'settings' => ['content' => '<p>Visible</p>']],
            ['type' => 'richtext', 'settings' => ['content' => '<p>Secret</p>'], 'hidden' => true],
        ]]);
        $this->assertTrue($document['sections'][1]['hidden']);
        $renderer = $PAGE->get_renderer('local_lyra');
        $context = \context_system::instance();
        $public = $renderer->render_document($document, new render_context($context, 1));
        $this->assertStringContainsString('Visible', $public);
        $this->assertStringNotContainsString('Secret', $public);
        $preview = $renderer->render_document($document, new render_context($context, 0, '', false, true));
        $this->assertStringContainsString('Secret', $preview);
        $this->assertStringContainsString('lyra-section--disabled', $preview);
    }

    /**
     * Custom HTML can only be added or changed with its capability.
     */
    public function test_customhtml_capability(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $id = page_manager::create((object) ['title' => 'Cap', 'slug' => 'cap', 'pagetype' => 'landing']);
        page_manager::save_draft($id, ['sections' => [['uid' => 's-html0001', 'type' => 'customhtml',
            'settings' => ['html' => '<b>admin</b>']]]]);
        $designer = $this->getDataGenerator()->create_user();
        $roleid = $this->getDataGenerator()->create_role();
        assign_capability('local/lyra:design', CAP_ALLOW, $roleid, \context_system::instance());
        role_assign($roleid, $designer->id, \context_system::instance());
        $this->setUser($designer);
        $dropped = page_manager::save_draft($id, ['sections' => [
            ['uid' => 's-html0001', 'type' => 'customhtml', 'settings' => ['html' => '<script>x</script>']],
            ['uid' => 's-html0002', 'type' => 'customhtml', 'settings' => ['html' => 'new']],
            ['uid' => 's-text0001', 'type' => 'richtext'],
        ]]);
        $sections = document::normalise(page_manager::get_draft($id)->document)['sections'];
        $this->assertSame(['customhtml'], $dropped);
        $this->assertCount(2, $sections);
        $this->assertSame('<b>admin</b>', $sections[0]['settings']['html'], 'Unchanged without capability');
    }

    /**
     * Fragment callback renders one unsaved section for designers only.
     */
    public function test_fragment(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $id = page_manager::create((object) ['title' => 'Frag', 'slug' => 'frag', 'pagetype' => 'landing']);
        $html = $this->fragment($id, ['uid' => 's-frag0001', 'type' => 'cta',
            'settings' => ['heading' => 'Hello preview']]);
        $this->assertStringContainsString('Hello preview', $html);
        $this->assertStringContainsString('<h1', $html, 'First section carries the h1');
        $this->setUser($this->getDataGenerator()->create_user());
        $this->expectException(\required_capability_exception::class);
        $this->fragment($id, ['type' => 'cta']);
    }

    /**
     * Media library accepts images and rejects other files and scripted SVG.
     */
    public function test_media(): void {
        $this->resetAfterTest();
        $png = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';
        $stored = media::store('dot.png', $png);
        $this->assertStringStartsWith('/pluginfile.php/', $stored['url']);
        $this->assertSame('dot.png', $stored['filename']);
        $this->assertSame('dot-2.png', media::store('dot.png', $png)['filename']);
        $this->assertCount(2, media::list());
        $this->assertNotNull(schema::clean_url($stored['url'], true));
        $invalid = [['x.txt', base64_encode('hello')], ['x.svg', base64_encode('<svg onload="alert(1)"></svg>')]];
        foreach ($invalid as [$name, $data]) {
            try {
                media::store($name, $data);
                $this->fail('Accepted ' . $name);
            } catch (\moodle_exception $e) {
                $this->assertSame('mediainvalid', $e->errorcode);
            }
        }
        $svg = base64_encode('<svg xmlns="http://www.w3.org/2000/svg"><rect/></svg>');
        $this->assertSame('logo.svg', media::store('logo.svg', $svg)['filename']);
    }

    /**
     * Call the fragment callback like core/fragment does.
     *
     * @param int $pageid Page.
     * @param array $section Section.
     * @return string
     */
    private function fragment(int $pageid, array $section): string {
        global $CFG;
        require_once($CFG->dirroot . '/local/lyra/lib.php');
        return \local_lyra_output_fragment_section(['context' => \context_system::instance(), 'pageid' => $pageid,
            'section' => json_encode($section), 'first' => 1]);
    }
}
