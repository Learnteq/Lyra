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
 * English strings for local_lyra.
 *
 * @package    local_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['cachedef_pages'] = 'Published Lyra page documents';
$string['cachedef_sections'] = 'Rendered Lyra sections';
$string['copyof'] = 'Copy of {$a}';
$string['coursecount'] = '{$a} courses';
$string['deleteconfirm'] = 'Delete the page "{$a}" with all revisions? This cannot be undone.';
$string['deleted'] = 'Page deleted.';
$string['document'] = 'Page document (JSON)';
$string['draftsaved'] = 'Draft saved.';
$string['droppedtypes'] = 'Unknown section types were removed: {$a}';
$string['editpage'] = 'Edit page';
$string['editpageheading'] = 'Edit "{$a}"';
$string['editpagemeta'] = 'Page settings';
$string['experteditor_info'] = 'Expert editor: the page is stored as a JSON document. Every value is validated against the schema of its section type; unknown or invalid values fall back to defaults. The visual editor with drag and drop and live preview follows in the next version.';
$string['export'] = 'Export';
$string['frontpage_none'] = 'None (Moodle front page)';
$string['frontpageid'] = 'Front page';
$string['frontpageid_desc'] = 'Lyra page shown on the site home. Only published pages are shown.';
$string['frontpagemode'] = 'Front page mode';
$string['frontpagemode_above'] = 'Above the Moodle front page content';
$string['frontpagemode_desc'] = 'Replace hides the standard front page items (news, course list); they stay reachable through their own pages.';
$string['frontpagemode_replace'] = 'Replace the Moodle front page content';
$string['hero_searchplaceholder'] = 'What do you want to learn?';
$string['hidden'] = 'Hidden';
$string['imported'] = 'Page imported as draft.';
$string['importfile'] = 'JSON file';
$string['importjson'] = 'or paste JSON';
$string['importpage'] = 'Import page';
$string['invaliddocument'] = 'The document is not valid JSON with a "sections" list ({$a}).';
$string['invalidimport'] = 'This is not a Lyra page export.';
$string['invalidpreset'] = 'Unknown preset.';
$string['isfrontpage'] = 'Front page';
$string['lyra:design'] = 'Design Lyra pages (create pages, edit drafts)';
$string['lyra:managecustomhtml'] = 'Use the custom HTML section';
$string['lyra:publish'] = 'Publish, restore and delete Lyra pages';
$string['managepages'] = 'Pages';
$string['newpage'] = 'New page';
$string['nocourses_found'] = 'No courses to show yet.';
$string['nopages'] = 'There are no Lyra pages yet. Create one from a starter preset.';
$string['pagenotfound'] = 'This page does not exist or is not published.';
$string['pagetitle'] = 'Title';
$string['pagetype'] = 'Page type';
$string['pagetype_block'] = 'Block content';
$string['pagetype_category'] = 'Category page';
$string['pagetype_dashboard'] = 'Dashboard';
$string['pagetype_frontpage'] = 'Front page';
$string['pagetype_landing'] = 'Landing page';
$string['pagetype_login'] = 'Login page';
$string['pluginname'] = 'Lyra builder';
$string['preset_empty'] = 'Empty page';
$string['previewdraft'] = 'Preview draft';
$string['previewhidden'] = 'Hidden for you because of its visibility rules (shown in preview only)';
$string['previewnotice'] = 'Preview of the draft. Visitors see the published version.';
$string['privacy:metadata:local_lyra_page'] = 'Builder pages';
$string['privacy:metadata:local_lyra_page:timemodified'] = 'When the page settings were last changed';
$string['privacy:metadata:local_lyra_page:usermodified'] = 'The user who last changed the page settings';
$string['privacy:metadata:local_lyra_revision'] = 'Revisions of builder pages';
$string['privacy:metadata:local_lyra_revision:note'] = 'Note entered with the revision';
$string['privacy:metadata:local_lyra_revision:timemodified'] = 'When the revision was saved';
$string['privacy:metadata:local_lyra_revision:usercreated'] = 'The user who saved or published the revision';
$string['privacy:path'] = 'Lyra builder';
$string['publish'] = 'Publish';
$string['published'] = 'Page published.';
$string['requirelogin'] = 'Only for logged in users';
$string['restoreasdraft'] = 'Restore as draft';
$string['revision_created'] = 'Page created';
$string['revision_restored'] = 'Restored from {$a}';
$string['revisionnote'] = 'Note';
$string['revisions'] = 'Revisions';
$string['revisionsof'] = 'Revisions of "{$a}"';
$string['rolledback'] = 'The revision was restored as draft. Publish it to make it visible.';
$string['saveandpublish'] = 'Save and publish';
$string['savedraft'] = 'Save draft';
$string['section_categories'] = 'Category tiles';
$string['section_coursegrid'] = 'Course grid';
$string['section_cta'] = 'Call to action';
$string['section_faq'] = 'FAQ';
$string['section_features'] = 'Features';
$string['section_hero'] = 'Hero';
$string['section_richtext'] = 'Rich text';
$string['section_stats'] = 'Key figures';
$string['sectionreference'] = 'Available section types';
$string['seodescription'] = 'Meta description';
$string['seonoindex'] = 'Hide from search engines (noindex)';
$string['settings'] = 'Settings';
$string['slug'] = 'Address (slug)';
$string['slug_help'] = 'Part of the page address: /local/lyra/page.php?slug=... Lower case letters, digits and hyphens. Leave empty to derive it from the title.';
$string['slugrequired'] = 'Enter a title or slug.';
$string['slugtaken'] = 'The address "{$a}" is already used by another page.';
$string['startfrom'] = 'Start from';
$string['status_archived'] = 'Archived';
$string['status_draft'] = 'Draft';
$string['status_published'] = 'Published';
