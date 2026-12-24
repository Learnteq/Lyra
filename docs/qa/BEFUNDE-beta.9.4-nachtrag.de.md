# QA-Nachtrag zu 1.0.0-beta.9.4: Befunde der Oberflächenprüfung (16. bis 18.12.2026)

Dieser Nachtrag ergänzt den automatisch erzeugten Bericht `QA-1.0.0-beta.9.4-vorab.de.md`. Er hält die Befunde fest, die bei der Prüfung der Oberfläche auf der echten Site und in der CI auftraten: Schweregrad, Reparatur, Test und Nachtest. Er ist **kein** Freigabebericht: Die Liste des Nichtgetesteten am Ende gilt.

Stand: `feature/lyra-width-500` (Moodle 5.0) und `feature/lyra-width` (Moodle 5.3). Letzter in der CI grüner Stand für 5.0: `d84a090`.

## Befunde

Jeder Befund wurde mit einem Test belegt, der ohne die Reparatur fehlschlägt und mit ihr besteht.

| Nr. | Befund | Schwere | Reparatur | Test | Vorher rot | Nachher grün |
|---|---|---|---|---|---|---|
| B1 | Die SCORM-Startseite brach mit "Cannot call moodle_page::add_body_class after output has been started" ab. Der Fehler kam durch eine eigene frühere Änderung (PR 72/73). | hoch | Die Klasse `limitedwidth` wird in `body_attributes()` an die Liste der Klassen angehängt statt über `add_body_class()` | PHPUnit `core_renderer_test::test_scorm_view_has_limited_width`, Behat `theme_lyra_scorm.feature` | `tmp/admin-nav-red` | `fix/admin-lyra-navigation` (d6a35d4), `fix/admin-lyra-navigation-500` (caa2a00) |
| B2 | Eine eigene frühere Mindesthöhe des SCORM-Players (PR 74/75) schob das Modul unter das Fensterende und erzeugte eine zweite Scrollbar | mittel | Regel zurückgenommen (Revert `a14c261`), danach neuer Player (B4) | Behat `theme_lyra_width.feature` | `tmp/width-measure-500` (Messung) | Lauf 49806578884 (844cea4) |
| B3 | Die Einstellungen des Themes waren unter "Darstellung" nicht verlinkt, die Einträge unübersichtlich benannt | mittel | Seite wird immer in den Admin-Baum aufgenommen, drei Einträge "Lyra: ..." | PHPUnit `admin_navigation_test`, Behat `theme_lyra_adminmenu.feature` | `tmp/admin-nav-red` | `fix/admin-lyra-navigation` (d6a35d4) |
| B4 | Kursseite 830 px statt der eingestellten Inhaltsbreite; SCORM-Rahmen schmaler als seine Spalte und unter dem Fensterrand | mittel | `$course-content-maxwidth` folgt `--lyra-container`; neues `_scorm.scss` | `scss_test`, Behat `theme_lyra_width.feature` | `tmp/width-measure-500` | Lauf 49806578884 |
| B5 | Ticker: Text verlinkter Meldungen 4 px tiefer als unverlinkter | niedrig | `align-items: center` an der Liste | Behat `local_lyra_ticker.feature` | Lauf 50153533868 (Versatz 4) | Lauf 50153540977 |
| B6 | Kurskarten schnitten quadratische Kursbilder (Badges) oben und unten ab | niedrig | Hochgeladene Kursbilder `contain`, erzeugte Muster bleiben `cover`; Karten: Startseite, Katalog, Kursliste, "Meine Kurse" | Behat `local_lyra_catalogue.feature`, `theme_lyra_layout.feature` | Läufe 50156076145, 50158514177 | Lauf 50158522670 |
| B7 | Katalog auf dem Handy 108 px breiter als der Bildschirm (lange Kategorienamen in der Auswahl) | mittel | Spalte `minmax(0, 1fr)` | Behat `theme_lyra_phone.feature` | Lauf 50158514177 | Lauf 50158522670 |
| B8 | "Kennwort vergessen" auf dem Handy 21 px zu breit | mittel | Spalte `minmax(0, 1fr)`, Formularfelder `min-inline-size: 0` | Behat `theme_lyra_phone.feature` | Lauf 50158514177 | Lauf 50158522670 |
| B9 | Suchtreffer im Dunkelmodus mit Kontrast 3,74:1 (WCAG AA verlangt 4,5:1) | mittel | Akzentfarbe im Dunkelmodus (Kontrast 10,1:1) | Behat `theme_lyra_phone.feature` | Lauf 50158514177 | Lauf 50158522670 |
| B10 | Brotkrumen auf dem Handy auf wenige Buchstaben gekürzt ("Ku...") | niedrig | Umbruch der Einträge, danach auch Umbruch des Textes eines überlangen Eintrags | Behat `theme_lyra_phone.feature`. Die erste Fassung der Prüfung maß den Listeneintrag statt des Links darin und bestand auch ohne Reparatur; die Fassung mit Messung am Link ist gültig | Lauf 50216393093 (Fassung mit Messung am Link) | **Nicht belegt.** Nur der Umbruch der Einträge ist reproduzierbar geprüft: Lauf 50216404823 schlug danach nur noch bei einem einzelnen überlangen Eintrag fehl. Die Regel dafür (Commits `3475148`, `e084d2e`) ist live im Browser bei 320, 375 und 1440 px bestätigt, aber in der CI nicht gelaufen (siehe unten) |
| B11 | SCORM-Player: Moodles Navigationsleiste des Moduls (zurück, weiter) lag unter dem Player und unter dem Fensterrand (bei 1366 x 768 von 760 bis 791 px, die Seite scrollte um 23 px; auf dem Handy 420 x 844 bis 901 px). Gefunden am 22.12.2026 auf der lokalen Testsite. Der bisherige Test übersah es: Auf Behat-Sites steht der Hilfe-Fußbereich in der Seite, sein Abzug verdeckte den Überstand | niedrig | Der Modulrahmen teilt sich die Spalte mit der Leiste (`_scorm.scss`); auf schmalen Bildschirmen wird die Zeile der Inhalts-Schaltfläche abgezogen | Behat `theme_lyra_width.feature`: der Schritt misst jetzt auch die Leiste (`navbelow`) | **Nicht in der CI belegt.** Im Browser der lokalen Testsite gemessen (Moodle 5.3): Leiste 31 px unter dem Player | **Nicht in der CI belegt.** Im Browser der lokalen Testsite: Leiste endet mit dem Player, kein Scrollen bei 1366 x 768 und 1775 x 900; Handy 420 x 844 mit geschlossener und offener Inhaltsliste. `scss_test` lokal bestanden |

Sicherheitsdurchsicht (keine Befunde): Eine Durchsicht der geänderten Nicht-Test-Dateien (`hook_listener.php`, `core_renderer.php`, beide `settings.php`, Sprachdateien, Stylesheets) ergab keine Befunde. Das einzige neue Skript ist ein fester Text ohne Eingaben von außen; Ausgaben der Einstellungsseiten nutzen Sprachtexte und `moodle_url`. Die Rechte der Admin-Seiten blieben unverändert (Standard `moodle/site:config`).

## Offener Befund auf den Hauptzweigen

Die PRs 74 und 75 sind bereits in `main` und `MOODLE_500_STABLE` gemergt und enthalten die schädliche Mindesthöhe des SCORM-Players (B2). Die Rücknahme steckt nur in den noch nicht gemergten Zweigen `feature/lyra-width` und `feature/lyra-width-500`. Bis diese gemergt sind, enthalten die Hauptzweige den Fehler.

## Lokaler Ersatzlauf (22.12.2026)

Weil die CI nicht startet, lief PHPUnit auf einer lokalen Testsite (Windows, Moodle 5.3.2+, PHP 8.4.28, PostgreSQL 17) für den Stand `b8ed745` von `feature/lyra-width`, mit `--fail-on-warning`: `theme_lyra` 58 Tests und 745 Prüfungen, `local_lyra` 46 und 777, `block_lyra` 1 und 3, `tiny_lyra` 1 und 4, alle bestanden. Darin enthalten sind die PHPUnit-Tests zu B1 und B3 und `scss_test` (B4). Der Lauf ist kein Ersatz für die CI: kein Behat, keine Code-Prüfungen, nur eine PHP- und Moodle-Version, und der Zweig `feature/lyra-width-500` lief lokal nicht.

Nachtrag: Der Moodle-Code-Checker (PHP_CodeSniffer 4.0.4 mit moodle-cs 3.10.0, Standard `moodle`, lokal vorhanden) lief über die PHP-Dateien aller vier Plugins auf `feature/lyra-width` (Stand `44eb48f`) und `feature/lyra-width-500` (Stand `556041f`): keine Fehler, keine Warnungen. Gegenprobe: eine absichtlich fehlerhafte Datei meldet 12 Fehler. Das entspricht dem Schritt `phpcs` der CI, aber nicht sicher derselben Version des Regelwerks; `phpdoc`, `phpmd`, `mustache` und `grunt` liefen weiterhin nicht.

## Prüfung im Browser der lokalen Testsite (22.12.2026)

Auf derselben lokalen Site (Moodle 5.3.2+, Stand `b8ed745` plus die Reparatur zu B11, angemeldet als Admin der Testsite), von Hand per Skript im Browser gemessen, kein Behat:

- **B10:** Kategorien und Messung wie im Behat-Szenario "Breadcrumbs are whole on a phone", Fenster 375 px. Mit der Reparatur ist kein Eintrag abgeschnitten; mit probeweise abgeschalteter Regel wird "Onboarding, Lernpfade und Einarbeitung neuer Kolleginnen" abgeschnitten.
- **B1:** Die SCORM-Startseite lädt ohne Fehler und trägt `limitedwidth`.
- **B3:** Die Suche der Website-Administration zeigt die drei Einträge "Lyra: ..." mit ihren Zielen.
- **Handybreite 375 px:** kein seitlicher Überlauf auf 22 Seiten (Startseite mit Builder-Abschnitten, Dashboard, Meine Kurse, Kurs, Katalog, Kursinfoseite, Aufgabe, Test, Forum, Notenübersicht, Teilnehmerliste, Events, Mitteilungen, Kalender, Kurssuche, Einstellungen, Profil, Kursbereiche, Seitenverwaltung, Customizer, Schriftenbibliothek, Editor).
- **Dunkelmodus** (im Browser über `data-bs-theme="dark"` eingeschaltet, nicht über den Schalter der Oberfläche): Kontrast aller sichtbaren Texte gegen ihren Hintergrund nach WCAG AA gerechnet (4,5:1, große Schrift 3:1; Texte auf Bildern und Verläufen sowie deaktivierte Elemente ausgenommen). Kein Text unter der Schwelle auf 11 Seiten als Admin bei 1366 px (Dashboard, Kurs, SCORM, Aufgabe, Test, Forum, Kalender, Katalog, Teilnehmerliste, Seitenverwaltung, Theme-Einstellungen) und auf der Anmeldeseite. Das Skript wurde mit einem absichtlich kontrastarmen Probetext geprüft und meldet ihn.
- **Ansicht als Lernende** (Testkonto der QA-Daten, Dunkelmodus): kein seitlicher Überlauf, kein Text unter der Kontrastschwelle und keine Fehlermeldung auf 12 Seiten bei 375 px (Dashboard, Meine Kurse, Kurs, Aufgabe, Test, Forum, Notenübersicht, SCORM, Kursinfoseite, Events, Profil, Startseite) und auf 6 Seiten bei Tablet-Breite 768 px. SCORM-Player bei 768 x 1024: Leiste endet mit dem Player, kein Scrollen.
- **Ansicht als Lehrende** (Testkonto der QA-Daten, heller Modus über die Systemeinstellung des Browsers, 1366 px): kein Text unter der Kontrastschwelle und keine Fehlermeldung auf 12 Seiten (Dashboard, Kurs, Abgaben der Aufgabe, Test, Testfragen bearbeiten, Forum, Bewertertabelle, Teilnehmerliste, Kurseinstellungen, SCORM-Bericht, Katalog, Startseite). Seitlicher Überlauf nur in der Bewertertabelle (538 px): Moodle gibt dort jeder Spalte 200 px und lässt die ganze Seite seitlich scrollen (`min-width: max-content` am Seiteninhalt). Das ist Moodles eigenes Verhalten und kein Lyra-Befund; nichts geändert.
- Der Browser der Prüfung meldet "dunkel" als Systemeinstellung, Lyra folgte ihr in der Einstellung "automatisch"; die Seiten der Prüfung oben liefen deshalb im Dunkelmodus.
- Nicht geprüft: Moodle 5.0 (Schalter für den Farbmodus und Lehrende auf dem Handy folgten später, siehe unten). Die Kontrastrechnung ersetzt den axe-Lauf aus `tests/qa` nicht.

## QA-Skripte gegen die lokale Testsite (22.12.2026)

Skripte aus `tests/qa` gegen die lokale Site (Moodle 5.3.2+, Stand `54ea71e` der Skripte, Plugins auf der Site: `b8ed745` plus die Reparatur zu B11). Playwright 1.63.0 mit Chromium aus einer vorhandenen lokalen Installation, kein Download. **Abweichung:** axe-core lokal 4.14.1 statt der festgeschriebenen 4.10.3.

| Skript | Ergebnis |
|---|---|
| `axe.js` (10 Seiten, hell und dunkel) | 14 Meldungen, alle von einer Regel: `label-content-name-mismatch`. Betroffen sind 7 Elemente aus unverändertem Moodle-Kern-Markup (Schaltfläche des Nutzermenüs, drei Auswahlfelder der Kursübersicht, Abschnitt im Kursindex). Keine andere Regel schlägt an. Mit der festgeschriebenen Version 4.10.3 nicht gegengeprüft |
| `axe.js --mobile` | 12 Meldungen, dieselbe Regel, dieselbe Art Elemente |
| `keyboard.js` | bestanden nach Korrektur des Tests (siehe unten); 10 Seiten, Skip-Link überall zuerst, 7 Widget-Prüfungen |
| `security.js` | 49 Prüfungen, 0 Befunde (Gast, Lernende, Lehrende abgewiesen, Web-Dienst verweigert, Eingaben maskiert, Gegenprobe als Admin). Der erste Lauf direkt nach dem Neustart des Servers meldete 2 Gegenproben ohne Antwort (Status 0), die Wiederholung bestand |
| `e2e.js` | 4 Läufe. Lauf 1: 2 Fehler durch die Testumgebung (Moodles REST-Router antwortete mit 500, weil PHP unter Windows ohne OpenSSL-Konfiguration keinen Schlüssel erzeugt; auf der Testsite behoben). Lauf 2 und 3: je 1 Schritt fehlgeschlagen, jedes Mal ein anderer (Datei-Upload, Variante im Builder), beide in den anderen Läufen bestanden. Lauf 4: 33 von 33 bestanden. Der lokale Server bedient nur eine Anfrage zugleich; die Ausfälle werte ich als Zeitverhalten der Umgebung, bewiesen ist das nicht |
| `load.js`, `budget.js` | nicht gelaufen: Antwortzeiten eines Ein-Prozess-Servers sagen nichts aus |

**Fehlalarm im Test korrigiert:** `keyboard.js` meldete "Befehlspalette öffnet mit Strg+K" als Fehler. Die Palette öffnet (im Browser gemessen nach 453 ms, sie lädt zuerst die eigenen Kurse und ihre Vorlage), der Test wartete fest 300 ms. Er wartet jetzt bis zu 5 Sekunden auf den Fokus im Dialog. Gegenprobe: mit einer falschen Taste (Strg+J) schlägt die Prüfung weiter fehl.

**Hinweis für die nächste Aktualisierung von axe-core:** Die Regel `label-content-name-mismatch` schlägt in 4.14.1 auf Moodle-Kern-Markup an. Vor dem Anheben der Version prüfen, sonst wird der axe-Lauf rot, ohne dass Lyra sich geändert hat.

## Weitere Prüfungen auf der lokalen Testsite (22.12.2026, Stand der Plugins `e8835d4`)

- **Lehrende bei 375 px** (Dunkelmodus): kein Überlauf, kein Kontrastfehler und keine Fehlermeldung auf 7 Seiten (Kurs, Abgaben, Bewertungsansicht, Testfragen bearbeiten, Kurseinstellungen, Teilnehmerliste, SCORM-Bericht). Die Bewertertabelle zieht die Seite auf 1494 px auf (Moodles Verhalten, siehe oben); die Kopfzeile wird dabei mit so breit, ihr Inhalt bleibt wie auf breiten Bildschirmen zentriert, das Menüsymbol bleibt sichtbar, die Nutzerschaltflächen erreicht man durch Scrollen. Keine Änderung.
- **Schalter für den Farbmodus:** Hell, Dunkel, Hell und System wirken sofort; die Wahl bleibt auf der nächsten Seite erhalten.
- **Von rechts nach links:** mit Moodles RTL-Stylesheet (`all-rtl`) und `dir="rtl"` im Browser nachgestellt, ohne arabisches Sprachpaket: kein Überlauf und kein Kontrastfehler auf Kurs, Dashboard, Forum, Katalog und Startseite (Desktop, Handy: Kurs, Startseite, Katalog), Darstellung gespiegelt.
- **Budget:** Theme-CSS 254 408 Bytes gzip gegenüber 240 017 bei Boost, also rund 14 KB mehr (Grenze 40 KB). JavaScript aller vier Plugins zusammen 26,6 KB gzip (Grenze 30 KB). `budget.js`: keine externen Anfragen, Schriften 191 bis 216 KB (Grenze 260 KB). Seine vier Antwortzeit-Prüfungen schlagen auf dem lokalen Ein-Prozess-Server fehl und sind dort nicht aussagekräftig; sie bleiben für eine richtige Testsite offen.

## Befund B12: SVG-Ersatzdateien der Symbole fehlen (niedrig, älter als dieser Zweig)

Moodles Kerntest `core\output\plugin_checks_test::test_get_fontawesome_icon_map` schlägt für `theme_lyra` und `local_lyra` fehl: Zu 44 Einträgen der beiden Symbol-Zuordnungen (15 im Theme, 29 im Builder) gibt es keine SVG-Datei unter `pix/`. Sichtbar wäre das nur auf Sites, die statt Font Awesome das Standard-Symbolsystem verwenden. Die Einträge stammen vom 05.11.2026; die CI prüft nur die Tests der Plugins selbst, der Kerntest lief dort also wohl nie. Aufgefallen ist er, weil `phpunit --filter theme_lyra` auch die Kerntests mit dem Namen des Plugins auswählt (70 statt 58 Tests); die eigenen Suiten bestehen unverändert (58, 46, 1, 1 Tests).

- **Repariert und in den Zweig des Pull Requests übernommen.** 34 Dateien sind Font-Awesome-Free-Symbole aus lokal vorhandenen Quellen (Moodle 6.5.2, ein anderes Learnteq-Projekt 6.7.2), ohne Download. 10 sind von Learnteq selbst gezeichnet (`focus/exit`, `ui/teacher`, `feature/device`, `feature/heart`, `feature/lightbulb`, `ui/invite`, `ui/progress` im Builder, `ui/pause`, `ui/tablet`, `ui/mobile`); sie ähneln den Font-Symbolen, sind aber nicht identisch. `moon`, `sun`, `compass` und `calendar-days` liegen in der umrandeten Variante vor. Angaben in `thirdpartylibs.xml` und je Ordner in `LICENSE-FontAwesome.txt`.
- `linklist::brand_svg()` nimmt `website` und `email` aus, die Fußzeile zeigt dort weiter das Font-Symbol.
- **Nachweis (Moodle 5.3 lokal):** `icon_map_test` schlug vorher für beide Plugins fehl und besteht jetzt; die Theme-Suite mit 59, die Builder-Suite mit 47 Tests und Moodles Kerntest über alle Plugins (415 Tests) bestehen. Die Symbole wurden auf einer Übersichtsseite angesehen. Nicht geprüft: eine Site mit Standard-Symbolsystem, Moodle 5.0, CI.

## Update von beta.9.3 auf beta.9.4 (22. Dezember 2026, Moodle 5.3 lokal)

Frische Datenbank mit den Plugins vom Tag `v1.0.0-beta.9.3`, Testinhalte aus dem damaligen `tests/qa/fixtures.php` (zwei Builder-Seiten, ein Kurs; die übrigen Lyra-Tabellen blieben leer), dann Update auf den Zweig dieses Pull Requests.

- Update ohne Fehlermeldung, Datenbankschema laut `check_database_schema.php` in Ordnung. Seit beta.9.3 gibt es keine Datenbankschritte; Inhalte und Einstellungen sind unverändert, nur die Versionsnummern sind neu.
- Danach als Gast geladen: Startseite, Katalog, Kursinfo, Formularseite. Als Admin: Dashboard, Kurs, Seitenverwaltung, Editor, Live-Customizer, Theme-Einstellungen. Keine Fehler- oder Debugmeldungen (Debugstufe Entwickler).
- Nicht geprüft: die Linie für Moodle 5.0 (dort läuft die Live-Seite); Abschnitt M10 im Release-Plan gilt dafür nicht als wiederholt.

## Katalog mit 10.000 Kursen (22. Dezember 2026, Moodle 5.3 lokal)

10.000 Kurse in 10 Kursbereichen, 500 davon verborgen, ein Kursfeld, ein Teil mit Selbsteinschreibung. Gast (in Klammern: Teilnehmer:in), Debug aus, Antwort mit warmem Cache, PHP-Entwicklungsserver mit nur einem Prozess. Die Zeiten gelten nur für diesen Rechner und sind nicht mit der Messung im QA-Bericht (3004 Kurse) vergleichbar.

| Aufruf | 1.000 | 3.000 | 10.000 | Abfragen bei 10.000 |
|---|---|---|---|---|
| ohne Filter | 0,54 s (0,80) | 0,72 s (1,00) | 1,30 s (1,63) | 135 (135) |
| Suche | 1,07 s (1,32) | 1,73 s (1,91) | 2,57 s (3,48) | 214 (214) |
| nach Name sortiert, Seite 21 | 1,14 s (1,29) | 1,47 s (2,08) | 1,77 s (2,80) | 232 (232) |

- Filter "Selbsteinschreibung" und Kursfeld zugleich bei 10.000 Kursen (3166 Treffer): rund 2,0 s warm, 176 (197) Abfragen, 80 MB Speicher je Aufruf. Ohne Filter waren es 34 MB. Für 1.000 und 3.000 Kurse liegt keine gültige Messung dieses Filters vor (die Kombination traf dort keinen Kurs).
- Der erste Aufruf nach dem Leeren aller Caches dauerte 8 bis 19 s; darin steckt Moodles eigener Neuaufbau.
- Keine Fehler. Die Zahl der Abfragen wächst nicht mit der Zahl der Kurse, die Antwortzeit schon. Keine Änderung am Code.
- Nicht geprüft: gleichzeitige Nutzer, ein Server mit Webserver und OPcache, Moodle 5.0.

## Prüfungen auf dem Stand f05cb8d (22. und 23. Dezember 2026, Moodle 5.3 lokal)

Gegenüber `d03f2b4` enthält dieser Stand nur Änderungen an der Dokumentation.

| Prüfung | Ergebnis |
|---|---|
| `php -l`, Versionen, Clean-Room-Audit, Code-Checker (`moodle`, PHP-Dateien) | ohne Meldung |
| PHPUnit (`--fail-on-warning`) | theme 59 Tests, builder 47, block 1, tiny 1: alle bestanden |
| `security.js` | 49 Prüfungen, 0 Befunde |
| `keyboard.js` | bestanden |
| `e2e.js` | 33 Prüfungen, 0 fehlgeschlagen |
| `axe.js` (axe 4.14.1, nicht die festgelegte 4.10.3) | 12 Hinweise `label-content-name-mismatch`, alle an Moodles Benutzermenü und den Filtern der Kursübersicht |
| `budget.js` | 13 Prüfungen, 4 über Budget: die Antwortzeiten (p95 519 bis 790 ms, Budget 400 ms) auf dem Entwicklungsserver mit einem Prozess; CSS 247 KB, Schriften und externe Anfragen im Rahmen |
| `load.js` (erstmals) | 200 Aufrufe je Seite, 8 gleichzeitig, 4 Gastseiten: 0 Fehler. 1,2 bis 2,7 Aufrufe je Sekunde, p95 5,6 bis 11,5 s; der Server bedient nur eine Anfrage zur Zeit, die Werte sagen nichts über eine echte Site und ein Vergleich mit Boost fehlt |

Beim ersten Durchgang direkt nach dem Leeren der Caches brachen `security.js`, `keyboard.js`, `axe.js` und `e2e.js` mit Zeitüberschreitung ab; die Wiederholung mit warmem Cache lief wie oben. Behat lief nicht.

## Befund B13: SCORM ohne Inhaltsverzeichnis lässt auf dem Handy einen Streifen leer (niedrig, 23. Dezember 2026)

- **Befund (Code-Durchsicht des Pull Requests, im Browser bestätigt):** Ist das Inhaltsverzeichnis deaktiviert, blieb unter 768 px unter dem Modul ein Streifen von 36 px (Platz für den ausgeblendeten Knopf).
- **Reparatur:** Die Höhe wird nur gekürzt, wenn der Knopf angezeigt wird.
- **Nachweis:** `scss_test` schlug vorher fehl und besteht jetzt (Prüfung des erzeugten CSS). Bei 420x844 auf Moodle 5.3 lokal gemessen. Kein Behat-Szenario für diesen Fall, Moodle 5.0 nicht geprüft.

## Sicherheitsprüfung des Codes (23. Dezember 2026, Zweig `fix/security-review`)

Durchsicht der Einstiegspunkte von `local_lyra`, `theme_lyra` und `block_lyra` am Code, ohne Angriffe auf eine Site. Keine kritischen oder hohen Befunde. Alle Befunde bestanden schon vor den offenen Pull Requests. Je Befund ein Test in `local/lyra/tests/access_rules_test.php` (neun Tests), alle neun schlugen vorher fehl; die zwei Cache-Tests wurden nach einer Korrektur am Test (Gastkonto) erneut gegen den alten Code geprüft.

| Nr. | Schwere | Befund | Reparatur |
|---|---|---|---|
| S1 | mittel | Medienbibliothek behielt die Endung des Uploads: ein Bild namens `x.html` wurde als Webseite ausgeliefert und konnte Skript ausführen (Recht `local/lyra:design`) | Endung folgt dem erkannten Dateityp |
| S2 | mittel | Kursraster und Kursbereiche: was Lehrende oder Bereichsverwaltung sahen (verborgene Kurse), lieferte der Cache auch an Gäste | ein Cache-Eintrag je angemeldetem Nutzer |
| S3 | mittel | Ein Entwurf aus der veröffentlichten Seite verlor HTML-Abschnitte, wenn die Person sie nicht bearbeiten darf; Veröffentlichen entfernte sie von der Seite | Vergleich mit der veröffentlichten Fassung |
| S4 | niedrig | Formulare nahmen Einsendungen für verborgene Seiten und abgelaufene Abschnitte an | Sichtbarkeit wird beim Empfang geprüft |
| S5 | niedrig | Das Gastkonto galt bei "Anmeldung erforderlich" als angemeldet | Gast wird zur Anmeldung geschickt |
| S6 | niedrig | Mit dem Recht zum Gestalten ließen sich Sichtbarkeit und Anmeldepflicht veröffentlichter Seiten ändern | braucht `local/lyra:publish` |
| S7 | niedrig | Die öffentliche Kursinfo nannte Abschnitte und Aktivitäten, die Voraussetzungen ganz ausblenden | werden ausgelassen |
| S8 | niedrig | Events: ohne Zugriff auf alle Gruppen waren alle Teilnehmenden wählbar und sichtbar | nur die eigenen Gruppen |
| S9 | niedrig | Katalog und Kursinfo zeigten ausgewählte Kursfelder auch dann öffentlich, wenn sie nur für Lehrende oder niemanden sichtbar sind | nur für alle sichtbare Felder |

Nachtest (Moodle 5.3 lokal): Builder-Suite 56 Tests bestanden, Code-Checker ohne Meldung; Kursinfo- und Eventseite im Browser ohne Fehler. Ein bestehender Test (`renderer_test`) ändert Seiteneinstellungen jetzt als Admin.

Nicht geprüft: das Absenden eines Formulars im Browser, Moodle 5.0, die CI, Behat. Nicht durchgesehen: Gamification, Aktivitäts-Ereignisse, Datenschutz-Provider im Detail, JavaScript des Editors und der Tiny-Erweiterung. Offener Hinweis ohne Änderung: die Editor-Vorschau zeigt eigenes HTML ohne Rechteprüfung nur der Person selbst.

## Zweite Durchsicht: Daten und Bewertungen (23. Dezember 2026, Zweig `fix/security-review`)

Die in der ersten Durchsicht ausgelassenen Teile (Gamification, Aktivität, Datenschutz-Provider, Datenbank-Update, Theme-Renderer, JavaScript in Teilen). Keine kritischen oder hohen Befunde. Je Befund ein Test in `local/lyra/tests/personal_data_test.php`; alle acht schlugen vorher fehl.

| Nr. | Schwere | Befund | Reparatur |
|---|---|---|---|
| S10 | mittel | Jede angemeldete Person konnte über eine Nutzereinstellung den Namen beliebiger, auch verborgener Kurse abfragen | Einstellung ist von außen nicht mehr schreibbar; gefeiert werden nur abgeschlossene Kurse |
| S11 | mittel | Die Fortschrittsseite zeigte Kurssummen, obwohl der Kurs die Bewertungen nicht anzeigt oder die Summe verborgene Bewertungen enthält | dann keine Summe |
| S12 | niedrig | Beim Löschen eines Kalendereintrags blieben Event und Rückmeldungen zurück und fehlten im Datenexport | Beobachter entfernt sie, Export hängt nicht am Kalendereintrag |
| S13 | niedrig | Versendete Einladungen und zuletzt geänderte Seiten, Begrüßungen und Events fehlten im Datenexport | werden exportiert |
| S14 | niedrig | Kalender und KI-Subsystem fehlten in den Datenschutz-Metadaten | ergänzt (Deutsch und Englisch) |
| S15 | niedrig | Aktive Tage wurden auch bei Handlungen anderer gezählt (Lehrende, Cron, "Anmelden als") | nur eigene Handlungen |
| S16 | niedrig | Die Fortschrittsseite listete für Teilnehmende verborgene Kurse | ausgelassen |
| S17 | niedrig | Der SVG-Filter des Medien-Uploads ließ Skripte mit Namensraum-Präfix oder als Zeichenreferenz durch (Hochladen braucht das Gestaltungsrecht) | beides wird abgelehnt; Test in `access_rules_test.php`, vorher rot |

Nachtest (Moodle 5.3 lokal): Builder-Suite 65 Tests bestanden, Code-Checker ohne Meldung. Nicht im Browser geprüft. Nicht durchgesehen: Teile des Editor- und Customizer-JavaScripts, weitere AMD-Module und die Tiny-Erweiterung, `perks.php`.

## Prüfungen nach Übernahme der Sicherheitsfixes (23. und 24. Dezember 2026, Moodle 5.3 lokal)

PHPUnit auf dem Stand dieses Pull Requests: Builder 66, Theme 60, Block 1, Tiny 1 Tests, alle bestanden.

QA-Skripte auf `fix/security-review` (`fb87808`, gleicher Fix-Code, ohne die SCORM-Korrektur B13):

| Skript | Ergebnis |
|---|---|
| security.js | 49 Prüfungen, 0 Befunde (der erste Lauf brach bei kaltem Cache an einer Zeitüberschreitung ab) |
| e2e.js | 33 Prüfungen, 0 fehlgeschlagen |
| axe.js | 12 Meldungen label-content-name-mismatch an Kern-Elementen, wie zuvor |
| keyboard.js | alle Bedienprüfungen bestanden; eine Meldung "Fokus außerhalb des sichtbaren Bereichs" auf der Startseite ist ein Messfehler: das Skript misst nach 350 ms, das weiche Scrollen ist nach 1 s fertig und der Link sichtbar |

Nicht gelaufen: Behat.

Last und Budget (24. Dezember, 5.3-Linie, Entwicklungsserver mit einem Prozess): **nicht abgeschlossen.** budget.js brach zweimal an einer Zeitüberschreitung beim Laden der Startseite ab. load.js wurde nach 15 Minuten beendet; bis dahin ohne Fehler: Startseite 0,7 Aufrufe/s (p95 13,4 s), Kursstart-Seite 0,1 Aufrufe/s (p95 17,5 s), zwei Seiten ohne Messung. Der Rechner war während der Messung auffällig langsam (einzelne Aufrufe 2 bis 7 s, am Vortag unter 1 s); die Werte sind nicht mit früheren Läufen vergleichbar und müssen auf einem ruhigen Rechner wiederholt werden.

## Speichern in Editor und Customizer (24. Dezember 2026)

| Nr. | Schwere | Befund | Reparatur |
|---|---|---|---|
| J1 | mittel | Ein Speichern im Editor überschrieb still einen inzwischen gespeicherten Entwurf (andere Person oder zweiter Tab) | der Server prüft die Version des Entwurfs und meldet den Konflikt; mehrere Speichervorgänge laufen nacheinander |
| J2 | mittel | Eingaben während des Speicherns gingen verloren und galten als gespeichert, sobald das Feld verlassen war | sie bleiben und gelten als ungespeichert |
| J3 | niedrig | Der Customizer setzte beim Speichern Einstellungen zurück, die inzwischen jemand anders geändert hatte | nur hier Geändertes wird gesendet |
| J4 | niedrig | "Zurücksetzen" nach dem Speichern zeigte den alten Stand | gespeicherter Stand |
| J5 | niedrig | Änderungen im Customizer während des Speicherns galten als gespeichert | sie bleiben ungespeichert |

Nachweis: `tests/qa/editor-save.js` (neu, Teil von `release-check.sh`) schlug vor der Reparatur bei allen fünf Befunden fehl, danach drei Läufe mit je 7 von 7 (Moodle 5.3 lokal). Die Serverprüfung hat zusätzlich einen PHPUnit-Test.

Build: `amd/build` neu mit Moodles `grunt amd` und eslint ohne Warnung. Zur Kontrolle ergab der unveränderte Quelltext aller elf Module bitgenau die Dateien im Repository. Die Skripte sind auf beiden Moodle-Linien gleich; auf 5.0 lief der Test nicht.

## Abschlusslauf (24. Dezember 2026, Stand `62737b7`, Moodle 5.3 lokal)

| Prüfung | Ergebnis |
|---|---|
| PHPUnit | Builder 67, Theme 60, Block 1, Tiny 1 Tests, alle bestanden |
| Code-Checker, eslint | lokal ohne Meldung, in der CI aber ein Befund (siehe unten) |
| security.js | 49 Prüfungen, 0 Befunde |
| keyboard.js | bestanden |
| axe.js | 10 Seiten in Hell und Dunkel: 12 Meldungen `label-content-name-mismatch`, dieselben wie zuvor aus dem Moodle-Kern, keine neue |
| editor-save.js | 7 von 7, drei Läufe |
| e2e.js | 33 von 33, zwei Läufe. Davor vier Abbrüche oder Fehlläufe: Standby des Rechners, Zeitüberschreitungen und zwei Wettläufe im Skript (Datei-Upload, Vorschau). Das Skript wartet jetzt auf den Zustand |
| budget.js | CSS 247 von 272 KB, Schriften und externe Anfragen im Rahmen; **4 von 13 über Budget**: Antwortzeit der vier Seiten (p95 0,8 bis 8,7 s statt 0,4 s, Entwicklungsserver mit einem Prozess) |
| load.js | vier Seiten, 0 Fehler, 0,8 bis 1,7 Aufrufe/s, p95 5,1 bis 15,3 s; kein Maßstab für die Produktion |

Dieser Lauf ersetzt die oben als nicht abgeschlossen vermerkten Last- und Budgettests. Nicht gelaufen: Behat und alles auf der 5.0-Linie außer Syntax und Code-Stil.

## CI-Läufe (24. Dezember 2026)

Erste Läufe seit dem 18. Dezember 2026, Stand `8e9bd5f` (5.3, Lauf 51642228197) und `14395aa` (5.0, Lauf 51642234026), kleine Matrix:

| Prüfung | Moodle 5.3 | Moodle 5.0 |
|---|---|---|
| PHPUnit | Builder 67, Theme 60, Block 1, Tiny 1, alle bestanden | ebenso |
| Behat | Builder 19, Theme 24, alle bestanden | Builder 19 bestanden, Theme 23 bestanden und 1 übersprungen |
| Code-Checker | **1 Meldung in `local/lyra`** | dieselbe |

**J6 (niedrig):** Der Text `editor_conflict` stand in beiden Sprachdateien an der falschen Stelle der Reihenfolge. Repariert. Der lokale Checker hatte das übersehen, weil er über das Repository lief: Die Regel für die Reihenfolge greift nur, wenn das Plugin in einem Moodle liegt. In der Testsite meldet er den Fehler vorher und danach nicht mehr. Auch frühere Angaben "ohne Meldung" gelten deshalb ohne diese Regel.

Damit sind Behat und die Tests auf Moodle 5.0 nachgeholt, die oben als nicht gelaufen stehen. Die Browser-Tests (`tests/qa`) liefen auf 5.0 weiterhin nicht.

**Gesamtlauf (volle Matrix) nach der Reparatur von J6:**

| Linie | Stand | Lauf | Ergebnis |
|---|---|---|---|
| 5.2/5.3 | `5eaa68d` (PR #78, gemergt) | 51645232211 | 39 von 39 Jobs grün |
| 5.0 | `a8cfe42` (PR #79, gemergt) | 51645237030 | 38 Jobs grün, der Job `main` übersprungen (auf dieser Linie fest abgeschaltet) |

## Nicht getestet

- **CI auf den letzten Commits (überholt, siehe CI-Läufe vom 24. Dezember 2026):** Seit 18.12.2026 14:22 UTC beendet GitHub jeden Lauf von `ci.yml` sofort mit `startup_failure` (zuletzt geprüft am 21.12.2026 23:47 UTC, Lauf 50928527614). Die Workflow-Datei ist seit 24.11.2026 unverändert und die festgelegten Actions sind erreichbar; ein anderes Repository der Organisation (`self-service-portal`) bricht seit 19.12.2026 genauso ab. Die Ursache liegt damit außerhalb dieses Repositorys und ist nicht geklärt. Nicht in der CI geprüft sind die Commits mit der Regel für einen einzelnen überlangen Eintrag: `3475148` auf 5.0 und `e084d2e` auf 5.3. Die Commits davor, `e447307` auf 5.0 (Lauf 50216404823) und `24d398e` auf 5.3 (Lauf 50216398704), liefen am 18.12.2026 und schlugen jeweils nur im Szenario "Breadcrumbs are whole on a phone" fehl; das ist der rote Stand vor dieser Regel. Für 5.3 liegt der letzte grüne Lauf bei `3e110c3` (50160596787).
- **Live-Seite:** Die Seiten hinter der Anmeldung (SCORM-Start, Player, Kurs, Dashboard) wurden nur in der CI geprüft, nicht live. Die Live-Seite lief bei der Messung (18.12.2026) mit einem älteren Stand ohne die Breite und den Player.
- **Echte Geräte:** Die Handy-Prüfungen laufen in einem Rahmen mit 375 px Breite, nicht auf einem Telefon. Ob die festen Drawer-Schalter auf einem echten Handy etwas verdecken, ist nicht gemessen (die CI-Fenster sind nie schmaler als 500 px).
- **Eigenes Lernmodul:** Der Player wurde nur mit dem Beispielpaket von Moodle getestet. Ein Modul mit fester Höhe scrollt auf kleinen Fenstern im Rahmen.
- **Performance und Sicherheit:** die Skripte aus `tests/qa` liefen nur auf dem lokalen Entwicklungsserver (siehe oben), nicht auf einem Server mit Webserver und OPcache.
- **Screenreader und Safari:** nicht geprüft.
- **Platzhalter im Suchfeld der Startseite:** auf dem Handy (375 px) fehlen 3 px; der Text ist Inhalt des Builders. Nicht behoben (geringfügig).
- **Nebenwirkungen ohne eigenen Test:** Die Bilder der Kursliste sind rund 10 % niedriger (16:9 statt 16:10); die Brotkrumen belegen auf Handys zwei bis drei Zeilen.
