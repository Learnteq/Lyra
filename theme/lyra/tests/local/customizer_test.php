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
 * Tests for the live customizer.
 *
 * @package    theme_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(customizer::class)]
final class customizer_test extends \advanced_testcase {
    /**
     * Fields come from the admin settings, values are cleaned against them.
     */
    public function test_fields_and_clean(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $names = [];
        foreach (customizer::fields() as $group) {
            foreach ($group['fields'] as $field) {
                $names[] = $field['name'];
                if (!$field['colour']) {
                    $this->assertNotEmpty($field['options'], $field['name']);
                }
            }
        }
        $this->assertSame(customizer::names(), $names);
        $clean = customizer::clean(['primary' => '#C2185B', 'accent' => 'red;}', 'buttonstyle' => 'outline',
            'radius' => '999', 'unknown' => 'x', 'ink' => '']);
        $this->assertSame(['primary' => '#c2185b', 'ink' => '', 'buttonstyle' => 'outline'], $clean);
    }

    /**
     * Preview uses the contrast engine, save stores only changed values.
     */
    public function test_preview_and_save(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $preview = customizer::preview(customizer::clean(['primary' => '#117dd6', 'buttonstyle' => 'outline']));
        $this->assertStringContainsString('#117dd6', $preview['css']);
        $this->assertNotSame('', $preview['note'], 'White on #117dd6 is below 4.5:1, so an accessible variant is used');
        $attributes = array_column($preview['attributes'], 'value', 'name');
        $this->assertSame('outline', $attributes['data-lyra-btn']);
        foreach ($preview['report'] as $row) {
            $this->assertTrue($row['pass'], $row['label']);
        }
        $this->assertSame(1, customizer::save(['buttonstyle' => 'outline']));
        $this->assertSame(0, customizer::save(['buttonstyle' => 'outline']));
        $this->assertSame('outline', get_config('theme_lyra', 'buttonstyle'));
    }
}
