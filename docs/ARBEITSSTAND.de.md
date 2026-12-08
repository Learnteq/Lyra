# Arbeitsstand Lyra

Diese Datei hält fest, wo die Entwicklung steht. Sie wird am Ende jeder Arbeitssitzung aktualisiert und mit gepusht, damit die nächste Sitzung ohne Suchen weitermachen kann.

Stand: 8. Dezember 2026, abends.

## Zweige

| Zweig | Moodle | Inhalt |
|---|---|---|
| `main` | 5.2 und 5.3 | 1.0.0-beta.9.3 (Version 2026121300), zuletzt PR #67 |
| `MOODLE_500_STABLE` | 5.0 | 1.0.0-beta.9.3+moodle50, zuletzt PR #68 |
| `week/beta-9.4` | 5.2 und 5.3 | Sammelzweig für 1.0.0-beta.9.4, 4 Commits, noch kein PR |
| `week/beta-9.4-500` | 5.0 | dasselbe für Moodle 5.0, 4 Commits, noch kein PR |

Regel: Änderungen sammeln sich auf den beiden Wochenzweigen. Ein PR pro Moodle-Linie erst vor dem Wochen-Release, damit die GitHub Actions nicht für jede Kleinigkeit laufen.

## Geplant als 1.0.0-beta.9.4 (20. Dezember 2026)

Alles steht in `CHANGES.md` unter „Unreleased“.

Schon auf `main` und `MOODLE_500_STABLE` gemergt (PR #61 bis #68):

- Builder-Editor auf dem Handy: Werkzeugleiste in zwei Zeilen.
- Bewertungsansicht auf dem Tablet: Nutzerauswahl bleibt schmal, Leiste unten wächst nach oben.
- QA: E2E für Abgabe, Test und Forum; Testdaten für frische Sites.

Nur auf den Wochenzweigen (noch kein PR):

- Abgabenübersicht: Tabelle scrollt in der Inhaltskarte, Filterleiste bricht um, klebende Kopfzeile verdeckt die erste Abgabe nicht mehr.
- Bewertungsansicht auf dem Handy: Pfeile und Nutzersuche in einer Zeile, 44 px Tippfläche.
- Bewerterübersicht: Inhaltskarte wächst mit der Tabelle.
- Tabellen auf dem Handy: Screenreader-Texte verbreitern die Seite nicht mehr.
- Notenübersicht im Dunkelmodus lesbar, Aktivitätssymbole sichtbar.
- QA: E2E für Note, Feedback, Notenübersicht und Datei-Upload (33 Prüfungen je Version), Dunkelmodus wird im axe-Lauf wirklich geprüft, Touren werden geschlossen.

Geprüft am 8. Dezember 2026 auf frischen Testsites (Moodle 5.3 und 5.0): E2E 33 von 33, axe hell und dunkel auf 20 Seiten ohne Lyra-Befund, Tastatur auf 20 Seiten ohne Befund, Clean-Room-Audit bestanden. Details: `docs/QA-REPORT.de.md`, Abschnitt „Zwischenprüfung im Wochenzweig für 1.0.0-beta.9.4“.

## Nächste Schritte der Entwicklung

1. Weitere Prüfungen auf den Wochenzweigen (Ideen: Kurs-, Aufgaben- und Forumseiten im Dunkelmodus auf 5.0; E2E „Lehrende legen eine Aktivität an“).
2. Vor dem 20. Dezember: Version auf 1.0.0-beta.9.4 erhöhen (Nebenversion, nur Korrekturen und Tests), Pflichtprüfung mit allen fünf Testarten, dann je ein PR pro Moodle-Linie, mergen, Release.

## Offen bei Learnteq

- Release beta.9.3: Die ZIP-Dateien fehlen, weil die Wochenprüfung den Build erst ab dem 13. Dezember 2026 erlaubt. Ab dann die beiden Release-Läufe neu starten oder die ZIP-Dateien von Hand anhängen.
- S1 KI-Anbieter testen, S2 Logo, Farben und Beispielzahlen, S4 alte Zweige löschen, S7 Moodle-Kern der Live-Site aktualisieren, M11 Freigabe für 1.0.0 (siehe `RELEASE-PLAN-1.0.de.md`).

## Testumgebung

Die Cloud-Umgebung „Lyra“ hat ein Setup-Skript: PostgreSQL 17 in Docker (Port 5433), Moodle 5.3 unter `ref/moodle503` (Port 8053, Code aus `lyra`) und Moodle 5.0 unter `ref/moodle500` (Port 8050, Code aus `lyra-500`), dazu die QA-Testdaten aus `tests/qa/fixtures.php`. Nach einem Neustart der Sitzung das Skript erneut ausführen und die beiden PHP-Server starten:

```bash
php -d max_input_vars=5000 -S localhost:8053 -t /home/user/ref/moodle503/public
```

```bash
php -d max_input_vars=5000 -S localhost:8050 -t /home/user/ref/moodle500
```

Die QA-Skripte brauchen axe-core 4.10.3 (wie in `tests/qa/package.json`); neuere Versionen melden zusätzliche Moodle-Kernbefunde.
