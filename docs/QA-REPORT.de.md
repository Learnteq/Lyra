# Qualitätsbericht Lyra 1.0.0-beta.1

Stand: 6. November 2026. Geprüft wurden theme_lyra, local_lyra, block_lyra und tiny_lyra.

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

## Nicht geprüft oder offen

- Behat-Szenarien mit JavaScript (ChromeDriver im Build-Container nicht verfügbar); in CI vorgesehen, Abläufe per Playwright geprüft.
- PHP 8.4, PostgreSQL 17, MariaDB 11.4, MySQL (nicht installierbar); CI-Matrix deckt sie ab.
- Firefox und Safari.
- KI-Schreibassistent mit echtem KI-Anbieter (keiner in der Testumgebung).
- Lasttests mit vielen Kursen (Katalog filtert in PHP; geeignet bis einige tausend Kurse).
- Manuelle Prüfung mit Screenreader und Tastatur.

## Bekannte Moodle-Kernprobleme (in Boost identisch)

- Benutzermenü-JavaScript wirft für Gäste beim Ändern der Fenstergröße einen Konsolenfehler.
- Ein Warnsymbol im Nachrichtenforum der Startseite hat ein falsches Seitenverhältnis.
- Moodle 5.2 liefert keine Schriften aus Unterordnern aus (Lyra legt sie flach ab).
- Das Favicon wird im Kind-Theme fest als favicon.ico gesucht (Lyra bringt eines mit).
