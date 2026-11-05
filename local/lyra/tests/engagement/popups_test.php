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
 * Tests for pop-up frequencies, the configured pop-ups and the news ticker.
 *
 * @package    local_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(popups::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(ticker::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(config::class)]
final class popups_test extends \advanced_testcase {
    /**
     * Frequencies for logged in users (stored in a preference).
     */
    public function test_due(): void {
        $this->resetAfterTest();
        $this->setUser($this->getDataGenerator()->create_user());
        $this->assertTrue(popups::due('site', 'r1', 'once'));
        $this->assertFalse(popups::due('site', 'r1', 'once'));
        $this->assertTrue(popups::due('site', 'r2', 'once'), 'Changed text is shown again');
        $this->assertTrue(popups::due('always', 'r1', 'always'));
        $this->assertTrue(popups::due('always', 'r1', 'always'));
        $this->assertTrue(popups::due('sess', 'r1', 'session'));
        $this->assertFalse(popups::due('sess', 'r1', 'session'));
        $this->assertTrue(popups::due('day', 'r1', 'daily'));
        $this->assertFalse(popups::due('day', 'r1', 'daily'));
        set_user_preference('local_lyra_popup_day', 'r1:' . (time() - DAYSECS - 5));
        $this->assertTrue(popups::due('day', 'r1', 'daily'));
    }

    /**
     * Switches and time windows.
     */
    public function test_config(): void {
        $this->resetAfterTest();
        $this->assertFalse(config::enabled('ticker'));
        $this->assertTrue(config::enabled('progress'));
        set_config('tickerenabled', 1, 'local_lyra');
        $this->assertTrue(config::enabled('ticker'));
        set_config('sitepopupstart', '2026-12-01 08:00', 'local_lyra');
        set_config('sitepopupend', '2026-12-02 08:00', 'local_lyra');
        $this->assertFalse(config::in_window('sitepopup', strtotime('2026-11-30 10:00')));
        $this->assertTrue(config::in_window('sitepopup', strtotime('2026-12-01 10:00')));
        $this->assertFalse(config::in_window('sitepopup', strtotime('2026-12-03 10:00')));
    }

    /**
     * Ticker messages for visitors and logged in users.
     */
    public function test_ticker_items(): void {
        $this->resetAfterTest();
        set_config('tickerenabled', 1, 'local_lyra');
        set_config('tickerguests', "Open day|/course/index.php\n\nBad link|javascript:alert(1)", 'local_lyra');
        set_config('tickerinternal', "Maintenance tonight", 'local_lyra');
        $this->setUser(0);
        $items = ticker::items();
        $this->assertCount(2, $items);
        $this->assertStringContainsString('/course/index.php', $items[0]['url']);
        $this->assertSame('', $items[1]['url']);
        $this->setUser($this->getDataGenerator()->create_user());
        $this->assertSame(['Maintenance tonight'], array_column(ticker::items(), 'text'));
    }
}
