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
 * Create a page from a starter preset, publish it and optionally use it as front page.
 *
 * Usage: php local/lyra/cli/demo.php --preset=learnteq-startseite [--frontpage]
 *
 * @package    local_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/clilib.php');

[$options, $unrecognised] = cli_get_params(
    ['preset' => '', 'frontpage' => false, 'list' => false, 'help' => false],
    ['p' => 'preset', 'f' => 'frontpage', 'l' => 'list', 'h' => 'help']
);
if ($options['help'] || (!$options['preset'] && !$options['list'])) {
    cli_writeln("Create a Lyra page from a preset.\n\n--preset=NAME  preset file name\n"
        . "--frontpage    use as site home\n--list         list presets");
    exit(0);
}
\core\session\manager::set_user(get_admin());
if ($options['list']) {
    foreach (\local_lyra\local\presets::get_all() as $name => $preset) {
        cli_writeln($name . ': ' . $preset['title']);
    }
    exit(0);
}
$pageid = \local_lyra\local\presets::create_page($options['preset']);
\local_lyra\local\page_manager::publish($pageid, 'Demo');
if ($options['frontpage']) {
    set_config('frontpageid', $pageid, 'local_lyra');
}
$page = \local_lyra\local\page_manager::get($pageid);
cli_writeln("Created and published page {$pageid}: /local/lyra/page.php?slug={$page->slug}");
