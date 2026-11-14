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

namespace local_lyra;

use local_lyra\local\page_manager;

/**
 * Tests for role based front pages.
 *
 * @package    local_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(api::class)]
final class frontpage_test extends \advanced_testcase {
    /**
     * Create and optionally publish a page.
     *
     * @param string $slug Slug.
     * @param bool $publish Publish it.
     * @return int Page id.
     */
    private function page(string $slug, bool $publish = true): int {
        $id = page_manager::create((object) [
            'title' => $slug,
            'slug' => $slug,
            'document' => ['sections' => [
                ['uid' => 's-' . $slug, 'type' => 'richtext', 'settings' => ['content' => "<p>{$slug}</p>"]],
            ]],
        ]);
        if ($publish) {
            page_manager::publish($id);
        }
        return $id;
    }

    /**
     * Front page for a user after resetting the request caches.
     *
     * @param \stdClass|null $user User, null for a guest visitor.
     * @return int Page id.
     */
    private function frontpage_for(?\stdClass $user): int {
        if ($user) {
            $this->setUser($user);
        } else {
            $this->setGuestUser();
        }
        api::reset_frontpage_cache();
        return api::frontpage_id();
    }

    /**
     * Error pages keep the page type site-index but are not the front page.
     */
    public function test_is_frontpage(): void {
        $page = new \moodle_page();
        $page->set_pagetype('site-index');
        $page->set_pagelayout('frontpage');
        $this->assertTrue(api::is_frontpage($page));
        $error = new \moodle_page();
        $error->set_pagetype('site-index');
        $error->set_pagelayout('admin');
        $this->assertFalse(api::is_frontpage($error), 'Moodle error pages use the admin layout');
        $other = new \moodle_page();
        $other->set_pagetype('local-lyra-page');
        $other->set_pagelayout('frontpage');
        $this->assertFalse(api::is_frontpage($other));
    }

    /**
     * Rules are checked from top to bottom, roles anywhere on the site count, the default is the fallback.
     */
    public function test_rules(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $default = $this->page('start');
        $learners = $this->page('learners');
        $teachers = $this->page('teachers');
        $managers = $this->page('managers');
        $draft = $this->page('draft', false);
        set_config('frontpageid', $default, 'local_lyra');

        $course = $this->getDataGenerator()->create_course();
        $student = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $teacher = $this->getDataGenerator()->create_and_enrol($course, 'editingteacher');
        $other = $this->getDataGenerator()->create_user();

        // No rules: everybody gets the default front page.
        $this->assertSame($default, $this->frontpage_for(null));
        $this->assertSame($default, $this->frontpage_for($student));

        // Rule 1: an unpublished page is skipped. Rule 2: teachers. Rule 3: learners. Rule 4: managers.
        set_config('frontrule1page', $draft, 'local_lyra');
        set_config('frontrule1audience', 'all', 'local_lyra');
        set_config('frontrule2page', $teachers, 'local_lyra');
        set_config('frontrule2audience', 'loggedin', 'local_lyra');
        set_config('frontrule2roles', 'editingteacher,teacher', 'local_lyra');
        set_config('frontrule3page', $learners, 'local_lyra');
        set_config('frontrule3audience', 'loggedin', 'local_lyra');
        set_config('frontrule3roles', 'student', 'local_lyra');
        set_config('frontrule4page', $managers, 'local_lyra');
        set_config('frontrule4audience', 'loggedin', 'local_lyra');
        set_config('frontrule4roles', 'manager', 'local_lyra');

        $this->assertSame($default, $this->frontpage_for(null), 'Guests match no rule');
        $this->assertSame($learners, $this->frontpage_for($student));
        $this->assertSame($teachers, $this->frontpage_for($teacher));
        $this->assertSame($default, $this->frontpage_for($other), 'Logged in without a matching role');
        $this->assertSame($managers, $this->frontpage_for(get_admin()), 'Site administrators count as managers');

        // Order matters: a teacher who is also a student somewhere gets the first matching rule.
        $course2 = $this->getDataGenerator()->create_course();
        $this->getDataGenerator()->enrol_user($teacher->id, $course2->id, 'student');
        $this->assertSame($teachers, $this->frontpage_for($teacher));

        // Audience only: a rule for guests.
        set_config('frontrule5page', $learners, 'local_lyra');
        set_config('frontrule5audience', 'guests', 'local_lyra');
        $this->assertSame($learners, $this->frontpage_for(null));
        $this->assertContains($learners, api::frontpage_ids());

        // Deleting a page removes it from the rules.
        $this->setAdminUser();
        page_manager::delete($learners);
        $this->assertSame('0', get_config('local_lyra', 'frontrule3page'));
        $this->assertSame('0', get_config('local_lyra', 'frontrule5page'));
        $this->assertSame($default, $this->frontpage_for($student));
    }
}
