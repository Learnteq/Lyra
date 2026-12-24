# Plan bis Lyra 1.0.0 (stabil)

Stand: 15. November 2026, nach 1.0.0-beta.9 (Kandidat für 1.0.0). Ziel: eine Version, die Learnteq ohne Vorbehalt im Echtbetrieb und bei Kund:innen einsetzt.

**Bei wem liegt was?**

- **Entwicklung**: Code, Tests auf den Testsites, Dokumentation.
- **Learnteq**: Arbeit, die Zugänge zur Live-Site, Geräte, Menschen oder Entscheidungen braucht.

## 1. Muss vor 1.0.0 erledigt sein

| Nr. | Aufgabe | Bei wem | Aufwand | Stand |
|---|---|---|---|---|
| M1 | Staging-Test nach `STAGING-TEST.de.md` auf learnteq.de/lms vollständig durchgehen, jede Zeile mit ok oder Befund | Learnteq | 1 Tag | erledigt: Live-Site, Ergebnisse im QA-Bericht; Befunde behoben |
| M2 | Testkonten für Lehrende und Lernende auf der Live-Site anlegen, damit Rechte und Ansichten jeder Rolle geprüft werden können | Learnteq (Admin-Zugang nötig) | 15 Min. | erledigt: `lyra-lehrende-test` (Trainer:in) und `lyra-lernende-test` (Teilnehmer:in) im Lyra Testkurs |
| M3 | Rechte aus der Builder-Anleitung mit diesen Konten prüfen: Lehrende sehen den Builder nicht, Begrüßung und Events schon | Entwicklung (mit den Konten aus M2) | 1 Std. | erledigt: 16 Prüfungen wie erwartet; Befund (Fehlerseiten mit Startseiten-Inhalt) behoben |
| M4 | Safari von Hand auf Mac und iPhone (Abschnitt 6 im Staging-Test) | Learnteq | 1 Std. | erledigt als Simulation (15. November 2026, kein Mac oder iPhone verfügbar): CSS gegen Safari 16.2 und neuer geprüft (caniuse), Befund behoben (Unschärfe-Effekt ohne Safari-Präfix); iPhone SE, iPhone 13 und iPad mini als Ansicht auf der Live-Site, hell und dunkel: kein Überlauf, keine JavaScript-Fehler, zu kleine Tippflächen behoben. Restrisiko: Darstellungsfehler, die nur die Safari-Engine selbst zeigt |
| M5 | Firefox- und WebKit-Prüfung mit den QA-Skripten (`LYRA_QA_BROWSER`) auf einem Rechner mit diesen Browsern, oder als Behat-Lauf mit Firefox in der vollen CI-Matrix | Learnteq oder CI | 30 Min. | Firefox erledigt (Behat in M9). Safari: mit M4 von Hand |
| M6 | Kurzprüfung mit Screenreader (NVDA mit Firefox, VoiceOver mit Safari) | Learnteq | 2 Std. | erledigt als Simulation (15. November 2026, kein Screenreader verfügbar): Barrierefreiheitsbaum, den NVDA und VoiceOver vorlesen, auf 9 Seiten der Live-Site (Gast, Lehrende, Lernende) ausgewertet: Bereiche, Überschriften, Namen aller Bedienelemente, Zustände der Schalter. Befunde behoben (Startseiten-Inhalte außerhalb des Hauptbereichs, doppelt vorgelesene Level-Zahlen). Restrisiko: Bedienung mit echtem Screenreader, Prüfung durch Betroffene (BITV-Test nach 1.0.0) |
| M7 | Entscheidung MathJax: Filter aus, lokal ablegen oder in der Datenschutzerklärung nennen (Admin-Anleitung, Abschnitt 7) | Learnteq | Entscheidung | erledigt: MathJax bleibt im System (Entscheidung Learnteq). Risiko mit Moodle 5.0.0 mittel (lädt auf jeder Seite), nach Update des Moodle-Kerns (S7) und Hinweis in der Datenschutzerklärung niedrig (QA-Bericht, Abschnitt MathJax) |
| M8 | Dark Mode auf Moodle 5.0: über alle Seiten der Live-Site prüfen, besonders Fremd-Plugins und Aktivitäten | Entwicklung (Testsite) und Learnteq (Live) | 2 Std. | erledigt: Testsite (20 Seiten) und Live-Site mit beta.6 (20 Seiten, hell und dunkel) ohne Kontrastfehler |
| M9 | Volle CI-Matrix einmal starten ("Run workflow"): alle Moodle-Versionen, PHP-Versionen, PostgreSQL, MariaDB, MySQL | Learnteq (startet), Entwicklung (behebt Befunde) | 1 Lauf | erledigt: 15. November 2026, beide Zweige je 39 Jobs grün (alle Moodle-Versionen, PostgreSQL, MariaDB, MySQL, Firefox) |
| M10 | Update-Weg prüfen: frische Installation und Update aller Beta-Versionen bis 1.0.0, mit echten Inhalten | Entwicklung | 2 Std. | erledigt bis beta.9.3: beta.3 bis beta.6, beta.7 bis beta.8 (2026111500), beta.8 bis beta.9 (2026111501), beta.9.1 bis beta.9.2 (2026120600, 30. November 2026) und beta.9 direkt bis beta.9.3 (2026121300, 2. Dezember 2026, wie bei der Live-Site, die beta.9 hat) auf Moodle 5.0 ohne Datenverlust, alle Seiten danach fehlerfrei. Mit 1.0.0 einmal wiederholen |
| M11 | Version 1.0.0, Reife `MATURITY_STABLE`, `UPGRADING.md` und Release-Notizen | Entwicklung | 30 Min. | bei Freigabe durch Learnteq: M1 bis M10 sind erledigt, beta.9 ist der Kandidat. 1.0.0 erst nach ausdrücklicher Freigabe |

## 2. Sollte vor 1.0.0 erledigt sein

| Nr. | Aufgabe | Bei wem | Aufwand |
|---|---|---|---|
| S1 | KI-Schreibassistent mit einem echten KI-Anbieter testen: Qualität auf Deutsch, Antwortzeit, Fehlermeldungen. Schlüssel nur in Moodle eintragen, nie in den Chat | Learnteq richtet ein, Entwicklung prüft | 1 Std. |
| S2 | Logo und Farben von Learnteq im Live-Customizer endgültig setzen, Beispielzahlen der Startseiten-Vorlage ersetzen | Learnteq | 1 Std. |
| S3 | Englische Kurzfassung der Admin-Anleitung (für Kund:innen außerhalb Deutschlands) | Entwicklung | erledigt: `docs/ADMIN-GUIDE.en.md` |
| S4 | Aufräumen auf GitHub: etwa 20 alte, bereits gemergte Zweige löschen | Learnteq | 10 Min. Neue Zweige löscht GitHub nach dem Zusammenführen jetzt selbst (Einstellung ist an); die alten Zweige bleiben zu löschen |
| S5 | Teilnehmerliste von Moodle auf dem Handy: Die Tabelle ist breiter als der Bildschirm (Moodle-Kern, in Boost noch breiter). Erledigt: Mehrfachaktionen und Bewertungstabelle passen jetzt auf den Bildschirm, die Tabelle scrollt in ihrem Rahmen | Entwicklung | erledigt |
| S6 | Cron auf der Live-Site: Der Moodle-Cron läuft nicht automatisch, und eine Kerndatei fehlt (`admin/tool/installaddon/classes/task/post_install.php`), wodurch jeder Cron-Lauf am Ende abbricht. Moodle-Code vollständig neu hochladen und einen Cron-Job beim Hoster einrichten (jede Minute). Schritt für Schritt: Admin-Anleitung, Abschnitt 8. Ohne Moodle-Update: die fehlende Datei `post_install.php` einzeln per FTP hochladen, nicht über den Plugin-Installer (Abschnitt 8) | Learnteq | erledigt (18. November 2026): fehlende Datei per FTP ergänzt, Ad-hoc-Aufgabe abgearbeitet, Cron läuft |
| S7 | Moodle-Kern der Live-Site aktualisieren: Dort läuft Moodle 5.0.0 (Dateien vom 13. April 2025) ohne die Sicherheitskorrekturen seither. Auf die aktuelle 5.0-Version (5.0.12) aktualisieren: Code vollständig ersetzen (config.php und Datenverzeichnis behalten), dann *Website-Administration > Benachrichtigungen* aufrufen. Erledigt zugleich S6 (fehlende Datei) und senkt das MathJax-Risiko (M7). Schritt für Schritt: Admin-Anleitung, Abschnitt 8a. Stand 15. November 2026: laut Learnteq vom Server nicht unterstützt. Ersatz: Cron-Datei einzeln (S6), MathJax vom eigenen Server oder Filter nur in Kursen mit Formeln; die Sicherheitskorrekturen seit April 2025 fehlen weiter, daher bleibt das Update empfohlen | Learnteq | 1 Std. |

## 2a. Design-Befunde von Learnteq (aufgenommen am 23. November 2026, live mit beta.9)

Alle vier Befunde sind behoben (Stand in der Tabelle).

| Nr. | Befund | Wo | Erste Einschätzung | Stand |
|---|---|---|---|---|
| D1 | Das Logo sieht komisch aus | Anmeldeseite, linke Bildfläche | Das Logo hat einen eigenen Verlaufshintergrund und wirkt auf dem Verlauf der Fläche wie ein Fremdkörper; es wirkt außerdem vergrößert und unscharf | behoben: Logo im Flex-Container nicht mehr auf Panelbreite gestreckt (Seitenverhältnis bleibt) |
| D2 | Der Anmelden-Knopf hat ganz links eine blaue Linie | Anmeldeseite, Knopf "Log in" | Vermutlich passen Rahmen oder Hintergrund des Verlaufsknopfs am linken Rand nicht zusammen | behoben: Verlauf reicht unter den transparenten Rahmen (background-origin) |
| D3 | Die Farben der Rückmeldungen sehen komisch aus | Anmeldeseite im Dark Mode: Hinweis auf fehlgeschlagene Anmeldungen, Fehlermeldung "Invalid login" | Dunkle Flächen mit grellem Text; die zweite Zeile im Hinweis ("Forgotten your username or password?") ist kaum lesbar, also möglicherweise auch ein Kontrastfehler | behoben: im Dark Mode Lyra-Fläche und Lyra-Schrift, Links fett in Schriftfarbe; Kontrastfehler 1,06 : 1 beseitigt |
| D4 | Der Fußbereich ist nicht über die ganze Breite | Seiten mit Fußbereich auf dem Desktop | Der dunkle Fußbereich hat links und rechts einen Rand statt bis zum Fensterrand zu reichen | behoben: Fußbereich gleicht den Seitenrand von 3rem aus, außer neben einer offenen Seitenleiste |

## 3. Nach 1.0.0

- BITV-Test durch eine Prüfstelle (Angebot einholen; Grundlage: QA-Bericht und Ergebnisse aus M5 und M6).
- Veröffentlichung im Moodle-Plugin-Verzeichnis (moodle.org/plugins): eigene Prüfung durch Moodle HQ, Englisch als Hauptsprache der Beschreibung.
- Katalog mit mehr als 10.000 Kursen messen: bis 10.000 am 22. Dezember 2026 auf einer lokalen Testsite gemessen (QA-Nachtrag zu beta.9.4 auf `main`, nur Moodle 5.3). Offen: mehr als 10.000 und gleichzeitige Nutzer auf einem Server.
- Moodle 5.4: sobald verfügbar, in die CI-Matrix aufnehmen.

## 4. Ablauf zum Release

Regeln für Versionsnummern und Release-Arten: `VERSIONING.de.md`. Solange in Abschnitt 1 ein Punkt "offen" ist, sperrt `scripts/check-versions.sh` die Version 1.0.0; das Wochen-Release ist dann die nächste Beta oder RC.

1. Punkte M1 bis M10 abhaken. Befunde als Issue anlegen, die Entwicklung behebt sie in einem Sammel-PR pro Zweig.
2. M9: volle CI-Matrix auf beiden Zweigen grün.
3. Pflicht vor jedem Produktiv-Release: Unit-, Integrations-, End-to-End-, Performance- und Sicherheitstests auf beiden Zweigen, alle grün (Regel 7 in `VERSIONING.de.md`, Ergebnisse im QA-Bericht).
4. M11: Die Entwicklung erhöht die Version auf 1.0.0 und legt die Release-PRs an.
5. Learnteq mergt und legt die Releases `v1.0.0` (Ziel `main`) und `v1.0.0+moodle50` (Ziel `MOODLE_500_STABLE`) an, diesmal ohne Haken bei "pre-release".

Schätzung: bei zügigen Rückmeldungen etwa eine Woche, der größte Teil davon Tests durch Menschen (M1, M4, M6).
