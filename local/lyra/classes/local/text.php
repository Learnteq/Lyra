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

namespace local_lyra\local;

/**
 * Plain text helpers for cards and teasers.
 *
 * @package    local_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class text {
    /**
     * Short plain text from formatted HTML, for course cards and teasers.
     *
     * Unlike html_to_text() it does not write Markdown: list items are joined with a middle dot
     * instead of "* " bullets, paragraphs and line breaks become spaces.
     *
     * @param string $html Formatted HTML (after format_text()).
     * @param int $length Maximum length in characters.
     * @return string Plain text, not escaped.
     */
    public static function excerpt(string $html, int $length): string {
        $html = preg_replace('~</li\s*>~i', ' · ', $html);
        $html = preg_replace('~<(br|/p|/div|/h[1-6]|/tr|/td|/th)\b[^>]*>~i', ' ', $html);
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace('/\s+/u', ' ', $text);
        $text = trim(preg_replace('/(\s*·\s*)+$/u', '', $text));
        $text = preg_replace('/(\s*·\s*){2,}/u', ' · ', $text);
        return shorten_text($text, $length);
    }
}
