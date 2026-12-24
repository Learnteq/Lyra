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

/**
 * Who may see and change what: regressions of the security review.
 *
 * @package    local_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_lyra;

use local_lyra\engagement\events;
use local_lyra\engagement\forms;
use local_lyra\local\courseinfo;
use local_lyra\local\media;
use local_lyra\local\page_manager;

/**
 * Who may see and change what.
 */
#[\PHPUnit\Framework\Attributes\CoversNothing]
final class access_rules_test extends \advanced_testcase {
    /**
     * A published page with one section.
     *
     * @param string $type Section type.
     * @param array $settings Section settings.
     * @param array $extra Further keys of the section.
     * @return int Page id.
     */
    private function page(string $type, array $settings, array $extra = []): int {
        $this->setAdminUser();
        $id = page_manager::create((object) ['title' => 'Access', 'slug' => 'access-' . random_string(6),
            'document' => ['sections' => [['uid' => 's-access1', 'type' => $type, 'settings' => $settings] + $extra]]]);
        page_manager::publish($id);
        return $id;
    }

    /**
     * A user with one role in the system context.
     *
     * @param string[] $capabilities Capabilities of the role.
     * @return \stdClass
     */
    private function user_with(array $capabilities): \stdClass {
        $user = $this->getDataGenerator()->create_user();
        $context = \context_system::instance();
        $roleid = create_role('Role ' . random_string(6), 'role' . random_string(8), '');
        foreach ($capabilities as $capability) {
            assign_capability($capability, CAP_ALLOW, $roleid, $context);
        }
        role_assign($roleid, $user->id, $context);
        return $user;
    }

    /**
     * A file keeps the extension of its real type, so that it is never served as a web page.
     */
    public function test_media_extension_follows_the_content(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $gif = base64_encode("GIF89a\x01\x00\x01\x00\x80\x00\x00<html><script>alert(1)</script></html>");

        $this->assertSame('page.gif', media::store('page.html', $gif)['filename']);
        $this->assertSame('photo.gif', media::store('photo.GIF', $gif)['filename']);
    }

    /**
     * Scripts in SVG files are refused also with a namespace prefix or written as character references.
     */
    public function test_media_refuses_disguised_svg_scripts(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $svg = 'xmlns="http://www.w3.org/2000/svg"';
        $bad = [
            "<svg $svg xmlns:x=\"http://www.w3.org/2000/svg\"><x:script>alert(1)</x:script></svg>",
            "<svg $svg><a href=\"java&#115;cript:alert(1)\"><rect width=\"9\" height=\"9\"/></a></svg>",
        ];
        foreach ($bad as $content) {
            try {
                media::store('drawing.svg', base64_encode($content));
                $this->fail('Accepted: ' . $content);
            } catch (\moodle_exception $e) {
                $this->assertSame('mediainvalid', $e->errorcode);
            }
        }
        $plain = "<svg $svg><title>A &amp; B</title><rect width=\"9\" height=\"9\"/></svg>";
        $this->assertSame('drawing.svg', media::store('drawing.svg', base64_encode($plain))['filename']);
    }

    /**
     * A save based on an outdated draft does not overwrite what was saved in between.
     */
    public function test_save_does_not_overwrite_a_newer_draft(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $id = $this->page('richtext', ['content' => '<p>Start</p>']);
        $loaded = page_manager::draft_version($id);
        $document = static fn(string $text) => json_encode(['schemaversion' => 1,
            'sections' => [['type' => 'richtext', 'settings' => ['content' => "<p>$text</p>"]]]]);

        \local_lyra\external\save_draft::execute($id, $document('First'), false, '', $loaded);
        try {
            \local_lyra\external\save_draft::execute($id, $document('Second'), false, '', $loaded);
            $this->fail('Overwritten');
        } catch (\moodle_exception $e) {
            $this->assertSame('editor_conflict', $e->errorcode);
        }
        $this->assertStringContainsString('First', page_manager::get_draft($id)->document);
    }


    /**
     * What a teacher of a hidden course sees is not served to guests from the cache.
     */
    public function test_cached_course_grid_does_not_show_hidden_courses(): void {
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $generator->create_course(['fullname' => 'Open course']);
        $hidden = $generator->create_course(['fullname' => 'Secret course', 'visible' => 0]);
        $teacher = $generator->create_and_enrol($hidden, 'editingteacher');
        $id = $this->page('coursegrid', ['source' => 'newest', 'limit' => 12]);

        $this->setUser($teacher);
        $this->assertStringContainsString('Secret course', api::render_page($id));
        $this->setGuestUser();
        $html = api::render_page($id);
        $this->assertStringContainsString('Open course', $html);
        $this->assertStringNotContainsString('Secret course', $html);
    }

    /**
     * The same for hidden categories of a category manager.
     */
    public function test_cached_categories_do_not_show_hidden_categories(): void {
        global $DB;
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $generator->create_category(['name' => 'Open area']);
        $hidden = $generator->create_category(['name' => 'Secret area', 'visible' => 0]);
        $manager = $generator->create_user();
        $roleid = $DB->get_field('role', 'id', ['shortname' => 'manager']);
        role_assign($roleid, $manager->id, \context_coursecat::instance($hidden->id));
        $id = $this->page('categories', ['parentid' => 0]);

        $this->setUser($manager);
        $this->assertStringContainsString('Secret area', api::render_page($id));
        $this->setGuestUser();
        $html = api::render_page($id);
        $this->assertStringContainsString('Open area', $html);
        $this->assertStringNotContainsString('Secret area', $html);
    }

    /**
     * Opening a published page without the right for custom HTML keeps that section in the draft.
     */
    public function test_new_draft_keeps_custom_html(): void {
        global $DB;
        $this->resetAfterTest();
        $id = $this->page('customhtml', ['content' => '<p>Kept</p>']);
        $DB->delete_records('local_lyra_revision', ['pageid' => $id, 'status' => page_manager::DRAFT]);

        $this->setUser($this->user_with(['local/lyra:design', 'local/lyra:publish']));
        $this->assertStringContainsString('customhtml', page_manager::get_draft($id)->document);
        page_manager::publish($id);
        $this->assertCount(1, api::get_published($id)['document']['sections']);
    }

    /**
     * A form of a hidden page or an ended period takes no submissions.
     */
    public function test_form_follows_page_and_section_visibility(): void {
        $this->resetAfterTest();
        $open = $this->page('form', []);
        $this->assertNotNull(forms::find($open, 's-access1'));

        $ended = $this->page('form', [], ['visibility' => ['until' => time() - DAYSECS]]);
        $this->setUser(null);
        $this->assertNull(forms::find($ended, 's-access1'));

        $this->setAdminUser();
        page_manager::update($open, (object) ['visible' => 0]);
        $this->setUser(null);
        $this->assertNull(forms::find($open, 's-access1'));
    }

    /**
     * The guest account does not count as logged in for a form that requires a login.
     */
    public function test_guest_is_not_logged_in_for_forms(): void {
        $this->resetAfterTest();
        $section = ['settings' => ['requirelogin' => true]];

        $this->setGuestUser();
        $this->assertTrue(forms::login_missing($section));
        $this->setUser($this->getDataGenerator()->create_user());
        $this->assertFalse(forms::login_missing($section));
        $this->setGuestUser();
        $this->assertFalse(forms::login_missing(['settings' => ['requirelogin' => false]]));
    }

    /**
     * Changing the settings of a published page needs the right to publish.
     */
    public function test_settings_of_a_published_page_need_publish(): void {
        $this->resetAfterTest();
        $id = $this->page('richtext', ['content' => '<p>x</p>']);
        $this->setUser($this->user_with(['local/lyra:design']));

        $this->expectException(\required_capability_exception::class);
        page_manager::update($id, (object) ['requirelogin' => 0]);
    }

    /**
     * The public outline does not name sections and activities that restrictions hide.
     */
    public function test_outline_leaves_out_hidden_restrictions(): void {
        global $DB;
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course(['numsections' => 2]);
        $generator->create_module('page', ['course' => $course->id, 'section' => 1]);
        $generator->create_module('page', ['course' => $course->id, 'section' => 2]);
        $DB->set_field('course_sections', 'name', 'For everybody', ['course' => $course->id, 'section' => 1]);
        $DB->set_field('course_sections', 'name', 'Secret part', ['course' => $course->id, 'section' => 2]);
        $restriction = json_encode(['op' => '&', 'showc' => [false], 'c' => [['type' => 'date', 'd' => '>=',
            't' => time() + YEARSECS]]]);
        $DB->set_field('course_sections', 'availability', $restriction, ['course' => $course->id, 'section' => 2]);
        rebuild_course_cache($course->id, true);

        $this->assertSame(['For everybody'], array_column(courseinfo::outline(get_course($course->id)), 'name'));
    }

    /**
     * With separate groups a teacher without access to all groups only sees the own group.
     */
    public function test_invitations_respect_separate_groups(): void {
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course(['groupmode' => SEPARATEGROUPS, 'groupmodeforce' => 1]);
        $teacher = $generator->create_and_enrol($course, 'teacher');
        $own = $generator->create_and_enrol($course, 'student');
        $other = $generator->create_and_enrol($course, 'student');
        $group = $generator->create_group(['courseid' => $course->id]);
        groups_add_member($group, $teacher);
        groups_add_member($group, $own);
        $all = [(int) $teacher->id, (int) $own->id, (int) $other->id];

        $this->setUser($teacher);
        $this->assertSame([(int) $teacher->id, (int) $own->id], events::in_my_groups((int) $course->id, $all));
        $this->setAdminUser();
        $this->assertSame($all, events::in_my_groups((int) $course->id, $all));
    }

    /**
     * The public catalogue never shows course fields that are meant for teachers or nobody.
     */
    public function test_catalogue_only_uses_fields_visible_to_everybody(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = $this->getDataGenerator();
        $category = $generator->create_custom_field_category(['component' => 'core_course', 'area' => 'course', 'itemid' => 0]);
        foreach (['open' => 2, 'teachers' => 1, 'nobody' => 0] as $name => $visibility) {
            $generator->create_custom_field(['categoryid' => $category->get('id'), 'type' => 'text', 'shortname' => $name,
                'name' => $name, 'configdata' => ['visibility' => $visibility]]);
        }
        set_config('cataloguefields', 'open,teachers,nobody', 'local_lyra');

        $this->assertSame(['open'], array_keys(\local_lyra\engagement\catalogue::fields()));
    }
}
