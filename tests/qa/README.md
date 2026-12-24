# Qualitätsprüfungen im Browser

Die Skripte prüfen eine laufende Moodle-Site mit Lyra im echten Browser (Playwright, Chromium). Sie ergänzen PHPUnit und Behat und wurden für den QA-Bericht (`docs/QA-REPORT.de.md`) verwendet.

| Skript | Prüft | Fehlercode 1 bei |
|---|---|---|
| `axe.js` | Barrierefreiheit nach WCAG 2.0 bis 2.2 (A und AA) mit axe-core, hell und dunkel, mit `--mobile` in Handybreite | jedem Verstoß |
| `editor-save.js` | Speichern im Builder und Customizer: Eingaben während des Speicherns, doppeltes Speichern, zwei Tabs, Zurücksetzen (ändert den Entwurf der Testseite, stellt die Farben wieder her) | jedem Befund |
| `keyboard.js` | Tab-Reihenfolge, sichtbarer und nicht verdeckter Fokus, Fokusfallen, Skip-Link, Befehlspalette, Tabs, FAQ, Ticker, Editor-Bibliothek | jedem Befund |
| `load.js` | Aufrufe pro Sekunde und Antwortzeiten öffentlicher Seiten | fehlerhaften Antworten |
| `e2e.js` | Kernabläufe im Browser: Lernende (Dashboard, Kurs, Katalog, Kursinfo, Nachrichten, Startseite) und Builder (Seite aus Vorlage, Muster einfügen, Variante ändern, speichern, Vorschau); JavaScript-Fehler | jedem fehlgeschlagenen Schritt |
| `security.js` | Zugriffsrechte für Gast, Lernende und Lehrende auf alle geschützten Seiten und den Web-Dienst zum Speichern, mit Gegenprobe als Admin; reflektierte Eingaben in öffentlichen Suchparametern | jedem Zugriff oder unmaskierten Wert |
| `budget.js` | Performance-Budget: Theme-CSS (gzip), Schriften je Seite, Antwortzeit (Median, 95. Perzentil), keine Anfragen an fremde Server | jeder Budgetüberschreitung und jeder externen Anfrage |
| `fixtures.php` | legt die Testdaten auf einer Testsite an (Lernende, Lehrende, Aufgabe „QA Abgabe“ mit Online-Text und Feedback-Kommentaren, Aufgabe „QA Datei“ mit Datei-Abgabe, Test „QA Test“ mit einer Frage, Forum „QA Forum“, Builder-Testseite, Formularseite) und gibt die IDs aus; `--cleanup` löscht die Seiten der E2E-Läufe | |
| `docs-screenshots.js` | erzeugt die Bilder der Anleitungen neu (deutsche Oberfläche, nummerierte Markierungen) | fehlgeschlagenen Bildern |

## Einrichtung

```bash
cd tests/qa
npm install
npx playwright install chromium
cp config.example.json config.json
```

In `config.json` die Adresse der Site, die Benutzernamen und die zu prüfenden Seiten eintragen (Seiten-IDs und Kurs-IDs der eigenen Testsite). Passwörter stehen nie in der Datei, sondern in Umgebungsvariablen:

```bash
export LYRA_QA_ADMIN_PASSWORD='...'
export LYRA_QA_STUDENT_PASSWORD='...'
```

`config.json` und die Ergebnisdateien sind von Git ausgeschlossen.

## Ausführen

Testdaten anlegen (nur auf einer Testsite, nie auf der Live-Site); die ausgegebenen IDs gehören in `config.json` (`security.pageid`, `security.formpageid`, `submitcmid` als `e2e.submit`, zum Beispiel `/mod/assign/view.php?id=13`, `quizcmid` als `e2e.quiz`, zum Beispiel `/mod/quiz/view.php?id=16`, `forumcmid` als `e2e.forum`, zum Beispiel `/mod/forum/view.php?id=17`, `filecmid` (Aufgabe „QA Datei“ mit Datei-Abgabe) als `e2e.upload`, zum Beispiel `/mod/assign/view.php?id=18`; `e2e.grades` nennt die Notenübersicht des Kurses und die Aufgabe „QA Abgabe“, in deren Zeile Lernende die gerade vergebene Note sehen müssen):

```bash
php fixtures.php --moodle=/pfad/zu/moodle --course=2
```

`fixtures.php` stellt auch den Farbmodus der Testsite auf „folgt dem Gerät“ (Moodle 5.3: Boost-Einstellungen *Enable colour modes* an und *Default colour mode* auf *Auto*; Moodle 5.0: Lyra-Einstellung *Dark Mode auf dieser Moodle-Version* auf *Dem Gerät folgen*). Sonst prüft der dunkle Durchlauf von `axe.js` nur die helle Seite noch einmal; `axe.js` meldet das als Warnung.

```bash
node axe.js
node axe.js --mobile
node keyboard.js
node editor-save.js
node load.js
node e2e.js
node security.js
node budget.js
```

Alle Prüfungen vor einem Release mit Bericht: `../../scripts/release-check.sh` (siehe `docs/VERSIONING.de.md`, Regel 7).

Jedes Skript schreibt seine Ergebnisse zusätzlich als JSON-Datei. Eine andere Konfiguration lässt sich mit `LYRA_QA_CONFIG=/pfad/config.json`, eine andere Adresse mit `LYRA_QA_BASE=https://...` wählen.

## Bilder der Anleitungen aktualisieren

Bei jeder Änderung an der Oberfläche werden die Bilder neu erzeugt, damit die Anleitungen immer die aktuelle Version zeigen:

```bash
node docs-screenshots.js
node docs-screenshots.js docs-shots.admin.json ../../docs/images/admin
node docs-screenshots.js docs-shots.builder.json ../../docs/images/builder
node docs-screenshots.js docs-shots.lehrende.json ../../docs/images/lehrende
```

Für die Bilder der Lehrenden braucht die Konfiguration einen Benutzer `teacher` (Lehrende:r im Kurs mit der ID 2).

Das Bild zum Dark Mode auf Moodle 5.0 bis 5.2 entsteht gegen eine 5.0-Testsite (eigene Konfiguration in `LYRA_QA_CONFIG`):

```bash
node docs-screenshots.js docs-shots.admin50.json ../../docs/images/admin
```

Welche Bilder entstehen, steht in den Dateien `docs-shots.*.json`: Seite, Benutzer, Bedienschritte (`click`, `press`, `type`, `scroll`, `hide` zum Ausblenden von Ticker und Ankündigung) und die Elemente, die mit einer Nummer markiert werden (`marks`). Die Nummern entsprechen den Schritten im Text der Anleitung. Die Testsite braucht das deutsche Sprachpaket und Demo-Inhalte (Kurs mit Fortschritt, Events, Ticker). Das Bild zum Fokus-Modus schaltet ihn für die Lernenden-Person ein; vor dem nächsten Lauf die Nutzereinstellung `theme_lyra_focusmode` dieser Person wieder auf 0 setzen.

## In Firefox und Safari (WebKit) prüfen

Alle Prüfungen laufen standardmäßig mit Chromium. Mit `LYRA_QA_BROWSER` wählen Sie eine andere Browser-Engine:

```bash
npx playwright install firefox webkit
```

```bash
LYRA_QA_BROWSER=firefox node axe.js axe-firefox.json
```

```bash
LYRA_QA_BROWSER=webkit node keyboard.js keyboard-webkit.json
```

`webkit` ist die Engine von Safari. Sie zeigt Darstellungsfehler zuverlässig, ersetzt aber nicht den kurzen Test von Hand in Safari auf Mac und iPhone (siehe `docs/STAGING-TEST.de.md`, Abschnitt 6). Unter Windows läuft `webkit` ebenfalls, Safari selbst nicht.

## Hinweise

- Nur gegen Test- oder Staging-Sites ausführen, nie gegen den Echtbetrieb: Der Lasttest erzeugt viele Aufrufe; die anderen Prüfungen ändern keine Daten.
- Engagement-Popups werden vor jeder Prüfung mit Escape geschlossen.
- Wechselt der Fokus in die Vorschau von Editor oder Customizer (iframe), sieht der Tastaturtest nur den Rahmen; das fokussierte Element in der Vorschau hat seinen eigenen Fokusring.
- Der Lasttest misst relativ: Werte nur auf demselben Server vergleichen, zum Beispiel Lyra gegen Boost.
- Automatische Prüfungen finden nur einen Teil der Barrieren. Sie ersetzen keinen Test mit Screenreader und keinen BITV-Test.
