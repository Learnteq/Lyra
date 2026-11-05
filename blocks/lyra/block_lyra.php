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
 * Block that renders a Lyra page or upcoming events in any block region (dashboard, course, category, site home).
 *
 * @package    block_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class block_lyra extends block_base {
    /**
     * Init.
     */
    public function init() {
        $this->title = get_string('pluginname', 'block_lyra');
    }

    /**
     * Title from the configuration (empty = no header).
     */
    public function specialization() {
        $this->title = isset($this->config->title) ? format_string(
            $this->config->title,
            true,
            ['context' => $this->context]
        ) : get_string('pluginname', 'block_lyra');
    }

    /**
     * Hide the header when the title is empty.
     *
     * @return bool
     */
    public function hide_header() {
        return isset($this->config->title) && trim($this->config->title) === '';
    }

    /**
     * Allowed everywhere.
     *
     * @return array
     */
    public function applicable_formats() {
        return ['all' => true];
    }

    /**
     * Several instances per page are allowed.
     *
     * @return bool
     */
    public function instance_allow_multiple() {
        return true;
    }

    /**
     * No global settings.
     *
     * @return bool
     */
    public function has_config() {
        return false;
    }

    /**
     * Content: the published Lyra page or the upcoming events selected in the configuration.
     *
     * @return stdClass
     */
    public function get_content() {
        if ($this->content !== null) {
            return $this->content;
        }
        $this->content = (object) ['text' => '', 'footer' => ''];
        if (!class_exists('\local_lyra\api')) {
            return $this->content;
        }
        if (($this->config->content ?? 'page') === 'events') {
            $html = \local_lyra\api::events_html(
                (string) ($this->config->eventscope ?? 'auto'),
                (int) ($this->config->eventlimit ?? 4),
                (int) $this->page->course->id
            );
            if ($html !== '') {
                $this->content->text = html_writer::div($html, 'block-lyra-content block-lyra-events');
            }
        } else {
            $pageid = (int) ($this->config->pageid ?? 0);
            if ($pageid) {
                $html = \local_lyra\api::render_page($pageid, 'block');
                if ($html !== '') {
                    $this->content->text = html_writer::div($html, 'block-lyra-content');
                }
            }
        }
        if ($this->content->text === '' && $this->page->user_is_editing()) {
            $this->content->text = html_writer::div(get_string('notconfigured', 'block_lyra'), 'text-body-secondary');
        }
        return $this->content;
    }
}
