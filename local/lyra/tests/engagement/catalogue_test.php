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

namespace local_lyra\engagement;

/**
 * Tests for the catalogue, forms and the AI prompt.
 *
 * @package    local_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(catalogue::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(forms::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_lyra\local\ai::class)]
final class catalogue_test extends \advanced_testcase {
    /**
     * Search, category and access filters, sorting and cards.
     */
    public function test_catalogue(): void {
        global $DB, $PAGE;
        $this->resetAfterTest();
        $PAGE->set_url('/');
        $gen = $this->getDataGenerator();
        $cat = $gen->create_category(['name' => 'Data']);
        $a = $gen->create_course(['fullname' => 'Alpha data skills', 'category' => $cat->id]);
        $b = $gen->create_course(['fullname' => 'Beta leadership']);
        $hidden = $gen->create_course(['fullname' => 'Hidden draft', 'visible' => 0]);
        $self = $DB->get_record('enrol', ['courseid' => $a->id, 'enrol' => 'self']);
        $DB->update_record('enrol', (object) ['id' => $self->id, 'status' => ENROL_INSTANCE_ENABLED, 'customint6' => 1]);

        $this->setUser($gen->create_user());
        $names = static fn(array $courses) => array_map(static fn($c) => $c->fullname, $courses);
        $this->assertSame(['Beta leadership', 'Alpha data skills'], $names(catalogue::search([])));
        $this->assertSame(['Alpha data skills', 'Beta leadership'], $names(catalogue::search(['sort' => 'name'])));
        $this->assertSame(['Alpha data skills'], $names(catalogue::search(['category' => $cat->id])));
        $this->assertSame(['Alpha data skills'], $names(catalogue::search(['access' => 'self'])));
        $this->assertSame(['Alpha data skills'], $names(catalogue::search(['q' => 'data'])));
        $this->assertNotContains('Hidden draft', $names(catalogue::search([])));

        $card = catalogue::card(new \core_course_list_element(get_course($a->id)), $PAGE->get_renderer('core'));
        $this->assertTrue($card['self']);
        $this->assertFalse($card['enrolled']);
        $this->assertStringContainsString('/local/lyra/course.php', $card['url']);
        set_config('courseinfopage', 0, 'local_lyra');
        $this->assertStringContainsString('/course/view.php', catalogue::course_url((int) $a->id, false));
    }

    /**
     * Form validation, token and rate limit, storage and cleanup.
     */
    public function test_forms(): void {
        global $DB;
        $this->resetAfterTest();
        $settings = \local_lyra\local\section\form::normalise_settings([
            'items' => [
                ['label' => 'Name', 'type' => 'text', 'required' => true],
                ['label' => 'Email', 'type' => 'email', 'required' => true],
                ['label' => 'Topic', 'type' => 'select', 'options' => "A\nB"],
                ['label' => 'Newsletter', 'type' => 'checkbox'],
            ],
            'consent' => 'I agree',
            'retention' => 30,
        ]);
        [, $errors] = forms::validate($settings, ['', 'no-mail', 'C'], false);
        $this->assertSame([0, 1, 2, 'consent'], array_keys($errors));
        [$answers, $errors] = forms::validate($settings, ['Ada', 'ada@example.org', 'B', '1'], true);
        $this->assertSame([], $errors);
        $this->assertSame(['Ada', 'ada@example.org', 'B', get_string('yes')], array_column($answers, 'value'));

        $this->assertFalse(forms::token_valid('s-1', forms::token('s-1')), 'Too fast');
        $this->assertTrue(forms::token_valid('s-1', forms::token('s-1', time() - 10)));
        $this->assertFalse(forms::token_valid('s-2', forms::token('s-1', time() - 10)), 'Other form');
        $this->assertFalse(forms::token_valid('s-1', (time() - 10) . '.forged'));
        for ($i = 0; $i < forms::RATELIMIT; $i++) {
            $this->assertTrue(forms::rate_ok(1, 's-1'));
        }
        $this->assertFalse(forms::rate_ok(1, 's-1'));

        $id = forms::submit(5, ['uid' => 's-1', 'settings' => $settings], $answers);
        $record = $DB->get_record('local_lyra_formsub', ['id' => $id]);
        $this->assertSame(30 * DAYSECS, (int) $record->timeexpires - (int) $record->timecreated);
        $DB->set_field('local_lyra_formsub', 'timeexpires', time() - 1, ['id' => $id]);
        $this->assertSame(1, forms::cleanup());
        $settings['store'] = false;
        $this->assertSame(0, forms::submit(5, ['uid' => 's-1', 'settings' => $settings], $answers));
    }

    /**
     * AI prompt and availability without a provider.
     */
    public function test_ai(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $prompt = \local_lyra\local\ai::prompt('shorter', 'Mention December', 'A long text', 'Lead', 'Hero', true, 'Home');
        $this->assertStringContainsString('A long text', $prompt);
        $this->assertStringContainsString('Mention December', $prompt);
        $this->assertStringContainsString('simple HTML', $prompt);
        $this->assertFalse(\local_lyra\local\ai::available(), 'Switched off by default');
        set_config('aiassistenabled', 1, 'local_lyra');
        $this->assertFalse(\local_lyra\local\ai::available(), 'No AI provider configured');
    }

    /**
     * The batch lookups of the filters give the same answers as the per course lookups.
     */
    public function test_filters_batch_matches_single(): void {
        global $DB;
        $this->resetAfterTest();
        $gen = $this->getDataGenerator();
        $cf = $gen->get_plugin_generator('core_customfield');
        $cat = $cf->create_category(['component' => 'core_course', 'area' => 'course']);
        $cf->create_field(['categoryid' => $cat->get('id'), 'type' => 'text', 'shortname' => 'level']);
        set_config('cataloguefields', 'level', 'local_lyra');
        $ids = [];
        for ($i = 0; $i < 6; $i++) {
            $course = $gen->create_course(['customfield_level' => $i % 2 ? 'Basis' : 'Profi']);
            $ids[] = (int) $course->id;
            if ($i < 3) {
                $DB->set_field('enrol', 'status', ENROL_INSTANCE_ENABLED, ['courseid' => $course->id, 'enrol' => 'self']);
                $DB->set_field('enrol', 'customint6', 1, ['courseid' => $course->id, 'enrol' => 'self']);
            }
            if ($i === 4) {
                $DB->set_field('enrol', 'status', ENROL_INSTANCE_ENABLED, ['courseid' => $course->id, 'enrol' => 'guest']);
            }
        }
        $this->setUser($gen->create_user());
        $map = catalogue::access_map($ids);
        $fields = catalogue::field_map($ids, ['level']);
        foreach ($ids as $id) {
            $single = catalogue::access($id);
            unset($single['enrolled']);
            $this->assertSame($single, $map[$id]);
            $this->assertSame(catalogue::field_values($id)['level']['raw'] ?? '', $fields[$id]['level'] ?? '');
        }
        $this->assertCount(3, catalogue::search(['access' => 'self']));
        $this->assertCount(1, catalogue::search(['access' => 'guest']));
        $this->assertCount(4, catalogue::search(['access' => 'free']));
        $this->assertCount(3, catalogue::search(['field_level' => 'Basis']));
        $this->assertCount(2, catalogue::search(['field_level' => 'Profi', 'access' => 'self']));
    }
}
