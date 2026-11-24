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

namespace local_lyra\form;

/**
 * Tests for the page form: template picker and validation.
 *
 * @package    local_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(page_form::class)]
final class page_form_test extends \advanced_testcase {
    /**
     * A new page form.
     *
     * @return page_form
     */
    private function form(): page_form {
        global $PAGE;
        $this->setAdminUser();
        $PAGE->set_url('/local/lyra/manage.php', ['action' => 'new']);
        return new page_form(null, []);
    }

    /**
     * Form data for a new page.
     *
     * @param string $preset Template choice.
     * @return array
     */
    private function data(string $preset): array {
        return ['id' => 0, 'title' => 'Test page', 'slug' => 'test-page-' . random_string(6), 'preset' => $preset];
    }

    /**
     * The picker lists every bundled template with its preview image.
     */
    public function test_picker_shows_templates_with_previews(): void {
        $this->resetAfterTest();
        $html = $this->form()->render();
        foreach (array_keys(\local_lyra\local\presets::get_all()) as $name) {
            $this->assertStringContainsString('value="' . $name . '"', $html, $name);
            $this->assertStringContainsString('presets/' . $name, $html, "preview image for $name");
        }
        $this->assertStringContainsString('lyra-presetcard__title', $html);
    }

    /**
     * Known templates and the empty page validate; unknown or manipulated names do not.
     */
    public function test_validation_of_template_choice(): void {
        $this->resetAfterTest();
        $form = $this->form();
        $this->assertArrayNotHasKey('presetgroup', $form->validation($this->data(''), []));
        $this->assertArrayNotHasKey('presetgroup', $form->validation($this->data('studio-startseite'), []));
        foreach (['doesnotexist', '../../config', 'studio-startseite/../x'] as $bad) {
            $this->assertArrayHasKey('presetgroup', $form->validation($this->data($bad), []), $bad);
        }
    }
}
