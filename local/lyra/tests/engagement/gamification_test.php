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
 * Tests for points, levels, achievements, streaks and the heatmap.
 *
 * @package    local_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(gamification::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(activity::class)]
final class gamification_test extends \advanced_testcase {
    /**
     * Points and levels with default and custom configuration.
     */
    public function test_points_and_levels(): void {
        $this->resetAfterTest();
        $stats = ['activities' => 3, 'courses' => 1, 'badges' => 1, 'activedays' => 4];
        $this->assertSame(3 * 10 + 100 + 50 + 4 * 5, gamification::points($stats));
        $level = gamification::level(200);
        $this->assertSame([2, 'Explorer', 'Achiever', 100], [$level['number'], $level['name'], $level['next'], $level['tonext']]);
        $this->assertSame(50, $level['progress']);
        $this->assertFalse(gamification::level(5000)['hasnext']);

        set_config('levels', "Bronze|0\nGold|50\nbroken line\nSilver|20", 'local_lyra');
        set_config('pointsactivity', 1, 'local_lyra');
        $names = array_column(gamification::levels(), 'name');
        $this->assertSame(['Bronze', 'Silver', 'Gold'], $names);
        $this->assertSame('Silver', gamification::level(30)['name']);
    }

    /**
     * Achievements unlock at their targets.
     */
    public function test_achievements(): void {
        $list = gamification::achievements(['activities' => 25, 'courses' => 0, 'badges' => 0, 'longeststreak' => 3,
            'activedays' => 3]);
        $byid = array_column($list, null, 'id');
        $this->assertTrue($byid['firststeps']['unlocked']);
        $this->assertTrue($byid['busy']['unlocked']);
        $this->assertFalse($byid['centurion']['unlocked']);
        $this->assertFalse($byid['streak7']['unlocked']);
    }

    /**
     * Streaks across month borders and the current streak.
     */
    public function test_streaks(): void {
        $days = array_fill_keys([20261029, 20261030, 20261031, 20261101, 20261103, 20261104], 1);
        $this->assertSame(['current' => 2, 'longest' => 4], activity::streaks($days, 20261104));
        $this->assertSame(['current' => 2, 'longest' => 4], activity::streaks($days, 20261105));
        $this->assertSame(['current' => 0, 'longest' => 4], activity::streaks($days, 20261106));
        $this->assertSame(['current' => 0, 'longest' => 0], activity::streaks([], 20261106));
    }

    /**
     * Daily counters are written once per day and user.
     */
    public function test_activity_counter(): void {
        global $DB;
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        activity::add((int) $user->id, 20261104);
        activity::add((int) $user->id, 20261104);
        activity::add((int) $user->id, 20261105);
        $this->assertSame(2, $DB->count_records('local_lyra_activity', ['userid' => $user->id]));
        $this->assertEquals(2, $DB->get_field('local_lyra_activity', 'hits', ['userid' => $user->id, 'day' => 20261104]));
        $this->assertCount(2, activity::days((int) $user->id));
    }
}
