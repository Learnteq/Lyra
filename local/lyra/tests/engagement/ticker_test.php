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
 * Tests for the news ticker.
 *
 * @package    local_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(ticker::class)]
final class ticker_test extends \advanced_testcase {
    /**
     * A closed ticker stays hidden until its messages change; closing can be switched off.
     */
    public function test_close(): void {
        global $PAGE;
        $this->resetAfterTest();
        $this->setUser($this->getDataGenerator()->create_user());
        $PAGE->set_url('/my/');
        $PAGE->set_pagelayout('mydashboard');
        set_config('tickerenabled', 1, 'local_lyra');
        set_config('tickerinternal', "Enrolment is open|/course/index.php\nMaintenance on Saturday", 'local_lyra');

        $context = ticker::context();
        $this->assertNotNull($context);
        $this->assertTrue($context['closable']);
        $this->assertSame(ticker::key(ticker::items()), $context['key']);
        $this->assertCount(2, $context['items']);

        // Closed on this device: no ticker.
        // phpcs:ignore moodle.Files.MoodleInternal.MoodleInternalGlobalState
        $_COOKIE[ticker::CLOSED_COOKIE] = $context['key'];
        $this->assertNull(ticker::context());

        // New messages: the ticker shows again.
        set_config('tickerinternal', "Enrolment is open|/course/index.php\nNew course catalogue", 'local_lyra');
        $this->assertNotNull(ticker::context());

        // Closing switched off by the site: the cookie is ignored and no button is shown.
        $_COOKIE[ticker::CLOSED_COOKIE] = ticker::key(ticker::items());
        set_config('tickerclose', 0, 'local_lyra');
        $context = ticker::context();
        $this->assertNotNull($context);
        $this->assertFalse($context['closable']);
        unset($_COOKIE[ticker::CLOSED_COOKIE]);
    }
}
