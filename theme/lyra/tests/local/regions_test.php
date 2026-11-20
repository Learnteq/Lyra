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
 * Tests for the additional block regions and the usability perks.
 *
 * @package    theme_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(regions::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(perks::class)]
final class regions_test extends \advanced_testcase {
    /**
     * Layouts mirror Boost and get the regions only where configured.
     */
    public function test_layouts(): void {
        $this->resetAfterTest();
        $layouts = regions::layouts();
        $this->assertSame(['side-pre', 'lyra-top', 'lyra-above', 'lyra-below', 'lyra-bottom'], $layouts['course']['regions']);
        $this->assertSame(['side-pre'], $layouts['admin']['regions']);
        $this->assertSame([], $layouts['login']['regions']);
        $this->assertSame('side-pre', $layouts['frontpage']['defaultregion']);

        set_config('regionlayouts', 'admin,course', 'theme_lyra');
        $layouts = regions::layouts();
        $this->assertCount(5, $layouts['admin']['regions']);
        $this->assertSame(['side-pre'], $layouts['frontpage']['regions']);

        set_config('regionsenabled', 0, 'theme_lyra');
        $this->assertSame([], regions::enabled_layouts());

        // Region names must fit block_instances.defaultregion (16 characters).
        foreach (regions::REGIONS as $name) {
            $this->assertLessThanOrEqual(16, strlen($name));
        }
    }

    /**
     * Columns setting falls back to the default.
     */
    public function test_columns(): void {
        $this->resetAfterTest();
        $this->assertSame('auto', regions::columns('top'));
        set_config('regioncolumnstop', '3', 'theme_lyra');
        $this->assertSame('3', regions::columns('top'));
        set_config('regioncolumnstop', '9', 'theme_lyra');
        $this->assertSame('auto', regions::columns('top'));
    }

    /**
     * Perks per page and the greeting.
     */
    /**
     * In editing mode every Lyra region shows its translated name, not a string placeholder.
     */
    public function test_editing_labels(): void {
        global $USER;
        $this->resetAfterTest();
        $this->setAdminUser();
        set_config('theme', 'lyra');
        $page = new \moodle_page();
        $page->set_url('/my/');
        $page->set_context(\context_system::instance());
        $page->set_pagelayout('mydashboard');
        $page->theme->setup_blocks($page->pagelayout, $page->blocks);
        $USER->editing = 1;
        $page->set_other_editing_capability('moodle/site:manageblocks');
        $page->blocks->load_blocks();
        $output = $page->get_renderer('core');
        $context = regions::context($page, $output);
        $this->assertNotEmpty($context);
        foreach (regions::REGIONS as $key => $region) {
            if (!isset($context[$key])) {
                continue;
            }
            $this->assertSame(get_string('region-' . $region, 'theme_lyra'), $context[$key]['label']);
            $html = $output->render_from_template('theme_lyra/region', $context[$key]);
            $this->assertStringNotContainsString('[[', $html);
            $this->assertStringContainsString($context[$key]['label'], $html);
        }
    }

    public function test_perks(): void {
        $this->resetAfterTest();
        $page = new \moodle_page();
        $page->set_context(\context_system::instance());
        $page->set_pagelayout('mydashboard');
        $this->setUser(0);
        $this->assertFalse(perks::for_page($page)['palette'], 'No quick navigation for visitors');
        $this->assertNull(perks::greeting($page));
        $this->setUser($this->getDataGenerator()->create_user(['firstname' => 'Ada']));
        $this->assertTrue(perks::for_page($page)['palette']);
        $this->assertStringContainsString('Ada', perks::greeting($page)['text']);
        set_config('perkgreeting', 0, 'theme_lyra');
        $this->assertNull(perks::greeting($page));
        set_config('palettelinks', "Help|/mod/page/view.php?id=4\nBroken|javascript:x", 'theme_lyra');
        $texts = array_column(perks::palette_links(), 'text');
        $this->assertContains('Help', $texts);
        $this->assertNotContains('Broken', $texts);
    }

    /**
     * Lyra block regions carry their own name, not the generic "Blocks".
     */
    public function test_name_region(): void {
        $html = '<section id="block-region-lyra-top" aria-labelledby="lyra-top-block-region-heading">'
            . '<h2 class="visually-hidden" id="lyra-top-block-region-heading">Blocks</h2><div>Blocks</div></section>';
        $named = regions::name_region($html, 'lyra-top', 'Band <below> the header');
        $this->assertStringContainsString('id="lyra-top-block-region-heading">Band &lt;below&gt; the header</h2>', $named);
        $this->assertStringContainsString('<div>Blocks</div>', $named, 'Only the heading changes');
        $this->assertSame($html, regions::name_region($html, 'lyra-below', 'Other'), 'Other regions stay unchanged');
    }
}
