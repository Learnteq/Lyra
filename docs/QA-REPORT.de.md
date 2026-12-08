# Qualitätsbericht Lyra 1.0.0-beta.9

Stand: 16. November 2026 (1.0.0-beta.9, Wochen-Release am 22. November 2026, Kandidat für 1.0.0). Der Bericht ist mit den Beta-Versionen gewachsen; die Abschnitte unten nennen jeweils ihr Datum. Geprüft wurden theme_lyra, local_lyra, block_lyra und tiny_lyra.

## Zwischenprüfung im Wochenzweig für 1.0.0-beta.9.4 (8. Dezember 2026)

Frisch eingerichtete Testsites, Moodle 5.0 und 5.3, axe-core 4.10.3 wie in `package.json`.

| Prüfung | Ergebnis |
|---|---|
| Dunkelmodus wirklich aktiv | Auf neuen Testsites ist der Farbmodus aus. Der dunkle Durchlauf von `axe.js` prüfte dort nur die helle Seite ein zweites Mal. `fixtures.php` stellt den Farbmodus jetzt auf „folgt dem Gerät“, `axe.js` warnt, wenn eine Seite im dunklen Durchlauf hell bleibt |
| axe, 10 Standardseiten, hell und echt dunkel, Desktop und 390 px | 0 Befunde auf beiden Versionen |
| axe, 10 weitere Seiten (Abgabenübersicht, Bewertungsansicht, Bewerterübersicht, Teilnehmer, Notenübersicht, Aufgabe, Kalender, Mitteilungen, Profil, Profil bearbeiten) | Behoben: Notenübersicht der Lernenden im Dunkelmodus unlesbar (feste helle Zellen aus Moodle, etwa 1,1:1), Aktivitätssymbole der Bewertungsaspekte im Dunkeln fast unsichtbar. Übrig nur Moodle-Kern und TinyMCE (siehe unten) |
| Breite auf Tablet (820 px) und Handy (390 px), 13 Seiten für Lehrende und Lernende | Behoben: Abgabenübersicht und Bewerterübersicht liefen aus der Inhaltskarte; in der Abgabenübersicht verdeckte die klebende Kopfzeile die erste Abgabe; ein Screenreader-Text verbreiterte die Notenübersicht auf 5.0 um 9 px; der Nutzerwechsel der Bewertungsansicht stand auf dem Handy auf drei Zeilen |
| Tastatur, 10 weitere Seiten (wie bei axe) | Tabreihenfolge, sichtbarer Fokus, kein verdeckter Fokus, keine Fallen: ohne Befund auf beiden Versionen. Die Einführungstour der Bewerterübersicht hielt im Test den Fokus; der Testhelfer beendet Touren jetzt (für Nutzende ist die Tour mit Escape beendbar) |
| E2E | 33 Prüfungen je Version ohne Fehler, neu: Note und schriftliches Feedback der Lehrkraft erscheinen bei Lernenden, Datei-Upload über die Dateiauswahl |

Hinweis für spätere Läufe: axe-core ab 4.11 meldet zusätzlich „label-content-name-mismatch“ für Moodles Sprach- und Nutzermenü, die Filter der Kursübersicht und der Zeitleiste und den Kursindex (sichtbarer Text, etwa die Initialen, steht nicht im Namen). Alle aus Moodle-Vorlagen, in Boost gleich.

## Pflichtprüfung vor dem Release 1.0.0-beta.9.2 (24. November 2026)

Alle fünf Testarten nach Regel 7 (`VERSIONING.de.md`), Wochenzweige `week/2026-12-06` (Moodle 5.2/5.3) und `week/2026-12-06-500` (Moodle 5.0). Ergebnis: **bestanden**.

| Testart | Ergebnis |
|---|---|
| Unit-Tests | PHPUnit, alle vier Plugins: je Version 98 Tests, rund 1.490 Prüfungen, alle grün (Moodle 5.0.11 und 5.3+) |
| Integrationstests | Volle CI-Matrix auf beiden Zweigen: 39 von 39 Jobs grün (Moodle 5.2 und 5.3, PHP 8.3 und 8.4, PostgreSQL, MariaDB, MySQL, Chrome und Firefox, mit Installation, Code-Prüfungen, PHPUnit und Behat), dazu die Frühwarnung gegen den Entwicklungsstand von Moodle. Befund behoben: Der Frühwarn-Job installierte den Builder nicht mit, ein Theme-Test brauchte dessen Testdaten-Generator (nur CI, kein Produktfehler) |
| End-to-End-Tests | Barrierefreiheit (axe, WCAG 2.0 bis 2.2 AA): 10 Seiten je Version, hell, dunkel und Handybreite, 0 Befunde. Tastatur: 10 Seiten und 7 Bedienabläufe je Version ohne Befund. Kernabläufe im Browser: Lernende (Dashboard, Kurs, Textseite, Aufgabe, Forum, Test, Katalog, Kurs-Infoseite, Nachrichten, Startseite) und Builder (Seite aus Vorlage, Muster einfügen, Variante ändern, Entwurf speichern, gespeicherter Stand in der Datenbank) auf beiden Versionen ohne Fehler und ohne JavaScript-Fehler |
| Performance-Tests | Last: 8 gleichzeitige Nutzer, 200 Aufrufe je Seite, 0 Fehler; Lyra erreicht 89 bis 98 Prozent des Boost-Durchsatzes, direkt nacheinander auf derselben Site gemessen (vorher 85 bis 97). DB-Abfragen gleich oder weniger als zuvor (Startseite 50, Katalog 36, Landingpage 16, Kurs-Infoseite 48). Lighthouse Desktop (5.3): Barrierefreiheit und Best Practices 100, SEO 100 (Anmeldeseite 50, von Moodle so gewollt), Performance 71 bis 89 auf dem Testserver ohne Kompression. CSS +14 KB gzip gegenüber Boost (Budget 40 KB) |
| Sicherheitstests | Rechte: 12 geschützte Seiten und der Web-Dienst zum Speichern für Gast, Lernende und Lehrende: alles verweigert, auch Formular-Einsendungen und deren Export. Angriffswerte gegen die neuen Builder-Felder (Skript-Code, `javascript:`-Adressen, erfundene Varianten und Symbole): verworfen oder sicher maskiert. Manipulierte Vorlagenwahl im Formular: nur leere Seite, kein Dateizugriff; zusätzlich gehärtet (Parametertyp, Formularprüfung). Code-Audit aller Änderungen seit beta.9.1: keine neuen ungeprüften Eingaben, keine neuen SQL-Abfragen, keine externen Adressen. Abhängigkeiten: `npm audit` 0 Schwachstellen. Clean-Room-Audit bestanden |

## Prüfung für 1.0.0-beta.9 (16. November 2026)

| Prüfung | Ergebnis |
|---|---|
| Live-Site mit beta.8 (Moodle 5.0.0) | 20 Seitenaufrufe mit zwei Testkonten, hell und dunkel: axe 0 Befunde, keine Unterstreichungen, keine JavaScript-Fehler; Ticker anhalten, fortsetzen und schließen sowie Hell/Dunkel-Schalter funktionieren |
| Befund von Learnteq | Sprachauswahl im Fußbereich: aufgeklappte Liste hellgrau auf weiß. Behoben |
| Screenreader (Simulation) | Barrierefreiheitsbaum (das, was NVDA und VoiceOver vorlesen) auf 9 Seiten der Live-Site für Gast, Lehrende und Lernende: Sprunglink zuerst, Bereiche benannt, Namen aller Bedienelemente, Zustand des Hell/Dunkel-Schalters. Behoben: Startseiten-Inhalte lagen außerhalb des Hauptbereichs; der Level-Link las seine Zahlen doppelt vor. Aus dem Moodle-Kern (in Boost gleich): eine unbenannte Navigation im Hauptmenü, die Überschrift "Blöcke" vor der Seitenüberschrift auf dem Dashboard |
| Safari (Simulation) | CSS gegen Safari und iOS ab 16 geprüft (caniuse-Daten): Befund behoben (Unschärfe-Effekt ohne `-webkit-`-Präfix, betrifft Safari bis 17). Verschachteltes CSS nur aus dem Moodle-Kern. Mindestversion für die volle Darstellung: Safari 16.2 (`color-mix`) |
| iPhone und iPad (Ansicht) | iPhone SE, iPhone 13 und iPad mini, hell und dunkel, 4 Seiten der Live-Site: kein seitliches Scrollen, keine JavaScript-Fehler. Behoben: Tippflächen unter 24 Pixel (Sprachmenü, "Nach oben", Schließen-Knopf von Popups, Link der Ankündigung) |
| Barrierefreiheit (axe) | Moodle 5.3 und 5.0: je 10 Seiten hell und dunkel, 5.0 auch in Handybreite: 0 Befunde |
| Tastatur | Moodle 5.3 und 5.0 ohne Befund |
| PHPUnit (Moodle 5.3) | local_lyra 40, theme_lyra 51 Tests, alle grün |
| Update-Weg | beta.8 (2026111500) auf beta.9 (2026111501) auf Moodle 5.0 mit echten Inhalten ohne Datenverlust |

Grenzen der Simulation: Sie ersetzt keinen Test mit echtem Safari und echtem Screenreader. Beides ist für den BITV-Test nach 1.0.0 vorgesehen.

**Nachprüfung vor dem Release (18. November 2026):**

| Prüfung | Ergebnis |
|---|---|
| axe mit erweiterten Regeln (Best Practices), Gast, Lernende und Lehrende, Moodle 5.0 und 5.3 | Befunde aus Lyra behoben: Fußbereich ohne Landmark, doppelte Fußzeilen-Landmark, Begrüßung und Kurs-Kopf außerhalb jedes Bereichs, drei Blockbereiche mit dem Namen "Blöcke". Übrig nur Moodle-Kern (Überschriften-Reihenfolge in der Kursliste, Kopf der Kursindex-Leiste), in Boost gleich |
| Regression im Wochenzweig, vor dem Release gefunden | Startseite im Modus "ersetzen": Die in den Hauptbereich verschobenen Abschnitte waren unsichtbar (CSS-Regel für die ausgeblendeten Moodle-Inhalte). Behoben, neuer Behat-Test für beide Modi und ein Unit-Test |
| Fußbereich | Am Seitenende verdeckte der Hilfe-Knopf von Moodle auf breiten Bildschirmen die Sprachauswahl (auch live). Behoben |
| Lighthouse (Moodle 5.3) | Startseite und Katalog: Barrierefreiheit, Best Practices und SEO je 100. Anmeldeseite: SEO 50, weil Moodle sie absichtlich für Suchmaschinen sperrt |
| Größe | Lyra-Anteil am Stylesheet rund 75 KB (+7 % gegenüber Boost); der Rest ist Moodle-Kern |
| Design-Durchgang (19. November 2026) | Ganzseitige Aufnahmen aller Hauptseiten hell, dunkel und Handy. Behoben: Lehrende auf der Kursinfo-Seite zeigten den Kurstitel (Fehler), Markdown-Sternchen in Kurzbeschreibungen, sieben Text-Links pro Zeile in der Builder-Liste (jetzt Knopf und Menü), abgeschnittener Platzhalter im Hero-Suchfeld auf dem Handy, Ticker am Fensterrand, Kennzahlen 4 + 2, Moodle-Fußzeile auf dem Handy, verborgene Kurse mit zu blassem Text in der Admin-Ansicht. axe danach auf allen geänderten Seiten (auch als Admin, Menü offen und geschlossen) ohne Befund |
| PHPUnit | Moodle 5.3: theme_lyra 53, local_lyra 40, block_lyra 1, tiny_lyra 1; Moodle 5.0: theme_lyra 53, local_lyra 40, block_lyra 1, tiny_lyra 1; alle grün |

## Prüfung für 1.0.0-beta.8 (15. November 2026)

| Prüfung | Ergebnis |
|---|---|
| PHPUnit, Moodle 5.0 und 5.3 | local_lyra 40, theme_lyra 51, block_lyra 1, tiny_lyra 1 Test(s), alle grün |
| Volle CI-Matrix (GitHub) | beide Zweige je 39 Jobs grün: alle unterstützten Moodle-Versionen, PostgreSQL, MariaDB, MySQL, Chrome und Firefox |
| Code-Prüfer | Moodle-Codestil, Stylelint, ESLint, Versions- und Clean-Room-Prüfung ohne Befund |
| Barrierefreiheit (axe), Moodle 5.3 | 10 Seiten hell und dunkel: 0 Befunde |
| Barrierefreiheit (axe), Moodle 5.0 | 20 Seiten hell und dunkel, Desktop und 390 px: nur 6 bekannte Hinweise aus dem Moodle-Kern |
| Tastatur | 5.3: 10 Seiten ohne Befund; 5.0: 20 Seiten, Befunde nur auf 2 Seiten aus dem Moodle-Kern |
| UI-Durchgang | 14 Seiten je hell, dunkel und Handy auf Moodle 5.0: kein Überlauf, keine kaputten Bilder, keine PHP- oder JavaScript-Fehler; Bilder einzeln angesehen |
| Update-Weg | frische Site mit beta.7 und echten Inhalten, Update auf beta.8 (2026111500) ohne Datenverlust |
| Live-Site (Moodle 5.0.0, Lyra 2026111405) | 20 Seitenaufrufe mit zwei Testkonten, hell und dunkel: axe 0 Befunde, keine JavaScript-Fehler |

Im UI-Durchgang gefunden und behoben: ein englischer Katalog-Titel auf einer deutschen Site (übersetzte Standardtexte wurden fest gespeichert), der Einrichtungshinweis für Admins über Tabellenaktionen, der Ticker ohne Abstand zum Bildschirmrand auf dem Handy und die Beschriftung im Fortschrittsring auf "Mein Lernerfolg".

## Zusammenfassung

| Bereich | Ergebnis |
|---|---|
| Automatisierte Tests (PHPUnit) | 80 Tests, 1195 Prüfungen, grün auf PostgreSQL 16 und MariaDB 10.11 |
| Datenschutz-Compliance (Moodle Privacy API) | 13 Tests grün auf beiden Datenbanken |
| Akzeptanztests (Behat ohne JavaScript) | 17 Szenarien, 136 Schritte, grün |
| Browsertests (Playwright) | Editor, Customizer, Formulare, Events, Tiny-Bausteine, Schriftenbibliothek auf 5.3 und 5.2 ohne Konsolenfehler |
| Barrierefreiheit (axe-core 4.10, WCAG 2.0 bis 2.2 A/AA) | 0 Verstöße auf 18 Seiten, hell und dunkel, Desktop und Mobil, Skins Learnteq und University |
| Lighthouse (öffentliche Seiten) | Barrierefreiheit 100, SEO 100, Best Practices 96 (Rest: Moodle-Kernsymbol), Performance auf Boost-Niveau |
| Performance-Budget | CSS +9,3 KB gzip gegenüber Boost (Budget 40 KB), JavaScript öffentlich höchstens 9,5 KB gzip (Budget 30 KB) |
| Code-Stil | phpcs (moodle-extra), stylelint, eslint ohne Befund |
| Clean-Room-Audit | bestanden |
| Datenbankschema nach Upgrades | "Database structure is ok" auf 5.3 und 5.2 |

## Barrierefreiheit im Detail

Geprüfte Seiten: Startseite mit Builder-Inhalt, Anmeldung, Katalog, Kursinfoseite, Bausteinseite mit allen 21 Section-Typen, Kontaktformular, Kursstart-Landingpage, Dashboard, Lernerfolg, Kurs, Events-Liste, Event-Detail, visueller Editor, Live-Customizer, Schriftenbibliothek, Styleguide, Einsendungen, Seitenverwaltung.

Behobene Befunde dieser Phase:
- Kontrast von Dachzeile, Links und Sekundärtext auf dezent eingefärbten Sections (4,48:1, jetzt mindestens 4,5:1).
- Weiße Schrift auf hellem Primär-Badge im Dark Mode (2,4:1). Die Badge-Schrift kommt jetzt aus der Kontrast-Engine; das betrifft alle Moodle-Badges, auch in Fremd-Plugins.
- Kategoriezeile im Katalog im Dark Mode (3,6:1).
- Links in grauem Einleitungstext ohne Unterscheidungsmerkmal: Sie werden dort jetzt unterstrichen.
- Pause-Schaltfläche des Tickers auf dem Handy von der Block-Leiste verdeckt, Ticker-Links unter 24 px Höhe.

Automatische Prüfungen finden nur einen Teil der Barrieren. Empfohlen vor dem Echtbetrieb: Test mit Screenreader (NVDA, VoiceOver), reiner Tastaturbedienung des visuellen Editors und Prüfung durch Menschen mit Behinderung (BITV-Test).

## Lighthouse (Vergleich mit Boost, gleiche Seiten, gleiche Testsite)

| Seite | Lyra Perf. / A11y / BP / SEO | Boost Perf. / A11y / BP / SEO |
|---|---|---|
| Startseite | 55 / 100 / 93 / 100 | 56 / 100 / 96 / 100 |
| Katalog | 58 / 100 / 96 / 100 | 57 / 100 / 100 / 91 |
| Landingpage | 54 / 100 / 96 / 100 | 59 / 100 / 100 / 100 |

Die absoluten Performance-Werte sind auf dem Entwicklungsserver (PHP-Testserver ohne Kompression und HTTP/2) nicht aussagekräftig; entscheidend ist der Vergleich mit Boost. Auf einem Produktionsserver mit Kompression und Caching liegen die Werte deutlich höher.

## Sicherheit

- Alle Einstiegspunkte prüfen Anmeldung oder Berechtigung; öffentliche Seiten (Katalog, Kursinfo, Landingpages, Formularempfang) beachten "Anmeldung erzwingen".
- Schreibende Aktionen sind über Sitzungsschlüssel, Moodle-Formulare oder Web-Services mit Berechtigungsprüfung geschützt.
- Alle Datenbankabfragen sind parametrisiert.
- Ausgaben laufen über format_string oder format_text; JSON im HTML mit JSON_HEX_TAG.
- Uploads: Bilder nach MIME-Typ geprüft, SVG mit Skripten abgelehnt; Schriftnamen aus Dateinamen werden auf Buchstaben, Ziffern und Leerzeichen beschränkt.
- "Eigenes HTML" nur mit eigener Berechtigung (RISK_XSS), auch über die Schnittstelle nicht umgehbar.
- Formulare: Spam-Schutz ohne externe Dienste, keine IP-Speicherung, automatische Löschung nach Frist.

## GitHub-CI

Volle Matrix auf `main`: **37 von 37 Jobs grün.**

- PHPUnit, Behat mit Chrome und Firefox (inklusive JavaScript-Szenarien), PHPDoc-, Template- und JavaScript-Prüfung, Clean-Room-Audit.
- PHP 8.3 und 8.4, Moodle 5.2 und 5.3, PostgreSQL 17 und MariaDB 11.4, dazu Moodle main als Frühwarnung.
- Release-Lauf von beta.2: **39 von 39 Jobs grün**, darunter MySQL 8.4 für Baukasten und Theme.

Der erste Lauf hatte Befunde gefunden, die lokal nicht geprüft wurden: 7 PHPDoc-Angaben, 9 JavaScript-Warnungen, 4 ungültige Template-Beispiele und 2 Behat-Szenarien, die auf Moodle 5.2 Funktionen von 5.3 voraussetzten. Alle sind behoben.

## Tastaturtest

Automatisiert mit Playwright auf 9 Seiten (Anmeldung, Startseite, Landingpage, Katalog, Kursinfoseite, Events, Kurs, Customizer, Editor): Tab-Reihenfolge, sichtbarer Fokus, keine Fokusfallen, Fokus nicht verdeckt, Skip-Link als erster Tabstopp. Dazu 9 Bedienelemente: Befehlspalette (Strg+K, Pfeiltasten, Escape), Tabs (Pfeiltasten), FAQ (Enter), Ticker-Pause (Leertaste), Editor-Bibliothek (öffnen, Escape mit Fokusrückgabe), Verschieben von Sections per Tastatur.

Ergebnis nach den Korrekturen: alle Bedienelemente bestanden, keine Fokusfalle, Skip-Link überall zuerst (außer auf der Anmeldeseite, die in Moodle keinen hat), keine JavaScript-Fehler.

Behobene Befunde:
- **Wichtig:** Tabs, Countdown und Video verloren ihr JavaScript, sobald die Seite aus dem Section-Cache kam, also bei jedem Aufruf nach dem ersten. Die Tabs-Section zeigte dann nur den ersten Inhalt. Behoben, mit Regressionstest.
- Ein fokussierter Ticker-Link konnte hinter dem Label "News" verschwinden (WCAG 2.4.11). Bei Tastaturfokus hält der Ticker jetzt an und scrollt wie eine Liste.
- Auf der Anmeldeseite erschienen zwei Schaltflächen zum Anzeigen des Passworts (Moodle und Lyra).
- Der Kursindex zeigte den Fokus nur über die Textfarbe (Moodle-Kern); Lyra ergänzt einen Fokusrahmen.

**Wiederholung am 14. November 2026 (Moodle 5.0, 20 Seiten inklusive Admin-Seiten, Version 2026111404):**
- Alle 7 Bedienelemente bestanden, keine Fokusfalle, keine JavaScript-Fehler.
- Behoben: Der Fokusrahmen der Menüpunkte liegt jetzt auf der abgerundeten Fläche und ist eine Outline, die auch in Kontrastmodi von Windows erhalten bleibt. Das Prüfskript berücksichtigt dafür auch `::before`.
- Behoben (WCAG 2.4.11): Der Hinweis zum Einrichtungsassistenten für Admins verdeckte beim Tabben Elemente unten auf der Seite. Er blendet sich jetzt aus, solange der Fokus auf etwas darunter liegt. Dazu hält `scroll-padding` fokussierte Elemente von der festen Kopfzeile und vom Hilfe-Knopf frei.
- Übrig auf 2 von 20 Seiten, beide aus dem Moodle-Kern: In der Kursverwaltung überdeckt eine Spalte die Links "Liste überspringen", in der Bewertungsansicht von Aufgaben überdeckt die feste Fußleiste einzelne Elemente (in Boost identisch).
- axe auf 20 Seiten, hell und dunkel, Desktop und 390 px: nur die 6 bekannten Hinweise aus dem Moodle-Kern (Nachrichten, TinyMCE).

## Lasttest

Gleiche Testsite, PHP-Testserver mit 4 Prozessen, 8 gleichzeitige anonyme Nutzer, je 200 Aufrufe pro Seite; Vergleich mit Boost auf denselben Seiten.

| Seite | Lyra Aufrufe/s (Median) | Boost Aufrufe/s (Median) | DB-Abfragen Lyra / Boost |
|---|---|---|---|
| Startseite | 32 (227 ms) | 36 (222 ms) | 53 / 52 |
| Landingpage | 47 (174 ms) | 56 (148 ms) | 18 / 16 |
| Katalog | 41 (196 ms) | 47 (172 ms) | 38 / 36 |
| Kursinfoseite | 40 (208 ms) | 46 (176 ms) | 50 / 48 |
| Anmeldung | 56 (149 ms) | 58 (141 ms) | 8 / 7 |

Keine Fehler bei 5.000 Aufrufen. Lyra erreicht 85 bis 97 Prozent des Durchsatzes von Boost und braucht 1 bis 2 Datenbankabfragen mehr pro Seite. Die absoluten Werte gelten nur für den Testserver; auf einem Produktionsserver mit OPcache-Tuning und Webserver liegen sie deutlich höher.

## Katalog mit vielen Kursen

Testsite mit 3004 Kursen, Filter "Zugang" und ein Kursfeld gleichzeitig aktiv:

| | Datenbankabfragen | Antwortzeit |
|---|---|---|
| beta.1, Cache kalt | 4502 | 1,23 s |
| beta.1, Cache warm | 4340 | 0,82 s |
| beta.2, Cache kalt | 315 | 0,69 s |
| beta.2, Cache warm | 153 | 0,29 s |

Ohne Filter: 84 Abfragen, 0,17 s. Die Ergebnisse beider Versionen sind für alle Kurse identisch.

## Profiling gegen Boost

Gemessen mit Excimer auf der Landingpage, je 60 Aufrufe. Lyra braucht rund 10 ms mehr pro Seite als Boost (82 gegenüber 72 ms). Davon entfallen in beta.2 3,6 ms auf die Layoutdaten (beta.1: 6,4 ms; Ankündigung und Footer werden jetzt zwischengespeichert). Der Rest entsteht beim Darstellen der zusätzlichen Bereiche (Mega-Menü, Footer, Barrierefreiheits-Panel, Ticker). Lyra stellt pro Seite eine Datenbankabfrage mehr als Boost.

## Wiederholbare Prüfungen

Die Skripte für Barrierefreiheit (axe), Tastatur und Last liegen in `tests/qa` und lassen sich gegen jede Testsite ausführen (Anleitung in `tests/qa/README.md`). Ein Lauf nach beta.2 auf 10 Seiten fand zwei weitere Punkte, beide behoben:
- Das Label "News" im Ticker hatte auf hellen Markenfarben zu wenig Kontrast (3,5:1).
- Termin-Links im Kalenderblock lagen in Handybreite zu dicht (23 statt 24 px Abstand).

Danach: axe 0 Verstöße (Desktop und Handy, hell und dunkel), Tastaturtest ohne Befund, Lasttest ohne Fehler.

Hinweis zur Startseite: Mit mehreren tausend Kursen wird Moodles eigene Kursliste der Startseite langsam (rund 960 Datenbankabfragen, in Boost identisch). Empfehlung: auf der Startseite statt "Liste aller Kurse" den Lyra-Katalog oder eine Builder-Seite verwenden.

## KI-Schreibassistent

Getestet mit Moodles echtem Ollama-Anbieter gegen einen lokal simulierten Ollama-Dienst: Der ganze Weg durch Moodles KI-Subsystem läuft, nur das Sprachmodell ist ersetzt.

Geprüft: KI-Schaltflächen an Textfeldern, Bestätigung der KI-Richtlinie beim ersten Mal, Vorschlag, Übernahme ins Feld und in die Vorschau, keine zweite Richtlinie, Fehler des Anbieters (HTTP 500) mit verständlicher Meldung, keine JavaScript-Fehler. Die Anfrage enthält Seite, Section, Feld, Sprache und die Systemanweisung von Moodle.

Gefunden und behoben: Die KI-Richtlinie von Moodle öffnete sich hinter dem Dialog des Assistenten und war nicht erreichbar. Ohne die Korrektur hätte niemand den Assistenten zum ersten Mal benutzen können. Derselbe Fehler betraf Fehlermeldungen in der Medienbibliothek.

## Update-Weg (Moodle 5.0)

Frische Moodle-5.0.11-Site mit 1.0.0-beta.3+moodle50 und echten Inhalten: Lyra als Design, alle vier Vorlagen als veröffentlichte Seiten (eine mit zwei Fassungen), Startseite aus dem Builder, ein Event mit Zusage, eine Formular-Einsendung, geänderte Farben und Header-Stil. Danach schrittweise Update auf beta.4, beta.5 und beta.6 mit `admin/cli/upgrade.php`.

Ergebnis nach jedem Schritt: Update ohne Fehler, alle Seiten, Fassungen, Events, Zusagen, Einsendungen und Einstellungen unverändert, acht Seiten (Startseite, Dashboard, Kurs, zwei Landingpages, Katalog, Events, Lernerfolg) ohne Fehler und ohne JavaScript-Fehler. Mit beta.5 erscheint die neue Einstellung zum Dark Mode, voreingestellt auf "Aus".

**Update von beta.7 (14. November 2026):** Frische Moodle-5.0.11-Site mit 1.0.0-beta.7+moodle50 (aus dem Release-Tag), befüllt wie oben und zusätzlich mit einer Startseiten-Regel für Lernende, Ticker im Stil "Dezent", Dark Mode "Dem Gerät folgen" und einer persönlichen Anzeige-Einstellung (Textgröße). Update auf 2026111404 ohne Fehler; alle Inhalte und Einstellungen unverändert, die neuen Einstellungen "Hell oder dunkel selbst wählen" und "Ticker schließbar" stehen auf "an". 16 Seitenaufrufe (Admin und Lernende: Startseite, Dashboard, Kurs, Landingpage, Katalog, Events, Lernerfolg, Seitenverwaltung) ohne Fehler und ohne JavaScript-Fehler; die Startseiten-Regel wirkt weiter (Lernende sehen ihre eigene Startseite), Ticker-Schließen und Hell/Dunkel-Knopf erscheinen sofort.

Nebenbefund: Der Git-Tag `v1.0.0-beta.3+moodle50` zeigt auf einen Stand von `main` (für Moodle 5.2), nicht auf den Wartungszweig. Die ZIPs dieses Releases sind richtig (für Moodle 5.0 gebaut). Wer aus dem Quellcode installiert, nimmt den Commit `4d519c8` aus `MOODLE_500_STABLE`.

## Live-Site learnteq.de/lms (Moodle 5.0, beta.6)

Geprüft am 7. November 2026 mit beta.6 und der Einstellung "Dark Mode auf dieser Moodle-Version: Dem Gerät folgen", mit dem Testkonto (Admin-Rolle): axe auf 20 Seiten (Startseite, Anmeldung, Katalog, Landingpage, Dashboard, Meine Kurse, Kurs, Forum, Kursinfoseite, Lernerfolg, Events, Kalender, Profil, Profil bearbeiten, Nachrichten, Teilnehmer, Bewertungen, Lyra-Einstellungen, Seiten, Editor), jeweils hell und dunkel.

Ergebnis: keine Kontrastfehler. Gefunden und behoben: Die Symbole zum Ein- und Ausblenden von Tabellenspalten waren 23 px hoch (jetzt 24 px). Übrig bleibt ein Hinweis aus dem Moodle-Kern in den Nachrichten (in Boost identisch).

## Staging-Prüfliste auf der Live-Site (M1, 7. November 2026)

Durchgeführt mit dem Testkonto (Admin-Rolle) auf learnteq.de/lms, Moodle 5.0, Lyra beta.6, Dark Mode "Dem Gerät folgen". Testinhalte waren als solche benannt und wurden danach gelöscht (Seiten, Einsendung, Event, Block). Es wurden keine Einladungen verschickt.

| Nr. | Ergebnis |
|---|---|
| D1 | ok: Startseite, Dashboard, Meine Kurse, Kurs, Forum, Katalog, Landingpage, Lernerfolg, Events. Befund: Auf Landingpages ist im Hauptmenü "Startseite" markiert (offen, gering) |
| D2 | ok für Forum (einzige Aktivität auf der Live-Site); weitere Aktivitäten auf der 5.0-Testsite geprüft |
| D3 | nicht zutreffend: außer Lyra keine Fremd-Plugins installiert |
| D4 | ok nach Korrektur: Buttons, Menü und Logo waren im Dark Mode unterstrichen, der Hilfe-Knopf war hell auf hell (behoben, kommt mit dem nächsten Release); axe 20 Seiten hell und dunkel ohne Kontrastfehler |
| D5 | ok in der Handy-Emulation (390 px), kein Überlauf; echtes Gerät steht aus (M4) |
| D6 | ok nach Korrektur: Buttons druckten fast unsichtbar, Hilfe-Knopf wurde mitgedruckt (behoben) |
| D7 | ok: Live-Customizer lädt mit Vorschau (nichts gespeichert) |
| B1 | ok: Seite aus Vorlage angelegt, veröffentlicht, 8 Sections angezeigt |
| B2 | ok: Suche mit und ohne Treffer, Kursinfoseite mit Anmelde-Button |
| B3 | ok nach Korrektur: Einsendung gespeichert, Spam-Falle unsichtbar und nicht erreichbar. Befunde: Bausteine der Bibliothek nur mit englischen Beispieltexten (jetzt auch auf Deutsch), "1 Einsendungen" (behoben) |
| B4 | ok nach Korrektur: Event angelegt, Zusage gezählt (4 von 5 frei). Befund: Kalender-Export (.ics) brach mit einem Fehler ab (behoben) |
| B5 | ok: Lyra-Bausteine im Editor mit allen sechs Bausteinen |
| B6 | ok: Block "Lyra-Inhalt" auf dem eigenen Dashboard, Inhalt "Anstehende Events" zeigt das Event |
| B7 | ok: Ticker anhalten per Knopf; Ein- und Ausschalten wurde nicht geprüft, um Besuchende nicht zu stören |
| R1 | ok: Trainer:in nur Begrüßung und Block, Teilnehmer:in keine Lyra-Rechte, Manager:in alle Builder-Rechte |
| R2 | ok: unveröffentlichte Seite liefert für Gäste "Seite nicht gefunden" |
| R3 | ok: alle vier Plugins im Datenschutz-Register; Export und Löschung durch die automatischen Datenschutz-Tests abgedeckt |
| R4 | Befund außerhalb von Lyra: jede Seite lädt MathJax von cdn.jsdelivr.net (Moodle-Filter, Entscheidung M7). Sonst keine fremden Server |
| L1 | ok: Serverantwort 430 bis 660 ms, Seiten nach 0,5 bis 1,1 s geladen; Gast-Startseite 3,3 s wegen 1,5 MB Bildern |
| L2 | ok: Tastatur (Skip-Link zuerst, keine Fokusfalle, Befehlspalette, FAQ, Ticker, Editor). Der Lasttest läuft absichtlich nicht gegen die Live-Site |

Hinweis für weitere Tests: Der Hoster begrenzt die Zahl der Anfragen ("Too Many Requests"). Automatische Prüfungen brauchen Pausen zwischen den Seiten; normale Besuche sind nicht betroffen (frischer Besuch: 0 von 44 Anfragen abgelehnt).

## Rechte mit Testkonten auf der Live-Site (M2, M3)

Testkonten `lyra-lehrende-test` (Trainer:in) und `lyra-lernende-test` (Teilnehmer:in), eingeschrieben im Lyra Testkurs. Geprüft je Konto: Kursmenü, Kurs-Begrüßung bearbeiten, Builder-Seiten, Editor, Formular-Einsendungen, Website-Event anlegen, Kurs-Event anlegen, Mein Lernerfolg, Lyra-Einstellungen.

| Prüfung | Lehrende | Lernende |
|---|---|---|
| Kursmenü | Begrüßung, Events | Events |
| Kurs-Begrüßung bearbeiten | erlaubt | verweigert |
| Builder (Seiten, Editor), Einsendungen, Lyra-Einstellungen | verweigert | verweigert |
| Website-Event anlegen | verweigert | verweigert |
| Kurs-Event anlegen | erlaubt | verweigert |
| Mein Lernerfolg | erlaubt | erlaubt |

Alle 16 Prüfungen wie erwartet. Befund: Auf Fehlerseiten wie "Kein Zugriff" erschien unter der Meldung der Inhalt der Startseite, sodass die Meldung leicht übersehen wurde (behoben).

## MathJax: Risikobewertung und Entscheidung (M7, 15. November 2026)

**Entscheidung von Learnteq: MathJax bleibt im System.** Es ist die einzige Stelle, an der beim Seitenaufruf Daten an einen fremden Server gehen. Lyra selbst lädt nichts von fremden Servern.

**Befund auf learnteq.de/lms:** Auf jeder Seite, auch auf der Anmeldeseite und für nicht angemeldete Besucher, lädt der Browser `https://cdn.jsdelivr.net/npm/mathjax@3.2.2/es5/tex-mml-chtml.js`. Geprüft auf 11 Seiten, mit einer Anfrage pro Seite. Ursache ist der Moodle-Kern der Live-Site: Seine Dateien stammen vom 13. April 2025, also Moodle 5.0.0. In dieser Version lädt der Filter MathJax schon beim Einrichten jeder Seite. Neuere 5.0-Versionen laden MathJax nur, wenn eine Seite tatsächlich Formeln enthält (`\( \)`, `\[ \]`, `$$`); geprüft im Code von Moodle 5.0.11. Lyra lädt nichts von fremden Servern. (Korrektur: Eine erste Fassung dieses Abschnitts vermutete einen von Hand eingetragenen Skript-Eintrag; das ausgelieferte HTML enthält aber keinen, das Skript fügt der Filter erst im Browser ein.)

| Gesichtspunkt | Bewertung |
|---|---|
| Übermittelte Daten | IP-Adresse, Browserkennung und die Herkunftsseite (nur die Domain, Standard der Browser). Keine Cookies, keine Inhalte. |
| Empfänger | jsDelivr (Betreiber mit Sitz in der EU), ausgeliefert über große CDN-Anbieter, teils mit Sitz in den USA (EU-US Data Privacy Framework). |
| Rechtliches Risiko | Weitergabe der IP-Adresse an Dritte ohne Einwilligung ist in Deutschland angreifbar (vergleichbar mit Google Fonts, LG München I, 2022). Bei Abruf auf jeder Seite für alle Besucher: **mittel**. Nur auf Seiten mit Formeln und mit Hinweis in der Datenschutzerklärung: **niedrig**. |
| Sicherheit | Fremdes Skript mit vollem Zugriff auf die Seite, auch auf der Anmeldeseite. Die Version ist fest (3.2.2) und auf npm unveränderlich; eine Prüfsumme (SRI) fehlt. Wahrscheinlichkeit gering, Auswirkung hoch. Mit Laden nur bei Formeln: **niedrig**. |
| Leistung | Rund 1 MB JavaScript (komprimiert etwa ein Viertel) auf jeder Seite; belastet besonders den Seitenaufbau auf dem Handy. |
| Verfügbarkeit | Fällt das CDN aus, fehlen nur die Formeln; die Seiten selbst funktionieren. |

**Ergebnis:** Mit Moodle 5.0.0 ist das Risiko **mittel** und nicht als „niedrig“ einzustufen. Mit den beiden Maßnahmen unten sinkt es auf **niedrig**; dann ist MathJax eine **dokumentierte Ausnahme mit niedrigem Risiko**:

1. Den Moodle-Kern auf die aktuelle 5.0-Version aktualisieren (5.0.12, Stand November 2026). Dann lädt MathJax nur auf Seiten mit Formeln. Das Update schließt zugleich die Sicherheitslücken, die Moodle seit April 2025 behoben hat, und ergänzt die fehlende Datei, an der der Cron abbricht (S6). Zusätzlich kann der Filter auf "Aus, aber verfügbar" stehen und nur in Kursen mit Formeln eingeschaltet werden (*Website-Administration > Plugins > Filter > Filter verwalten*).
2. In der Datenschutzerklärung nennen, zum Beispiel: *"Auf Seiten mit mathematischen Formeln laden wir die Software MathJax vom Dienst jsDelivr (cdn.jsdelivr.net). Dabei wird Ihre IP-Adresse an jsDelivr übermittelt. Rechtsgrundlage ist unser berechtigtes Interesse an der korrekten Darstellung von Formeln (Art. 6 Abs. 1 lit. f DSGVO)."*

Soll MathJax gar keine Daten an Dritte senden, legt man es auf dem eigenen Server ab und trägt die eigene Adresse unter *Filter > MathJax > MathJax-URL* ein (Admin-Anleitung, Abschnitt 7).

## Nicht geprüft oder offen

- Safari in der echten Safari-Engine (simuliert, siehe Prüfung für beta.9; die QA-Skripte laufen mit `LYRA_QA_BROWSER=webkit` auch in WebKit).
- KI-Schreibassistent mit einem echten Sprachmodell (Qualität der Vorschläge, Antwortzeiten); der technische Weg ist geprüft.
- Katalog mit deutlich mehr als 10.000 Kursen (getestet bis 3000).
- Bedienung mit echtem Screenreader (NVDA, VoiceOver; simuliert, siehe Prüfung für beta.9) und durch Menschen mit Behinderung (BITV-Test).

## Bekannte Moodle-Kernprobleme (in Boost identisch)

- Benutzermenü-JavaScript wirft für Gäste beim Ändern der Fenstergröße einen Konsolenfehler.
- Ein Warnsymbol im Nachrichtenforum der Startseite hat ein falsches Seitenverhältnis.
- Moodle 5.2 liefert keine Schriften aus Unterordnern aus (Lyra legt sie flach ab).
- Das Favicon wird im Kind-Theme fest als favicon.ico gesucht (Lyra bringt eines mit).
- Bewertungsansicht von Aufgaben: ein leeres Tooltip-Element ohne Namen (axe „aria-tooltip-name“).
- Mitteilungen: das versteckte Mitteilungsfenster enthält fokussierbare Elemente (axe „aria-hidden-focus“).
- TinyMCE: der Größenregler trägt auf Moodle 5.0 ein nicht erlaubtes `aria-label`, die Menüleiste ist auf dem Handy ein Scroll-Bereich ohne eigenen Tabstopp (erreichbar über Alt+F9).
