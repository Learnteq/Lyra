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
 * Information about where and how a section is rendered.
 *
 * @package    local_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class render_context {
    /**
     * Constructor.
     *
     * @param \context $context Moodle context of the page.
     * @param int $revisionid Revision id (0 = unsaved preview, never cached).
     * @param string $uid Section uid.
     * @param bool $firstheading Whether this section carries the page's h1.
     * @param bool $preview Whether the page is rendered as preview (no cache, hidden sections marked).
     * @param string $region Where the page is rendered: page, frontpage, block.
     * @param int $pageid Lyra page id (0 when unknown).
     */
    public function __construct(
        /** @var \context Moodle context */
        public readonly \context $context,
        /** @var int Revision id */
        public readonly int $revisionid = 0,
        /** @var string Section uid */
        public readonly string $uid = '',
        /** @var bool First heading on the page */
        public readonly bool $firstheading = false,
        /** @var bool Preview mode */
        public readonly bool $preview = false,
        /** @var string Region */
        public readonly string $region = 'page',
        /** @var int Lyra page id */
        public readonly int $pageid = 0,
    ) {
    }

    /**
     * Copy with other section specific values.
     *
     * @param string $uid Section uid.
     * @param bool $firstheading First heading.
     * @return self
     */
    public function for_section(string $uid, bool $firstheading): self {
        return new self($this->context, $this->revisionid, $uid, $firstheading, $this->preview, $this->region, $this->pageid);
    }
}
