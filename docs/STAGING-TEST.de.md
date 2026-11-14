# Staging-Test von Lyra

Diese Anleitung beschreibt, wie Lyra auf einer Kopie der echten Moodle-Site geprüft wird, bevor es in den Echtbetrieb geht. Der Test findet Probleme, die eine leere Testsite nicht zeigt: echte Kurse, Rollen, Fremd-Plugins, Inhalte, Datenmengen und Arbeitsabläufe.

Dauer: etwa ein Arbeitstag für die Einrichtung und die Prüfliste, dazu die Prüfungen mit Screenreader und Safari.

## 1. Staging-Site vorbereiten

1. **Kopie anlegen:** Datenbank und `moodledata` der Live-Site auf einen eigenen Server kopieren. Gleiche Moodle-Version wie live (5.0 bis 5.3; für 5.0 und 5.1 die Releases mit `+moodle50`), gleiche PHP-Version.
2. **`config.php` der Kopie anpassen:**
   - `$CFG->wwwroot` auf die Staging-Adresse setzen.
   - `$CFG->noemailever = true;` damit keine E-Mails an echte Personen gehen.
   - Optional `$CFG->forcelogin` wie live lassen, um realistische Bedingungen zu haben.
3. **Zugang beschränken:** Staging nur für das Projektteam erreichbar machen (zum Beispiel Basic Auth oder IP-Freigabe).
4. **Cron** auf der Kopie laufen lassen (Aufräum- und Erinnerungsaufgaben von Lyra), aber ohne E-Mail-Versand (siehe oben).
5. **Sicherung** der Kopie vor der Installation anlegen, damit der Test wiederholbar ist.

## 2. Lyra installieren

1. Die vier ZIPs des aktuellen Releases von https://github.com/Learnteq/Lyra/releases laden.
2. *Website-Administration > Plugins > Plugin installieren*: zuerst `local_lyra`, dann `theme_lyra`, `block_lyra`, `tiny_lyra`. Alternativ in die Ordner `public/local/lyra`, `public/theme/lyra`, `public/blocks/lyra` und `public/lib/editor/tiny/plugins/lyra` entpacken (bei Moodle 5.2 ohne `public/`).
3. Die Moodle-Aktualisierung bestätigen.
4. *Darstellung > Designs*: Lyra auswählen. Der Einrichtungsassistent startet. Skin "Learnteq" wählen.
5. Notieren: Dauer der Installation, Meldungen auf der Seite "Plugins prüfen", Warnungen.

## 3. Prüfliste

Jeden Punkt als Admin und, wo angegeben, als Lehrende und Lernende prüfen. Ergebnis eintragen: ok, Problem (mit Bildschirmfoto), nicht zutreffend.

### Darstellung

| Nr. | Prüfung | Rolle | Ergebnis |
|---|---|---|---|
| D1 | Startseite, Dashboard, Kursübersicht, ein großer Kurs, ein Kurs mit vielen Aktivitäten sehen ordentlich aus | alle | |
| D2 | Alle auf der Site genutzten Aktivitätstypen (Test, Aufgabe, Forum, H5P, Fremd-Plugins) sind lesbar und bedienbar | Lernende | |
| D3 | Fremd-Plugins mit eigenem Layout (zum Beispiel Kursformate, Blöcke, Berichte) | Admin | |
| D4 | Dark Mode: dieselben Seiten, keine unlesbaren Texte. Moodle 5.0 bis 5.2: vorher Lyra-Einstellung "Dark Mode auf dieser Moodle-Version" auf "Dem Gerät folgen" stellen (Admin-Anleitung, Abschnitt 4) | alle | |
| D5 | Handy (echtes Gerät): Navigation, Kurs, Aktivität, Login | Lernende | |
| D6 | Druckansicht einer Textseite | Lernende | |
| D7 | Eigene Logos, Farben und Schriften im Live-Customizer setzen und speichern | Admin | |

### Builder und Inhalte

| Nr. | Prüfung | Rolle | Ergebnis |
|---|---|---|---|
| B1 | Landingpage aus einer Vorlage anlegen, mit echten Texten und Bildern füllen, Beispielzahlen der Section "Kennzahlen" ersetzen, veröffentlichen | Admin | |
| B2 | Kurskatalog mit allen echten Kursen: Suche, Filter, Sortierung, Kursinfoseite | Besuchende | |
| B3 | Kontaktformular: absenden, Einsendung ansehen, Benachrichtigung (in den Logs, da E-Mail aus) | Admin | |
| B4 | Event anlegen, Einladung verschicken, Anmeldung als Lernende, Kalenderexport | Lehrende, Lernende | |
| B5 | Lyra-Bausteine im Texteditor in einem echten Kurs | Lehrende | |
| B6 | Lyra-Block in Kurs und Dashboard | Lehrende | |
| B7 | Ticker, Ankündigung, Pop-up einschalten und wieder ausschalten | Admin | |

### Rechte und Datenschutz

| Nr. | Prüfung | Rolle | Ergebnis |
|---|---|---|---|
| R1 | Lehrende ohne Admin-Rechte sehen den Builder nur, wenn ihnen die Berechtigung gegeben wurde | Lehrende | |
| R2 | Nicht veröffentlichte Seiten sind für Lernende nicht sichtbar | Lernende | |
| R3 | Datenexport und Löschung (Datenschutz-Anfragen) für eine Testperson mit Formular- und Event-Daten | Admin | |
| R4 | Netzwerk-Tab im Browser: keine Anfragen an fremde Server beim Seitenaufruf. Anfragen an `cdn.jsdelivr.net` kommen vom Moodle-Filter MathJax, nicht von Lyra (Admin-Anleitung, Abschnitt 7) | Admin | |

### Leistung

| Nr. | Prüfung | Rolle | Ergebnis |
|---|---|---|---|
| L1 | Ladezeiten typischer Seiten mit Lyra und mit Boost vergleichen | Admin | |
| L2 | Skripte aus `tests/qa` ausführen (siehe Abschnitt 5) | Technik | |

## 4. KI-Schreibassistent mit Anthropic (optional)

1. *Website-Administration > KI > KI-Anbieter*: Anbieter "Anthropic" hinzufügen, API-Schlüssel eintragen, Modell wählen (zum Beispiel ein aktuelles Sonnet-Modell), Aktion "Text generieren" aktivieren.
2. *Website-Administration > KI > KI-Platzierungen*: nichts nötig, Lyra nutzt den Anbieter direkt.
3. *Lyra Builder > KI-Schreibassistent*: einschalten.
4. Berechtigung `local/lyra:useaiassist` nur den Rollen geben, die den Assistenten nutzen sollen.
5. Im visuellen Editor an Textfeldern die Schaltfläche "KI" testen: neue Texte, verbessern, kürzen, übersetzen. Beim ersten Mal erscheint die KI-Richtlinie von Moodle.
6. Prüfen: Qualität und Ton der Vorschläge auf Deutsch, Antwortzeit, verständliche Meldung bei Fehlern (zum Beispiel ungültiger Schlüssel).

Datenschutz: Die Texte gehen an Anthropic. Vor dem Echtbetrieb Auftragsverarbeitungsvertrag und Datenschutzerklärung prüfen.

## 5. Automatische Prüfungen gegen die Staging-Site

Auf einem Rechner mit Node.js (siehe `tests/qa/README.md`):

```bash
cd tests/qa
npm install
npx playwright install chromium
cp config.example.json config.json
```

In `config.json` Staging-Adresse, Benutzer sowie echte Seiten- und Kurs-IDs eintragen, Passwörter als Umgebungsvariablen setzen, dann:

```bash
node axe.js
node axe.js --mobile
node keyboard.js
node load.js
```

Der Lasttest erzeugt viele Aufrufe: nur gegen Staging, nie gegen die Live-Site.

Manche Hoster begrenzen die Zahl der Anfragen (Fehler "Too Many Requests"). Dann fehlen Skripte, und die Prüfungen melden Folgefehler wie eine Fokusfalle. In diesem Fall die Seitenliste in `config.json` verkleinern und die Prüfungen mit Pausen nacheinander ausführen.

## 6. Prüfungen durch Menschen

### Screenreader (Kurzprüfung, kein Ersatz für einen BITV-Test)

Mit NVDA und Firefox unter Windows sowie VoiceOver und Safari auf Mac oder iPhone:
- Überschriftenliste (NVDA: Taste H, VoiceOver: Rotor) ergibt auf Startseite, Landingpage und Kurs eine sinnvolle Gliederung.
- Hauptnavigation, Mega-Menü, Befehlspalette (Strg+K) und Barrierefreiheits-Panel sind bedienbar und werden verständlich angesagt.
- Formulare (Login, Kontaktformular, Event-Anmeldung): Beschriftungen und Fehlermeldungen werden vorgelesen.
- Ticker: lässt sich anhalten, Links sind erreichbar.
- Visueller Editor: Sections auswählen, verschieben und bearbeiten per Tastatur und Screenreader.

### Safari

Auf einem Mac und einem iPhone: Startseite, Landingpage, Katalog, Kurs, Login, Editor und Customizer einmal durchklicken, Dark Mode einmal einschalten.

Vorher automatisch: die Skripte aus Abschnitt 5 mit `LYRA_QA_BROWSER=webkit` und `LYRA_QA_BROWSER=firefox` ausführen (Installation siehe `tests/qa/README.md`). Sie finden Kontrast-, Tastatur- und Darstellungsfehler in der Safari- und Firefox-Engine, bevor jemand von Hand testet.

### BITV-Test

Für eine verlässliche Aussage zur Barrierefreiheit einen BITV-Test bei einer Prüfstelle beauftragen. Der QA-Bericht (`docs/QA-REPORT.de.md`) und die Ergebnisse aus Abschnitt 5 dienen als Grundlage.

## 7. Rückmeldungen

Jedes Problem als Issue im Repository melden (Vorlage "Fehler melden"), mit Seite, Rolle, Browser, Bildschirmfoto und Nummer aus der Prüfliste.

## 8. Zurück zum vorherigen Stand

- Design zurück auf Boost stellen: *Darstellung > Designs*.
- Plugins deinstallieren: *Website-Administration > Plugins > Plugin-Übersicht*, in der Reihenfolge `tiny_lyra`, `block_lyra`, `theme_lyra`, `local_lyra`. Dabei werden die Daten von Lyra gelöscht, zum Beispiel Seiten und Formular-Einsendungen.
- Oder die Sicherung aus Schritt 1.5 zurückspielen.
