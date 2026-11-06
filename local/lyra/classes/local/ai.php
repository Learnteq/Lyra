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
 * AI writing assistant of the visual editor. Uses only the Moodle AI subsystem (core_ai): the
 * provider, its data processing agreement, rate limits and the AI policy acceptance are managed
 * by the site in Site administration > General > AI. Lyra never talks to an AI service itself.
 *
 * @package    local_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class ai {
    /** @var string[] Ready made instructions. */
    public const PRESETS = ['write', 'improve', 'shorter', 'simpler', 'inviting', 'translate'];

    /**
     * Whether the assistant can be offered to the current user.
     *
     * @return bool
     */
    public static function available(): bool {
        if (!\local_lyra\engagement\config::enabled('aiassist') || !class_exists(\core_ai\manager::class)) {
            return false;
        }
        if (!has_capability('local/lyra:useaiassist', \context_system::instance())) {
            return false;
        }
        return \core\di::get(\core_ai\manager::class)->is_action_available(\core_ai\aiactions\generate_text::class);
    }

    /**
     * Build the prompt.
     *
     * @param string $preset One of PRESETS or 'custom'.
     * @param string $instruction Own instruction.
     * @param string $current Current text of the field.
     * @param string $field Field label.
     * @param string $section Section type name.
     * @param bool $html Answer as simple HTML.
     * @param string $pagetitle Page title for context.
     * @return string
     */
    public static function prompt(
        string $preset,
        string $instruction,
        string $current,
        string $field,
        string $section,
        bool $html,
        string $pagetitle
    ): string {
        $language = get_string_manager()->get_list_of_languages()[current_language()] ?? current_language();
        $task = in_array($preset, self::PRESETS, true) ? get_string('ai_task_' . $preset, 'local_lyra') : '';
        $lines = [
            'You write short, clear and friendly copy for the website of an online learning platform.',
            'Page: ' . $pagetitle,
            'Section: ' . $section,
            'Field: ' . $field,
            'Language of the answer: ' . ($preset === 'translate' ? 'the language named in the task' : $language),
            'Task: ' . trim($task . ' ' . $instruction),
        ];
        if (trim($current) !== '') {
            $lines[] = 'Current text: """' . \core_text::substr(trim($current), 0, 4000) . '"""';
        }
        $lines[] = $html
            ? 'Answer with simple HTML only (p, strong, em, ul, li). No headings, no scripts, no explanations.'
            : 'Answer with plain text only, without quotes, markdown or explanations.';
        return implode("\n", $lines);
    }

    /**
     * Generate text.
     *
     * @param string $prompt Prompt.
     * @param bool $html Clean as HTML.
     * @return string
     */
    public static function generate(string $prompt, bool $html): string {
        global $USER;
        $action = new \core_ai\aiactions\generate_text(\context_system::instance()->id, (int) $USER->id, $prompt);
        $response = \core\di::get(\core_ai\manager::class)->process_action($action);
        if (!$response->get_success()) {
            throw new \moodle_exception('ai_failed', 'local_lyra', '', $response->get_errormessage());
        }
        $text = trim((string) ($response->get_response_data()['generatedcontent'] ?? ''));
        // Remove code fences that some models add around the answer.
        $fence = str_repeat(chr(96), 3);
        $text = preg_replace('/^' . $fence . '[a-z]*\s*|\s*' . $fence . '$/i', '', $text);
        return $html ? clean_text($text, FORMAT_HTML) : trim(strip_tags($text), " \t\n\r\0\x0B\"'");
    }
}
