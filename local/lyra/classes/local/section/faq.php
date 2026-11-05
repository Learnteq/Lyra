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

namespace local_lyra\local\section;

/**
 * Frequently asked questions as native disclosure widgets, with optional schema.org FAQPage data.
 *
 * @package    local_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class faq extends base {
    /**
     * Section type.
     *
     * @return string
     */
    public static function get_type(): string {
        return 'faq';
    }

    /**
     * Template context.
     *
     * @param \renderer_base $output Renderer.
     * @return array
     */
    public function export_for_template(\renderer_base $output): array {
        $items = [];
        $jsonld = ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => []];
        foreach ($this->settings['items'] as $index => $item) {
            if ($item['question'] === '') {
                continue;
            }
            $answer = $this->html($item['answer']);
            $question = $this->text($item['question']);
            $items[] = ['question' => $question, 'answer' => $answer, 'id' => $this->context->uid . '-q' . $index];
            $jsonld['mainEntity'][] = [
                '@type' => 'Question',
                'name' => html_entity_decode($question, ENT_QUOTES),
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => trim(html_to_text($answer, 0, false))],
            ];
        }
        $structured = $this->settings['structureddata'] && $items
            ? json_encode($jsonld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) : '';
        return $this->header_context() + [
            'items' => $items,
            'jsonld' => $structured,
        ];
    }
}
