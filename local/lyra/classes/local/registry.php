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

use local_lyra\local\section\base;

/**
 * Registry of section types (built in plus those registered through the hook).
 *
 * @package    local_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class registry {
    /** @var string[] Built in section classes. */
    public const BUILTIN = [
        section\hero::class,
        section\richtext::class,
        section\features::class,
        section\coursegrid::class,
        section\categories::class,
        section\stats::class,
        section\cta::class,
        section\faq::class,
        section\events::class,
        section\mediatext::class,
        section\testimonials::class,
        section\logos::class,
        section\steps::class,
        section\team::class,
        section\pricing::class,
        section\video::class,
        section\tabs::class,
        section\countdown::class,
        section\customhtml::class,
        section\divider::class,
        section\form::class,
    ];

    /** @var array<string, string>|null type => class */
    private static ?array $types = null;

    /**
     * All section types.
     *
     * @return array<string, string> type => class name
     */
    public static function get_types(): array {
        if (self::$types === null) {
            $classes = self::BUILTIN;
            $hook = new \local_lyra\hook\register_sections();
            \core\di::get(\core\hook\manager::class)->dispatch($hook);
            $classes = array_merge($classes, $hook->get_classes());
            self::$types = [];
            foreach ($classes as $class) {
                $type = $class::get_type();
                if (preg_match('/^[a-z][a-z0-9]{1,30}$/', $type) && !isset(self::$types[$type])) {
                    self::$types[$type] = $class;
                }
            }
        }
        return self::$types;
    }

    /**
     * Class for a type.
     *
     * @param string $type Section type.
     * @return string|null Class name or null.
     */
    public static function get_class(string $type): ?string {
        return self::get_types()[$type] ?? null;
    }

    /**
     * Reset (tests).
     */
    public static function reset(): void {
        self::$types = null;
    }
}
