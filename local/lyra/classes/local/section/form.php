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

use local_lyra\engagement\forms;

/**
 * Form (contact, registration, interest) with spam protection, consent and optional storage.
 *
 * @package    local_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class form extends base {
    /**
     * Section type.
     *
     * @return string
     */
    public static function get_type(): string {
        return 'form';
    }

    /**
     * Contains a personal token and messages, never cached.
     *
     * @return string
     */
    public function get_cache_scope(): string {
        return self::CACHE_NONE;
    }

    /**
     * Template context.
     *
     * @param \renderer_base $output Renderer.
     * @return array
     */
    public function export_for_template(\renderer_base $output): array {
        global $SESSION;
        $uid = $this->context->uid;
        $state = $SESSION->lyra_form[$uid] ?? null;
        unset($SESSION->lyra_form[$uid]);
        $values = $state['values'] ?? [];
        $errors = $state['errors'] ?? [];
        $fields = [];
        foreach ($this->settings['items'] as $index => $field) {
            $label = $this->text($field['label']);
            if ($label === '') {
                continue;
            }
            $id = $uid . '-f' . $index;
            $value = (string) ($values[$index] ?? '');
            $fields[] = [
                'id' => $id,
                'name' => 'f[' . $index . ']',
                'label' => $label,
                'type' => $field['type'],
                'inputtype' => in_array($field['type'], ['text', 'email', 'date', 'tel', 'number'], true) ? $field['type'] : '',
                'istextarea' => $field['type'] === 'textarea',
                'isselect' => $field['type'] === 'select',
                'ischeckbox' => $field['type'] === 'checkbox',
                'required' => (bool) $field['required'],
                'placeholder' => $this->text($field['placeholder']),
                'value' => $value,
                'checked' => $value !== '',
                'options' => array_map(
                    static fn($o) => ['value' => $o, 'label' => format_string($o), 'selected' => $o === $value],
                    forms::options($field)
                ),
                'autocomplete' => match ($field['type']) {
                    'email' => 'email',
                    'tel' => 'tel',
                    default => '',
                },
                'error' => $errors[$index] ?? '',
            ];
        }
        $needslogin = $this->settings['requirelogin'] && (!isloggedin() || isguestuser());
        $enabled = \local_lyra\engagement\config::enabled('forms') && !$this->context->preview && $this->context->pageid > 0;
        return $this->header_context() + [
            'uid' => $uid,
            'fields' => $fields,
            'hasfields' => !empty($fields),
            'action' => (new \core\url('/local/lyra/form.php'))->out(false),
            'pageid' => $this->context->pageid,
            'sesskey' => sesskey(),
            'token' => forms::token($uid),
            'submitlabel' => $this->text($this->settings['submitlabel']) ?: get_string('form_send', 'local_lyra'),
            'consent' => $this->text($this->settings['consent']),
            'consenterror' => $errors['consent'] ?? '',
            'success' => !empty($state['success']),
            'successmessage' => $this->text($this->settings['successmessage']) ?: get_string('form_thanks', 'local_lyra'),
            'failed' => !empty($state['failed']) ? $state['failed'] : '',
            'haserrors' => !empty($errors),
            'needslogin' => $needslogin,
            'loginurl' => get_login_url(),
            'disabled' => !$enabled,
            'previewnote' => $this->context->preview,
            'split' => $this->variant === 'split',
        ];
    }
}
