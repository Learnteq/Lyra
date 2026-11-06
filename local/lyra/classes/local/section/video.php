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
 * Video with two click privacy for external platforms: nothing is loaded from the platform before the visitor agrees.
 *
 * @package    local_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class video extends base {
    /**
     * Section type.
     *
     * @return string
     */
    public static function get_type(): string {
        return 'video';
    }

    /**
     * Template context.
     *
     * @param \renderer_base $output Renderer.
     * @return array
     */
    public function export_for_template(\renderer_base $output): array {
        $provider = $this->settings['provider'];
        $id = trim($this->settings['videoid']);
        $embed = '';
        if ($provider === 'youtube' && preg_match('/^[A-Za-z0-9_-]{6,20}$/', $id)) {
            $embed = 'https://www.youtube-nocookie.com/embed/' . $id . '?autoplay=1&rel=0';
        } else if ($provider === 'vimeo' && preg_match('/^[0-9]{4,15}$/', $id)) {
            $embed = 'https://player.vimeo.com/video/' . $id . '?autoplay=1&dnt=1';
        }
        $file = $provider === 'file' ? $this->url(\local_lyra\local\schema::clean_url($id) ?? '') : '';
        $title = $this->text($this->settings['title']) ?: get_string('video_defaulttitle', 'local_lyra');
        return $this->header_context() + [
            'embed' => $embed,
            'file' => $file,
            'hasvideo' => $embed !== '' || $file !== '',
            'title' => $title,
            'poster' => $this->url($this->settings['poster']),
            'platform' => $provider === 'vimeo' ? 'Vimeo' : 'YouTube',
            'transcript' => $this->html($this->settings['transcript']),
            'uid' => $this->context->uid,
        ];
    }

    /**
     * Interactive behaviour of the section.
     *
     * @return string[]
     */
    public function get_amd_modules(): array {
        return ['local_lyra/video'];
    }
}
