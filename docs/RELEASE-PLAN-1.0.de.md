# Plan bis Lyra 1.0.0 (stabil)

Stand: 7. November 2026, nach 1.0.0-beta.5. Ziel: eine Version, die Learnteq ohne Vorbehalt im Echtbetrieb und bei Kund:innen einsetzt.

**Bei wem liegt was?**

- **Claude**: Arbeit, die in dieser Arbeitsumgebung erledigt werden kann (Code, Tests auf den Testsites, Dokumentation).
- **Learnteq**: Arbeit, die Zugänge, Geräte, Menschen oder Entscheidungen braucht.

## 1. Muss vor 1.0.0 erledigt sein

| Nr. | Aufgabe | Bei wem | Aufwand | Stand |
|---|---|---|---|---|
| M1 | Staging-Test nach `STAGING-TEST.de.md` auf learnteq.de/lms vollständig durchgehen, jede Zeile mit ok oder Befund | Learnteq | 1 Tag | teilweise (Befunde aus dem ersten Test sind in beta.5 behoben) |
| M2 | Testkonten für Lehrende und Lernende auf der Live-Site anlegen, damit Rechte und Ansichten jeder Rolle geprüft werden können | Learnteq (Admin-Zugang nötig) | 15 Min. | offen |
| M3 | Rechte aus der Builder-Anleitung mit diesen Konten prüfen: Lehrende sehen den Builder nicht, Begrüßung und Events schon | Claude (mit den Konten aus M2) | 1 Std. | offen |
| M4 | Safari von Hand auf Mac und iPhone (Abschnitt 6 im Staging-Test) | Learnteq | 1 Std. | offen |
| M5 | Firefox- und WebKit-Prüfung mit den QA-Skripten (`LYRA_QA_BROWSER`) auf einem Rechner mit diesen Browsern, oder als Behat-Lauf mit Firefox in der vollen CI-Matrix | Learnteq oder CI | 30 Min. | Skripte bereit |
| M6 | Kurzprüfung mit Screenreader (NVDA mit Firefox, VoiceOver mit Safari) | Learnteq | 2 Std. | offen |
| M7 | Entscheidung MathJax: Filter aus, lokal ablegen oder in der Datenschutzerklärung nennen (Admin-Anleitung, Abschnitt 7) | Learnteq | Entscheidung | offen |
| M8 | Dark Mode auf Moodle 5.0: über alle Seiten der Live-Site prüfen, besonders Fremd-Plugins und Aktivitäten. Moodle 5.0 setzt viele Farben fest; Lyra deckt die geprüften Seiten ab | Claude (Testsite) und Learnteq (Live) | 2 Std. | geprüfte Seiten ohne Befund |
| M9 | Volle CI-Matrix einmal starten ("Run workflow"): alle Moodle-Versionen, PHP-Versionen, PostgreSQL, MariaDB, MySQL | Learnteq (startet), Claude (behebt Befunde) | 1 Lauf | offen |
| M10 | Update-Weg prüfen: frische Installation von 1.0.0 und Update von beta.1 bis beta.5 auf 1.0.0, mit echten Inhalten | Claude | 2 Std. | offen |
| M11 | Version 1.0.0, Reife `MATURITY_STABLE`, `UPGRADING.md` und Release-Notizen | Claude | 30 Min. | bei Freigabe |

## 2. Sollte vor 1.0.0 erledigt sein

| Nr. | Aufgabe | Bei wem | Aufwand |
|---|---|---|---|
| S1 | KI-Schreibassistent mit echtem Anbieter (Anthropic) testen: Qualität auf Deutsch, Antwortzeit, Fehlermeldungen. Schlüssel nur in Moodle eintragen, nie in den Chat | Learnteq richtet ein, Claude prüft | 1 Std. |
| S2 | Logo und Farben von Learnteq im Live-Customizer endgültig setzen, Beispielzahlen der Startseiten-Vorlage ersetzen | Learnteq | 1 Std. |
| S3 | Englische Kurzfassung der Admin-Anleitung (für Kund:innen außerhalb Deutschlands) | Claude | 2 Std. |
| S4 | Aufräumen auf GitHub: etwa 20 alte, bereits gemergte Zweige löschen | Learnteq (Löschen ist für Claude gesperrt) | 10 Min. |
| S5 | Freigaben für Claude in den Claude-Code-Einstellungen: Mergen von PRs ohne Prüflauf und Löschen von Zweigen, falls Claude das künftig selbst erledigen soll | Learnteq | 10 Min. |
| S6 | Teilnehmerliste von Moodle auf dem Handy: Die Tabelle ist breiter als der Bildschirm (Moodle-Kern, in Boost noch breiter). Optional eine Lyra-Verbesserung mit waagrechtem Scrollen in einem Rahmen | Claude | 1 Std. |

## 3. Nach 1.0.0

- BITV-Test durch eine Prüfstelle (Angebot einholen; Grundlage: QA-Bericht und Ergebnisse aus M5 und M6).
- Veröffentlichung im Moodle-Plugin-Verzeichnis (moodle.org/plugins): eigene Prüfung durch Moodle HQ, Englisch als Hauptsprache der Beschreibung.
- Katalog mit mehr als 10.000 Kursen messen (bisher bis 3000 geprüft).
- Moodle 5.4: sobald verfügbar, in die CI-Matrix aufnehmen.

## 4. Ablauf zum Release

1. Punkte M1 bis M10 abhaken. Befunde als Issue anlegen, Claude behebt sie in einem Sammel-PR pro Zweig.
2. M9: volle CI-Matrix auf beiden Zweigen grün.
3. M11: Claude erhöht die Version auf 1.0.0 und legt die Release-PRs an.
4. Learnteq mergt und legt die Releases `v1.0.0` (Ziel `main`) und `v1.0.0+moodle50` (Ziel `MOODLE_500_STABLE`) an, diesmal ohne Haken bei "pre-release".

Schätzung: bei zügigen Rückmeldungen etwa eine Woche, der größte Teil davon Tests durch Menschen (M1, M4, M6).
