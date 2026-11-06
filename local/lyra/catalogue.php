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
 * Course catalogue with search, filters and sorting. Works without JavaScript (GET form).
 *
 * @package    local_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// The catalogue is public when the site allows it; require_login() is called below when needed.
// phpcs:ignore moodle.Files.RequireLogin.Missing
require(__DIR__ . '/../../config.php');

use local_lyra\engagement\catalogue;

if (!empty($CFG->forcelogin)) {
    require_login(null, true);
}
if (!catalogue::enabled()) {
    throw new moodle_exception('featuredisabled', 'local_lyra');
}
$filters = [
    'q' => optional_param('q', '', PARAM_TEXT),
    'category' => optional_param('category', 0, PARAM_INT),
    'access' => optional_param('access', '', PARAM_ALPHA),
    'sort' => optional_param('sort', '', PARAM_ALPHA),
];
foreach (catalogue::fields() as $shortname => $field) {
    $filters['field_' . $shortname] = optional_param('field_' . $shortname, '', PARAM_RAW_TRIMMED);
}
$page = optional_param('page', 0, PARAM_INT);
$perpage = max(6, min(60, (int) \local_lyra\engagement\config::get('catalogueperpage', 12)));

$url = new moodle_url('/local/lyra/catalogue.php', array_filter($filters, static fn($v) => $v !== '' && $v !== 0));
$PAGE->set_url($url);
$PAGE->set_context(context_system::instance());
$PAGE->set_pagelayout('standard');
$PAGE->set_pagetype('local-lyra-catalogue');
$title = format_string((string) \local_lyra\engagement\config::get('cataloguetitle', get_string('catalogue', 'local_lyra')));
$PAGE->set_title($title);
$PAGE->set_heading($title);
$PAGE->navbar->add($title, new moodle_url('/local/lyra/catalogue.php'));
\local_lyra\api::set_meta_description(get_string(
    'catalogue_metadescription',
    'local_lyra',
    format_string($SITE->fullname, true, ['context' => context_system::instance()])
));

$courses = catalogue::search($filters);
$total = count($courses);
$corerenderer = $PAGE->get_renderer('core');
$cards = array_map(static fn($c) => catalogue::card($c, $corerenderer), array_slice($courses, $page * $perpage, $perpage));

$categories = [['value' => 0, 'label' => get_string('catalogue_allcategories', 'local_lyra'), 'selected' => !$filters['category']]];
foreach (core_course_category::make_categories_list() as $id => $name) {
    $categories[] = ['value' => $id, 'label' => $name, 'selected' => (int) $filters['category'] === (int) $id];
}
$option = static fn(array $values, string $prefix, string $current) => array_map(static fn($v) => [
    'value' => $v, 'label' => get_string($prefix . ($v === '' ? 'all' : $v), 'local_lyra'), 'selected' => $v === $current,
], $values);
$fieldfilters = [];
foreach (catalogue::fields() as $shortname => $field) {
    if ($field->get('type') !== 'select') {
        continue;
    }
    $options = [['value' => '', 'label' => get_string('catalogue_any', 'local_lyra'),
        'selected' => $filters['field_' . $shortname] === '']];
    foreach ($field->get_options() as $key => $label) {
        if ($key === 0 || $label === '') {
            continue;
        }
        $options[] = ['value' => (string) $key, 'label' => format_string($label),
            'selected' => $filters['field_' . $shortname] === (string) $key];
    }
    $fieldfilters[] = ['name' => 'field_' . $shortname, 'label' => $field->get_formatted_name(), 'options' => $options];
}

$active = count(array_filter($filters, static fn($v, $k) => $k !== 'sort' && $v !== '' && $v !== 0, ARRAY_FILTER_USE_BOTH));
echo $OUTPUT->header();
echo $OUTPUT->render_from_template('local_lyra/catalogue', [
    'actionurl' => (new moodle_url('/local/lyra/catalogue.php'))->out(false),
    'q' => $filters['q'],
    'categories' => $categories,
    'access' => $option(catalogue::ACCESS, 'catalogue_access_', $filters['access']),
    'sorts' => $option(catalogue::SORTS, 'catalogue_sort_', $filters['sort'] ?: ($filters['q'] !== '' ? 'relevance' : 'newest')),
    'fieldfilters' => $fieldfilters,
    'courses' => $cards,
    'hascourses' => !empty($cards),
    'total' => $total,
    'hasfilters' => $active > 0,
    'reseturl' => (new moodle_url('/local/lyra/catalogue.php'))->out(false),
    'paging' => $OUTPUT->paging_bar($total, $page, $perpage, $url),
]);
echo $OUTPUT->footer();
