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
 * German strings for local_lyra.
 *
 * @package    local_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['cachedef_pages'] = 'Veröffentlichte Lyra-Seitendokumente';
$string['cachedef_sections'] = 'Gerenderte Lyra-Sections';
$string['copyof'] = 'Kopie von {$a}';
$string['coursecount'] = '{$a} Kurse';
$string['deleteconfirm'] = 'Die Seite "{$a}" mit allen Revisionen löschen? Das kann nicht rückgängig gemacht werden.';
$string['deleted'] = 'Seite gelöscht.';
$string['document'] = 'Seitendokument (JSON)';
$string['draftsaved'] = 'Entwurf gespeichert.';
$string['droppedtypes'] = 'Unbekannte Section-Typen wurden entfernt: {$a}';
$string['editpage'] = 'Seite bearbeiten';
$string['editpageheading'] = '"{$a}" bearbeiten';
$string['editpagemeta'] = 'Seiteneinstellungen';
$string['experteditor_info'] = 'Experten-Editor: Die Seite wird als JSON-Dokument gespeichert. Jeder Wert wird gegen das Schema seines Section-Typs geprüft; unbekannte oder ungültige Werte fallen auf Standardwerte zurück. Der visuelle Editor mit Drag and Drop und Live-Vorschau folgt in der nächsten Version.';
$string['export'] = 'Exportieren';
$string['frontpage_none'] = 'Keine (Moodle-Startseite)';
$string['frontpageid'] = 'Startseite';
$string['frontpageid_desc'] = 'Lyra-Seite, die auf der Startseite der Website angezeigt wird. Es werden nur veröffentlichte Seiten gezeigt.';
$string['frontpagemode'] = 'Modus der Startseite';
$string['frontpagemode_above'] = 'Über den Inhalten der Moodle-Startseite';
$string['frontpagemode_desc'] = 'Ersetzen blendet die Standardelemente der Startseite (Neuigkeiten, Kursliste) aus; sie bleiben über ihre eigenen Seiten erreichbar.';
$string['frontpagemode_replace'] = 'Inhalte der Moodle-Startseite ersetzen';
$string['hero_searchplaceholder'] = 'Was möchten Sie lernen?';
$string['hidden'] = 'Verborgen';
$string['imported'] = 'Seite als Entwurf importiert.';
$string['importfile'] = 'JSON-Datei';
$string['importjson'] = 'oder JSON einfügen';
$string['importpage'] = 'Seite importieren';
$string['invaliddocument'] = 'Das Dokument ist kein gültiges JSON mit einer Liste "sections" ({$a}).';
$string['invalidimport'] = 'Dies ist kein Lyra-Seitenexport.';
$string['invalidpreset'] = 'Unbekannte Vorlage.';
$string['isfrontpage'] = 'Startseite';
$string['lyra:design'] = 'Lyra-Seiten gestalten (Seiten anlegen, Entwürfe bearbeiten)';
$string['lyra:managecustomhtml'] = 'Section "Eigenes HTML" verwenden';
$string['lyra:publish'] = 'Lyra-Seiten veröffentlichen, wiederherstellen und löschen';
$string['managepages'] = 'Seiten';
$string['newpage'] = 'Neue Seite';
$string['nocourses_found'] = 'Noch keine Kurse vorhanden.';
$string['nopages'] = 'Es gibt noch keine Lyra-Seiten. Legen Sie eine aus einer Startvorlage an.';
$string['pagenotfound'] = 'Diese Seite existiert nicht oder ist nicht veröffentlicht.';
$string['pagetitle'] = 'Titel';
$string['pagetype'] = 'Seitentyp';
$string['pagetype_block'] = 'Blockinhalt';
$string['pagetype_category'] = 'Kategorieseite';
$string['pagetype_dashboard'] = 'Dashboard';
$string['pagetype_frontpage'] = 'Startseite';
$string['pagetype_landing'] = 'Landingpage';
$string['pagetype_login'] = 'Anmeldeseite';
$string['pluginname'] = 'Lyra Builder';
$string['preset_empty'] = 'Leere Seite';
$string['previewdraft'] = 'Entwurf ansehen';
$string['previewhidden'] = 'Für Sie aufgrund der Sichtbarkeitsregeln verborgen (nur in der Vorschau sichtbar)';
$string['previewnotice'] = 'Vorschau des Entwurfs. Besucher:innen sehen die veröffentlichte Fassung.';
$string['privacy:metadata:local_lyra_page'] = 'Builder-Seiten';
$string['privacy:metadata:local_lyra_page:timemodified'] = 'Wann die Seiteneinstellungen zuletzt geändert wurden';
$string['privacy:metadata:local_lyra_page:usermodified'] = 'Die Person, die die Seiteneinstellungen zuletzt geändert hat';
$string['privacy:metadata:local_lyra_revision'] = 'Revisionen von Builder-Seiten';
$string['privacy:metadata:local_lyra_revision:note'] = 'Notiz zur Revision';
$string['privacy:metadata:local_lyra_revision:timemodified'] = 'Wann die Revision gespeichert wurde';
$string['privacy:metadata:local_lyra_revision:usercreated'] = 'Die Person, die die Revision gespeichert oder veröffentlicht hat';
$string['privacy:path'] = 'Lyra Builder';
$string['publish'] = 'Veröffentlichen';
$string['published'] = 'Seite veröffentlicht.';
$string['requirelogin'] = 'Nur für angemeldete Personen';
$string['restoreasdraft'] = 'Als Entwurf wiederherstellen';
$string['revision_created'] = 'Seite angelegt';
$string['revision_restored'] = 'Wiederhergestellt aus {$a}';
$string['revisionnote'] = 'Notiz';
$string['revisions'] = 'Revisionen';
$string['revisionsof'] = 'Revisionen von "{$a}"';
$string['rolledback'] = 'Die Revision wurde als Entwurf wiederhergestellt. Veröffentlichen Sie sie, um sie sichtbar zu machen.';
$string['saveandpublish'] = 'Speichern und veröffentlichen';
$string['savedraft'] = 'Entwurf speichern';
$string['section_categories'] = 'Kategorie-Kacheln';
$string['section_coursegrid'] = 'Kurs-Grid';
$string['section_cta'] = 'Call to Action';
$string['section_faq'] = 'FAQ';
$string['section_features'] = 'Vorteile';
$string['section_hero'] = 'Hero';
$string['section_richtext'] = 'Text';
$string['section_stats'] = 'Kennzahlen';
$string['sectionreference'] = 'Verfügbare Section-Typen';
$string['seodescription'] = 'Meta-Beschreibung';
$string['seonoindex'] = 'Vor Suchmaschinen verbergen (noindex)';
$string['settings'] = 'Einstellungen';
$string['slug'] = 'Adresse (Slug)';
$string['slug_help'] = 'Teil der Seitenadresse: /local/lyra/page.php?slug=... Kleinbuchstaben, Ziffern und Bindestriche. Leer lassen, um ihn aus dem Titel abzuleiten.';
$string['slugrequired'] = 'Geben Sie einen Titel oder Slug ein.';
$string['slugtaken'] = 'Die Adresse "{$a}" wird bereits von einer anderen Seite verwendet.';
$string['startfrom'] = 'Beginnen mit';
$string['status_archived'] = 'Archiviert';
$string['status_draft'] = 'Entwurf';
$string['status_published'] = 'Veröffentlicht';
