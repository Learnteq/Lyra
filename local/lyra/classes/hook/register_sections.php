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

namespace local_lyra\hook;

/**
 * Hook that lets plugins register additional Lyra section types.
 *
 * Example listener (db/hooks.php of your plugin):
 *
 *     $callbacks = [[
 *         'hook' => \local_lyra\hook\register_sections::class,
 *         'callback' => [\local_myplugin\hook_listener::class, 'register_sections'],
 *     ]];
 *
 * and in the listener: $hook->add(\local_myplugin\lyra\section\pricing::class);
 *
 * @package    local_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\core\attribute\label('Allows plugins to register additional section types for the Lyra page builder.')]
#[\core\attribute\tags('local_lyra')]
final class register_sections {
    /** @var string[] Registered class names. */
    private array $classes = [];

    /**
     * Register a section class.
     *
     * @param string $classname Class extending \local_lyra\local\section\base.
     */
    public function add(string $classname): void {
        if (!is_subclass_of($classname, \local_lyra\local\section\base::class)) {
            debugging("Lyra section {$classname} must extend \\local_lyra\\local\\section\\base", DEBUG_DEVELOPER);
            return;
        }
        $this->classes[] = $classname;
    }

    /**
     * Registered classes.
     *
     * @return string[]
     */
    public function get_classes(): array {
        return $this->classes;
    }
}
