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
 * Media library of the builder: images uploaded in the visual editor, stored in the system
 * context (file area "media") and served publicly, so they also work on public landing pages.
 *
 * @package    local_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class media {
    /** @var int Maximum file size in bytes. */
    public const MAXBYTES = 3 * 1024 * 1024;

    /** @var string[] Accepted image types and the extension their files get. */
    public const MIMETYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif',
        'image/svg+xml' => 'svg'];

    /**
     * Store an image.
     *
     * @param string $filename File name.
     * @param string $base64 Base64 content.
     * @return array ['url', 'previewurl', 'filename']
     */
    public static function store(string $filename, string $base64): array {
        $data = base64_decode($base64, true);
        if ($data === false || $data === '' || strlen($data) > self::MAXBYTES) {
            throw new \moodle_exception('mediainvalid', 'local_lyra');
        }
        $filename = clean_filename($filename) ?: 'image';
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->buffer($data);
        $issvgfile = str_ends_with(strtolower($filename), '.svg');
        if ($mime === 'image/svg' || ($issvgfile && in_array($mime, ['text/xml', 'text/plain', 'application/xml'], true))) {
            $mime = 'image/svg+xml';
        }
        if (!isset(self::MIMETYPES[$mime])) {
            throw new \moodle_exception('mediainvalid', 'local_lyra');
        }
        if ($mime === 'image/svg+xml') {
            // SVG may contain scripts: only plain drawings are accepted.
            // Elements may carry a namespace prefix, and attribute values may be written as character references.
            $pattern = '/<([\w.-]+:)?(script|foreignObject|iframe)|on[a-z]+\s*=|javascript:|<!ENTITY/i';
            if (preg_match($pattern, $data) || preg_match($pattern, html_entity_decode($data, ENT_QUOTES | ENT_XML1, 'UTF-8'))) {
                throw new \moodle_exception('mediainvalid', 'local_lyra');
            }
        }
        $fs = get_file_storage();
        $context = \context_system::instance();
        $base = pathinfo($filename, PATHINFO_FILENAME);
        // Never the extension of the upload: Moodle serves a file by its name, so "page.html" would be a web page.
        $ext = self::MIMETYPES[$mime];
        $name = $base . '.' . $ext;
        $i = 1;
        while ($fs->file_exists($context->id, 'local_lyra', 'media', 0, '/', $name)) {
            $name = $base . '-' . (++$i) . '.' . $ext;
        }
        $file = $fs->create_file_from_string(['contextid' => $context->id, 'component' => 'local_lyra', 'filearea' => 'media',
            'itemid' => 0, 'filepath' => '/', 'filename' => $name], $data);
        return self::export($file);
    }

    /**
     * All images, newest first.
     *
     * @return array[]
     */
    public static function list(): array {
        $files = get_file_storage()->get_area_files(
            \context_system::instance()->id,
            'local_lyra',
            'media',
            0,
            'timecreated DESC',
            false
        );
        return array_values(array_map([self::class, 'export'], $files));
    }

    /**
     * Export one file.
     *
     * @param \stored_file $file File.
     * @return array
     */
    public static function export(\stored_file $file): array {
        $url = \moodle_url::make_pluginfile_url($file->get_contextid(), 'local_lyra', 'media', 0, '/', $file->get_filename());
        $path = '/pluginfile.php/' . $file->get_contextid() . '/local_lyra/media/0/' . rawurlencode($file->get_filename());
        return ['url' => $path, 'previewurl' => $url->out(false), 'filename' => $file->get_filename()];
    }
}
