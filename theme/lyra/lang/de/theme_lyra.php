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
 * German strings for theme_lyra.
 *
 * @package    theme_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['basefontsize'] = 'Grundschriftgröße';
$string['basefontsize_desc'] = 'Größe des Fließtexts auf breiten Bildschirmen. Auf kleinen Bildschirmen wird sie leicht reduziert, Überschriften skalieren fließend.';
$string['bodyfont'] = 'Textschrift';
$string['bodyfont_desc'] = 'Schrift für Fließtext, Navigation und Formulare. "Lyra Text" ist eine besonders gut lesbare Schrift, die mit dem Theme ausgeliefert wird.';
$string['brandintro'] = 'Lyra trennt Gestaltungsentscheidungen (Tokens) von der Struktur. Änderungen in den Tabs Marke, Farben und Layout wirken sofort, ohne Caches zu leeren.';
$string['builderinfo_installed'] = 'Der Page Builder ist installiert. Seine Einstellungen finden Sie unter Website-Administration > Plugins > Lokale Plugins > Lyra Builder.';
$string['builderinfo_missing'] = 'Der Page Builder (local_lyra) ist nicht installiert. Das Theme funktioniert ohne ihn vollständig; installieren Sie ihn, um Landingpages, Startseite und Dashboard visuell zu gestalten.';
$string['catalogueinfo_installed'] = 'Der Kurskatalog wird vom Lyra Builder bereitgestellt. Filter und Kartenlayouts konfigurieren Sie in dessen Einstellungen.';
$string['catalogueinfo_missing'] = 'Der filterbare Kurskatalog ist Teil des Page Builders (local_lyra), der nicht installiert ist. Die Moodle-Standardkursliste wird vom Theme gestaltet.';
$string['choosereadme'] = 'Lyra by Learnteq ist ein ruhiges, editoriales und barrierefreies Theme auf Basis von Boost. Es bietet Design Tokens, fünf Skins, je drei Header- und Login-Designs, einen Kurs-Header, einen Fokus-Modus und vollständige Unterstützung des Dark Mode.';
$string['colour_accent'] = 'Akzentfarbe';
$string['colour_accent_desc'] = 'Für Hervorhebungen und dekorative Details. Text in der Akzentfarbe wird automatisch abgedunkelt, damit er lesbar bleibt. Leer lassen, um den Wert des Skins zu verwenden.';
$string['colour_accentdark'] = 'Akzentfarbe (Dark Mode)';
$string['colour_accentdark_desc'] = 'Akzentfarbe im Dark Mode. Leer lassen, um den Wert des Skins zu verwenden.';
$string['colour_canvas'] = 'Seitenhintergrund';
$string['colour_canvas_desc'] = 'Hintergrund der Seite. Leer lassen, um den Wert des Skins zu verwenden.';
$string['colour_canvasdark'] = 'Seitenhintergrund (Dark Mode)';
$string['colour_canvasdark_desc'] = 'Hintergrund der Seite im Dark Mode. Leer lassen, um den Wert des Skins zu verwenden.';
$string['colour_ink'] = 'Textfarbe';
$string['colour_ink_desc'] = 'Haupttextfarbe. Gedämpfter Text, Linien und Schatten werden daraus abgeleitet. Leer lassen, um den Wert des Skins zu verwenden.';
$string['colour_inkdark'] = 'Textfarbe (Dark Mode)';
$string['colour_inkdark_desc'] = 'Haupttextfarbe im Dark Mode. Leer lassen, um den Wert des Skins zu verwenden.';
$string['colour_primary'] = 'Markenfarbe';
$string['colour_primary_desc'] = 'Hauptfarbe für Buttons, Links und aktive Zustände. Hover-, Aktiv- und Tönungsstufen werden automatisch abgeleitet. Leer lassen, um den Wert des Skins zu verwenden.';
$string['colour_primarydark'] = 'Markenfarbe (Dark Mode)';
$string['colour_primarydark_desc'] = 'Markenfarbe im Dark Mode, meist eine hellere Abstufung der Markenfarbe. Leer lassen, um den Wert des Skins zu verwenden.';
$string['colour_surface'] = 'Flächenfarbe';
$string['colour_surface_desc'] = 'Hintergrund von Karten, Blöcken, Menüs und Dialogen. Leer lassen, um den Wert des Skins zu verwenden.';
$string['colour_surfacedark'] = 'Flächenfarbe (Dark Mode)';
$string['colour_surfacedark_desc'] = 'Hintergrund von Karten, Blöcken, Menüs und Dialogen im Dark Mode. Leer lassen, um den Wert des Skins zu verwenden.';
$string['colourslight'] = 'Heller Modus';
$string['colourslight_desc'] = 'Jede Farbe wird nach WCAG 2.2 AA geprüft. Ist der Kontrast zu gering, erscheint unter der Farbe eine Warnung.';
$string['coloursdark'] = 'Dark Mode';
$string['coloursdark_desc'] = 'Lyra folgt der Moodle-Einstellung für Farbmodi (Darstellung > Boost > Farbmodi, ab Moodle 5.3). Diese Farben werden verwendet, wenn der Dark Mode aktiv ist.';
$string['configtitle'] = 'Lyra';
$string['containerwidth'] = 'Inhaltsbreite';
$string['containerwidth_desc'] = 'Maximale Breite von Header, Footer und Builder-Sections.';
$string['contrast_accenttext'] = 'Akzenttext auf Seitenhintergrund (automatisch angepasst auf {$a})';
$string['contrast_buttontext'] = 'Buttontext auf Markenfarbe';
$string['contrast_fail'] = '{$a->label}: Kontrast {$a->ratio}:1 liegt unter den geforderten {$a->min}:1. Wählen Sie eine dunklere oder hellere Farbe.';
$string['contrast_oncanvas'] = 'Auf Seitenhintergrund';
$string['contrast_onsurface'] = 'Auf Fläche';
$string['contrast_pass'] = '{$a->label}: Kontrast {$a->ratio}:1 (mindestens {$a->min}:1 erforderlich)';
$string['courseheader'] = 'Kurs-Header';
$string['courseheader_desc'] = 'Zeigt auf der Kursseite einen Kurs-Header mit Bild, Kategorie, Lehrenden und Fortschritt.';
$string['courseheaderimage'] = 'Kursbild anzeigen';
$string['courseheaderimage_desc'] = 'Zeigt das Kursbild aus den Kurseinstellungen im Kurs-Header.';
$string['courseheaderprogress'] = 'Fortschritt anzeigen';
$string['courseheaderprogress_desc'] = 'Zeigt den Abschlussfortschritt der lernenden Person, wenn im Kurs die Abschlussverfolgung aktiviert ist.';
$string['courseheaderteachers'] = 'Lehrende anzeigen';
$string['courseheaderteachers_desc'] = 'Zeigt bis zu drei Kurskontakte (Website-Administration > Darstellung > Kurse > Kurskontakte).';
$string['courseprogress'] = 'Ihr Fortschritt';
$string['courseteachers'] = 'Lehrende';
$string['customcss'] = 'Eigenes CSS';
$string['customcss_desc'] = 'CSS, das zur Laufzeit auf jeder Seite eingefügt wird, ohne Neukompilierung. Verwenden Sie die Lyra-Tokens, zum Beispiel var(--lyra-primary).';
$string['density'] = 'Dichte';
$string['density_airy'] = 'Luftig';
$string['density_comfortable'] = 'Ausgewogen';
$string['density_compact'] = 'Kompakt';
$string['density_desc'] = 'Skaliert die vertikalen Abstände von Kursabschnitten und Builder-Sections.';
$string['focusmode'] = 'Fokus-Modus';
$string['focusmode_desc'] = 'Bietet Lernenden auf Kurs- und Aktivitätsseiten einen Button, der Navigation, Seitenleisten und Footer für ablenkungsfreies Lernen ausblendet.';
$string['font_brand'] = 'Lyra Brand (Poppins, Learnteq-Hausschrift)';
$string['font_custom'] = 'Hochgeladene Schrift';
$string['font_display'] = 'Lyra Display (Serifenschrift)';
$string['font_system'] = 'Systemschrift';
$string['font_text'] = 'Lyra Text (serifenlos)';
$string['fontbodyfile'] = 'Schriftdatei für Text';
$string['fontbodyfile_desc'] = 'Variable WOFF2-Datei, die verwendet wird, wenn als Textschrift "Hochgeladene Schrift" gewählt ist. Die Schrift wird von dieser Website ausgeliefert, ohne externe Anfragen.';
$string['fontheadingfile'] = 'Schriftdatei für Überschriften';
$string['fontheadingfile_desc'] = 'Variable WOFF2-Datei, die verwendet wird, wenn als Überschriftenschrift "Hochgeladene Schrift" gewählt ist.';
$string['footer_columns'] = 'Spalten';
$string['footer_compact'] = 'Kompakt (eine Zeile)';
$string['footer_none'] = 'Aus (nur Moodle-Standardfooter)';
$string['footerabout'] = 'Über-uns-Text';
$string['footerabout_desc'] = 'Kurzer Text unter dem Logo in der ersten Footer-Spalte.';
$string['footercolumns'] = 'Linkspalten';
$string['footercolumns_desc'] = 'Ein Eintrag pro Zeile. Eine Zeile mit # beginnt eine neue Spalte mit dieser Überschrift; andere Zeilen haben die Form "Text|URL". Bis zu vier Spalten. Beispiel:<br><code># Lernen<br>Alle Kurse|/course/index.php<br>Hilfe|https://example.org/hilfe</code>';
$string['footercopyright'] = 'Copyright-Zeile';
$string['footercopyright_desc'] = '{year} steht für das aktuelle Jahr, {site} für den Namen der Website. Leer lassen für "© {year} {site}".';
$string['footerlangmenu'] = 'Sprachauswahl';
$string['footerlangmenu_desc'] = 'Zeigt die Sprachauswahl im Footer, wenn mehr als eine Sprache installiert ist.';
$string['footerlayout'] = 'Footer-Layout';
$string['footerlayout_desc'] = 'Lyra ergänzt einen Website-Footer. Der Moodle-Hilfebutton und Debugging-Ausgaben bleiben immer erhalten.';
$string['footerlegal'] = 'Rechtliche Links';
$string['footerlegal_desc'] = 'Links in der unteren Zeile, zum Beispiel Impressum und Datenschutzerklärung. Pro Zeile ein "Text|URL".';
$string['footerlogos'] = 'Partnerlogos';
$string['footerlogos_desc'] = 'Bis zu acht Logos. Der Dateiname wird zum Alternativtext, benennen Sie Dateien daher nach dem Partner, zum Beispiel "Hochschule-Musterstadt.svg".';
$string['footersocial'] = 'Social Media';
$string['footersocial_desc'] = 'Pro Zeile ein "netzwerk|URL". Unterstützt: bluesky, facebook, github, instagram, linkedin, mastodon, threads, tiktok, x, xing, youtube, website, email.';
$string['frompreset'] = 'Aus dem Skin';
$string['header_centered'] = 'Logo zentriert';
$string['header_classic'] = 'Klassisch';
$string['header_transparent'] = 'Transparent über dem Hero (Startseite)';
$string['headingfont'] = 'Überschriftenschrift';
$string['headingfont_desc'] = 'Schrift für Überschriften. "Lyra Display" ist eine ausdrucksstarke Serifenschrift für einen editorialen Auftritt.';
$string['headersticky'] = 'Sticky-Verhalten';
$string['headersticky_desc'] = 'Fixiert hält den Header immer sichtbar. Smart blendet ihn beim Herunterscrollen aus und beim Hochscrollen wieder ein, solange keine Seitenleiste geöffnet ist.';
$string['headervariant'] = 'Header-Design';
$string['headervariant_desc'] = 'Das transparente Design wird auf der Startseite verwendet, wenn sie mit einem Builder-Hero beginnt; alle anderen Seiten nutzen das klassische Design.';
$string['invalidcolour'] = 'Geben Sie eine Hex-Farbe wie #1f4e79 ein.';
$string['login_centered'] = 'Zentrierte Karte';
$string['login_fullbg'] = 'Vollbild-Hintergrund';
$string['login_split'] = 'Geteilter Bildschirm mit Bild';
$string['logindesign'] = 'Login-Design';
$string['logindesign_desc'] = 'Aufbau der Login-Seite.';
$string['loginheading'] = 'Login-Überschrift';
$string['loginheading_desc'] = 'Überschrift im Markenbereich des geteilten Designs. Leer lassen, um den Namen der Website zu verwenden.';
$string['loginimage'] = 'Login-Bild';
$string['loginimage_desc'] = 'Bild für das geteilte und das Vollbild-Design. Empfohlen: mindestens 1600 px breit, WebP oder JPEG.';
$string['logintext'] = 'Login-Text';
$string['logintext_desc'] = 'Text unter der Überschrift im geteilten Design. Die Moodle-Einstellung für Anleitungen (auth_instructions) hat Vorrang, wenn sie gesetzt ist.';
$string['logos'] = 'Logos';
$string['logos_desc'] = 'Lyra verwendet die Logo-Einstellungen von Moodle, damit dieselben Logos auch in der App und in E-Mails erscheinen.';
$string['logos_link'] = 'Logo-Einstellungen öffnen';
$string['megamenu'] = 'Mega-Menü';
$string['megamenu_desc'] = 'Verwendet die Syntax der Moodle-Custom-Menu-Items. Zeilen ohne Strich öffnen ein Panel, Zeilen mit einem Strich werden Spaltenüberschriften, Zeilen mit zwei Strichen werden Links. Beispiel:<br><code>Studienangebot<br>-Studiengänge<br>--Bachelor|/local/lyra/page.php?slug=bachelor<br>-Weiterbildung<br>--Zertifikate|/course/index.php?categoryid=3</code>';
$string['motion'] = 'Animationen';
$string['motion_desc'] = 'Dezente Übergänge. Für Personen, die im Betriebssystem reduzierte Bewegung eingestellt haben, sind sie immer abgeschaltet.';
$string['percentcomplete'] = '{$a} % abgeschlossen';
$string['pluginname'] = 'Lyra';
$string['preset'] = 'Skin';
$string['preset_academy'] = 'Unternehmensakademie';
$string['preset_academy_desc'] = 'Fokussiert und effizient, Petrol und Indigo, kompakt.';
$string['preset_desc'] = 'Ein Skin setzt Farben, Schriften, Radius, Dichte und Schatten mit einem Klick. Einzelwerte in den anderen Tabs überschreiben den Skin.';
$string['preset_learnteq'] = 'Learnteq';
$string['preset_learnteq_desc'] = 'Blau und frisches Grün der Marke Learnteq, gesetzt in Poppins.';
$string['preset_marketplace'] = 'Kursmarktplatz';
$string['preset_marketplace_desc'] = 'Lebendiges Koralle und Türkis, ideal für Karten.';
$string['preset_school'] = 'Schule';
$string['preset_school_desc'] = 'Freundliches Violett und Sonnengelb, großzügige Rundungen.';
$string['preset_university'] = 'Hochschule';
$string['preset_university_desc'] = 'Marineblau und Messing, Serifen-Überschriften, luftig.';
$string['privacy:metadata:preference:focusmode'] = 'Ob die Person auf Kursseiten den Fokus-Modus eingeschaltet hat.';
$string['radius'] = 'Eckenradius';
$string['radius_desc'] = 'Grundradius für Karten, Buttons und Felder. Kleinere und größere Radien werden daraus abgeleitet.';
$string['rawscss'] = 'Eigenes SCSS';
$string['rawscss_desc'] = 'SCSS, das am Ende angefügt wird. Eine Änderung kompiliert das Theme neu.';
$string['rawscsspre'] = 'Eigenes initiales SCSS';
$string['rawscsspre_desc'] = 'SCSS-Variablen, die vor dem Kompilieren von Bootstrap gesetzt werden. Eine Änderung kompiliert das Theme neu.';
$string['setupdone'] = 'Lyra ist eingerichtet. Alle Details können Sie in den Theme-Einstellungen verfeinern.';
$string['setupfinish'] = 'Übernehmen und fertig';
$string['setupintro'] = 'Vier kurze Schritte und Ihre Website hat einen eigenen Auftritt. Alles lässt sich später ändern.';
$string['setuplogo'] = 'Logo';
$string['setupprimary'] = 'Markenfarbe';
$string['setupprimary_help'] = 'Optional. Leer lassen, um die Farbe des gewählten Skins zu verwenden. Das Theme warnt in den Einstellungen, wenn die Farbe zu wenig Kontrast hat.';
$string['setupprompt'] = 'Geben Sie Ihrer Website mit dem Lyra-Einrichtungsassistenten einen eigenen Auftritt.';
$string['setupskip'] = 'Später';
$string['setupstart'] = 'Einrichtung starten';
$string['setupstep_colour'] = '3. Markenfarbe';
$string['setupstep_layout'] = '4. Header und Login';
$string['setupstep_logo'] = '1. Logo';
$string['setupstep_logo_desc'] = 'Am besten eignet sich SVG oder PNG mit transparentem Hintergrund. Das Logo wird in der Moodle-Logo-Einstellung gespeichert.';
$string['setupstep_preset'] = '2. Skin';
$string['setupwizard'] = 'Einrichtungsassistent';
$string['shadow'] = 'Tiefe';
$string['shadow_desc'] = 'Schattenstil für Karten, Menüs und Dialoge.';
$string['shadow_lifted'] = 'Angehoben';
$string['shadow_none'] = 'Flach';
$string['shadow_soft'] = 'Weich';
$string['social_bluesky'] = 'Bluesky';
$string['social_email'] = 'E-Mail';
$string['social_facebook'] = 'Facebook';
$string['social_github'] = 'GitHub';
$string['social_instagram'] = 'Instagram';
$string['social_linkedin'] = 'LinkedIn';
$string['social_mastodon'] = 'Mastodon';
$string['social_threads'] = 'Threads';
$string['social_tiktok'] = 'TikTok';
$string['social_website'] = 'Website';
$string['social_x'] = 'X';
$string['social_xing'] = 'XING';
$string['social_youtube'] = 'YouTube';
$string['sticky_fixed'] = 'Fixiert';
$string['sticky_smart'] = 'Smart (beim Herunterscrollen ausblenden)';
$string['tab_advanced'] = 'Erweitert';
$string['tab_brand'] = 'Marke';
$string['tab_builder'] = 'Builder';
$string['tab_catalogue'] = 'Katalog';
$string['tab_colours'] = 'Farben & Schrift';
$string['tab_course'] = 'Kursseiten';
$string['tab_footer'] = 'Footer';
$string['tab_header'] = 'Header';
$string['tab_layout'] = 'Layout';
$string['tab_login'] = 'Login';
$string['typescale'] = 'Typografische Skala';
$string['typescale_desc'] = 'Verhältnis zwischen den Überschriftenebenen auf breiten Bildschirmen. Größere Verhältnisse erzeugen mehr Kontrast zwischen Überschriften und Text.';
$string['typescale_fourth'] = 'Ausdrucksstark (1,333)';
$string['typescale_major'] = 'Ausgewogen (1,25)';
$string['typescale_minor'] = 'Dezent (1,2)';
$string['typography'] = 'Typografie';
