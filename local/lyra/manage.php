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
 * Manage Lyra pages: list, create, edit meta data, publish, duplicate, import, export, delete.
 *
 * @package    local_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_lyra\local\page_manager;

$action = optional_param('action', '', PARAM_ALPHA);
$id = optional_param('id', 0, PARAM_INT);

admin_externalpage_setup('local_lyra_pages');
$context = context_system::instance();
require_capability('local/lyra:design', $context);
$canpublish = has_capability('local/lyra:publish', $context);
$baseurl = new moodle_url('/local/lyra/manage.php');

switch ($action) {
    case 'publish':
        require_sesskey();
        require_capability('local/lyra:publish', $context);
        page_manager::publish($id);
        redirect($baseurl, get_string('published', 'local_lyra'), null, \core\output\notification::NOTIFY_SUCCESS);
        break;
    case 'duplicate':
        require_sesskey();
        $page = page_manager::get($id);
        $slug = $page->slug . '-copy';
        $i = 2;
        while (!page_manager::slug_available($slug)) {
            $slug = $page->slug . '-copy-' . $i++;
        }
        $newid = page_manager::duplicate($id, $slug, get_string('copyof', 'local_lyra', $page->title));
        redirect(new moodle_url($baseurl, ['action' => 'meta', 'id' => $newid]));
        break;
    case 'export':
        require_sesskey();
        $page = page_manager::get($id);
        require_once($CFG->libdir . '/filelib.php');
        send_file(page_manager::export($id), 'lyra-' . $page->slug . '.json', 0, 0, true, true, 'application/json');
        break;
    case 'delete':
        require_capability('local/lyra:publish', $context);
        $page = page_manager::get($id);
        if (optional_param('confirm', 0, PARAM_BOOL) && confirm_sesskey()) {
            page_manager::delete($id);
            redirect($baseurl, get_string('deleted', 'local_lyra'), null, \core\output\notification::NOTIFY_SUCCESS);
        }
        echo $OUTPUT->header();
        echo $OUTPUT->confirm(
            get_string('deleteconfirm', 'local_lyra', format_string($page->title)),
            new moodle_url($baseurl, ['action' => 'delete', 'id' => $id, 'confirm' => 1, 'sesskey' => sesskey()]),
            $baseurl
        );
        echo $OUTPUT->footer();
        die;
    case 'import':
        $form = new \local_lyra\form\import_form(new moodle_url($baseurl, ['action' => 'import']));
        if ($form->is_cancelled()) {
            redirect($baseurl);
        } else if ($data = $form->get_data()) {
            $json = $form->get_file_content('importfile') ?: (string) ($data->importjson ?? '');
            $newid = page_manager::import($json);
            redirect(new moodle_url($baseurl, ['action' => 'meta', 'id' => $newid]), get_string('imported', 'local_lyra'));
        }
        echo $OUTPUT->header();
        echo $OUTPUT->heading(get_string('importpage', 'local_lyra'));
        $form->display();
        echo $OUTPUT->footer();
        die;
    case 'new':
    case 'meta':
        $form = new \local_lyra\form\page_form(new moodle_url($baseurl, ['action' => $action, 'id' => $id]), ['id' => $id]);
        if ($id) {
            $page = page_manager::get($id);
            $seo = json_decode((string) $page->seo, true) ?: [];
            $form->set_data((array) $page + [
                'seodescription' => $seo['description'] ?? '',
                'seonoindex' => !empty($seo['noindex']),
            ]);
        }
        if ($form->is_cancelled()) {
            redirect($baseurl);
        } else if ($data = $form->get_data()) {
            $data->slug = $data->slug !== '' ? $data->slug : $data->title;
            $data->seo = ['description' => $data->seodescription, 'noindex' => $data->seonoindex];
            if ($id) {
                page_manager::update($id, $data);
            } else if (!empty($data->preset)) {
                $id = \local_lyra\local\presets::create_page($data->preset, $data->slug, $data->title);
                page_manager::update($id, $data);
            } else {
                $id = page_manager::create($data);
            }
            redirect(new moodle_url('/local/lyra/edit.php', ['id' => $id]));
        }
        echo $OUTPUT->header();
        echo $OUTPUT->heading(get_string($id ? 'editpagemeta' : 'newpage', 'local_lyra'));
        $form->display();
        echo $OUTPUT->footer();
        die;
}

// List of pages.
$frontpageids = \local_lyra\api::frontpage_ids();
$rows = [];
foreach (page_manager::get_all() as $page) {
    $view = new moodle_url('/local/lyra/page.php', ['slug' => $page->slug]);
    $actions = [
        ['url' => new moodle_url('/local/lyra/edit.php', ['id' => $page->id]), 'label' => get_string('edit')],
        ['url' => new moodle_url($baseurl, ['action' => 'meta', 'id' => $page->id]), 'label' => get_string('settings')],
        ['url' => new moodle_url('/local/lyra/revisions.php', ['id' => $page->id]),
            'label' => get_string('revisions', 'local_lyra')],
        ['url' => new moodle_url($baseurl, ['action' => 'duplicate', 'id' => $page->id, 'sesskey' => sesskey()]),
            'label' => get_string('duplicate')],
        ['url' => new moodle_url($baseurl, ['action' => 'export', 'id' => $page->id, 'sesskey' => sesskey()]),
            'label' => get_string('export', 'local_lyra')],
    ];
    if (
        has_capability('local/lyra:viewsubmissions', context::instance_by_id($page->contextid))
            && \local_lyra\engagement\forms::sections((int) $page->id)
    ) {
        $actions[] = ['url' => new moodle_url('/local/lyra/submissions.php', ['id' => $page->id]),
            'label' => get_string('submissions', 'local_lyra')];
    }
    if ($canpublish) {
        array_splice($actions, 1, 0, [['url' => new moodle_url($baseurl, ['action' => 'publish', 'id' => $page->id,
            'sesskey' => sesskey()]), 'label' => get_string('publish', 'local_lyra')]]);
        $actions[] = ['url' => new moodle_url($baseurl, ['action' => 'delete', 'id' => $page->id]),
            'label' => get_string('delete')];
    }
    $rows[] = [
        'title' => format_string($page->title),
        'slug' => $page->slug,
        'viewurl' => $view->out(false),
        'type' => get_string('pagetype_' . $page->pagetype, 'local_lyra'),
        'published' => !empty($page->publishedrevid),
        'visible' => (bool) $page->visible,
        'isfrontpage' => in_array((int) $page->id, $frontpageids, true),
        'modified' => userdate($page->timemodified, get_string('strftimedatetimeshort', 'langconfig')),
        // The first action (edit) is a button; the others sit in a menu, delete last and marked.
        'primaryaction' => ['url' => $actions[0]['url']->out(false), 'label' => $actions[0]['label']],
        'moreactions' => array_map(static fn($a) => [
            'url' => $a['url']->out(false),
            'label' => $a['label'],
            'danger' => $a['label'] === get_string('delete'),
        ], array_slice($actions, 1)),
        'actionslabel' => get_string('actionsfor', 'core', format_string($page->title)),
    ];
}

echo $OUTPUT->header();
// Moodle 5.2 and later: new sites start with the Home page switched off; a Lyra front page would never show.
if ($frontpageids && (int) ($CFG->branch ?? 0) >= 502 && empty($CFG->enablemyhome)) {
    echo $OUTPUT->notification(get_string(
        'frontpage_homedisabled',
        'local_lyra',
        (new moodle_url('/admin/settings.php', ['section' => 'navigation']))->out(false)
    ), 'warning');
}
echo $OUTPUT->render_from_template('local_lyra/manage', [
    'pages' => $rows,
    'haspages' => !empty($rows),
    'newurl' => (new moodle_url($baseurl, ['action' => 'new']))->out(false),
    'importurl' => (new moodle_url($baseurl, ['action' => 'import']))->out(false),
    'settingsurl' => (new moodle_url('/admin/settings.php', ['section' => 'local_lyra_settings']))->out(false),
]);
echo $OUTPUT->footer();
