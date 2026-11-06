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
 * Tests for the font library.
 *
 * @package    theme_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(fonts::class)]
final class fonts_test extends \advanced_testcase {
    /**
     * Family, weight and style from file names.
     */
    public function test_parse_filename(): void {
        $cases = [
            'Brand-SemiBoldItalic.woff2' => ['Brand', '600', 'italic', 'woff2'],
            'BrandSemiBold.woff2' => ['Brand', '600', 'normal', 'woff2'],
            'Roboto Slab Regular.ttf' => ['Roboto Slab', '400', 'normal', 'truetype'],
            'Inter[wght].woff2' => ['Inter', '100 900', 'normal', 'woff2'],
            'MyFont-700.woff' => ['My Font', '700', 'normal', 'woff'],
            'Acme_Sans_Extra_Bold.otf' => ['Acme Sans', '800', 'normal', 'opentype'],
        ];
        foreach ($cases as $file => [$family, $weight, $style, $format]) {
            $parsed = fonts::parse_filename($file);
            $this->assertSame(
                [$family, $weight, $style, $format],
                [$parsed['family'], $parsed['weight'], $parsed['style'], $parsed['format']],
                $file
            );
        }
        $this->assertNull(fonts::parse_filename('notes.txt'));
        // Names end up in CSS: no quotes, braces or semicolons.
        $this->assertSame('Evilbodyx', fonts::parse_filename('Evil"};body{x-Bold.woff2')['family']);
        $this->assertSame('grosse', fonts::parse_filename('Größe-Regular.woff2')['slug']);
    }

    /**
     * Every library font has its files and licence.
     */
    public function test_library_files(): void {
        global $CFG;
        $dir = $CFG->dirroot . '/theme/lyra/fonts/library/';
        foreach (fonts::LIBRARY as $key => $font) {
            $base = is_array($font['weights']) ? $key . '-' . $font['weights'][0] : $key;
            $this->assertFileExists($CFG->dirroot . '/theme/lyra/fonts/lib-' . $base . '-latin.woff2', $key);
            $this->assertFileExists($CFG->dirroot . '/theme/lyra/fonts/lib-' . $base . '-latin-ext.woff2', $key);
            $this->assertStringContainsString('Open Font License', file_get_contents($dir . 'OFL-' . $key . '.txt'), $key);
            $this->assertArrayHasKey($font['category'], fonts::FALLBACKS);
        }
    }

    /**
     * Choosing library and uploaded fonts; only used fonts are declared.
     */
    public function test_choose_and_upload(): void {
        global $CFG, $PAGE;
        $this->resetAfterTest();
        $PAGE->set_url('/');
        $this->assertTrue(fonts::exists('lib-inter'));
        $this->assertFalse(fonts::exists('lib-unknown'));
        set_config('headingfont', 'lib-playfair-display', 'theme_lyra');
        set_config('bodyfont', 'lib-unknown', 'theme_lyra');
        $tokens = tokens::resolve();
        $this->assertSame('lib-playfair-display', $tokens['headingfont']);
        $this->assertNotSame('lib-unknown', $tokens['bodyfont'], 'Unknown fonts keep the preset font');
        $stacks = tokens::font_stacks($tokens);
        $this->assertStringStartsWith('"Lyra Playfair Display", Georgia', $stacks['heading']);

        $css = fonts::fontface(['lib-andika', 'display', 'text']);
        $this->assertSame(4, substr_count($css, '@font-face'), 'Two weights, two subsets, built in fonts skipped');
        $this->assertStringContainsString('unicode-range', $css);

        $fs = get_file_storage();
        $fs->create_file_from_pathname(
            ['contextid' => \context_system::instance()->id, 'component' => 'theme_lyra',
            'filearea' => 'fontlibrary', 'itemid' => 0, 'filepath' => '/', 'filename' => 'Acme-Bold.woff2'],
            $CFG->dirroot . '/theme/lyra/fonts/lib-inter-latin.woff2'
        );
        fonts::reset();
        $this->assertTrue(fonts::exists('up-acme'));
        $this->assertStringContainsString('font-weight:700', fonts::fontface(['up-acme']));
        $groups = fonts::choices(false);
        $flat = array_merge(...array_values($groups));
        $this->assertArrayHasKey('up-acme', $flat);
        $this->assertArrayHasKey('lib-lexend', $flat);
        $this->assertArrayNotHasKey('display', $flat, 'Display font is offered for headings only');
    }
}
