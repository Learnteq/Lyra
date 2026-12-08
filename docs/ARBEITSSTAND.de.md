# Arbeitsstand Lyra

Diese Datei hält fest, wo die Entwicklung steht. Sie wird am Ende jeder Arbeitssitzung aktualisiert und mit gepusht, damit die nächste Sitzung ohne Suchen weitermachen kann.

Stand: 8. Dezember 2026, abends (beta.9.4 vorbereitet).

## Zweige

| Zweig | Moodle | Inhalt |
|---|---|---|
| `main` | 5.2 und 5.3 | 1.0.0-beta.9.3 (Version 2026121300), zuletzt PR #67 |
| `MOODLE_500_STABLE` | 5.0 | 1.0.0-beta.9.3+moodle50, zuletzt PR #68 |
| `week/beta-9.4` | 5.2 und 5.3 | 1.0.0-beta.9.4 (Version 2026122000), Pflichtprüfung bestanden, PR angelegt |
| `week/beta-9.4-500` | 5.0 | 1.0.0-beta.9.4+moodle50, Pflichtprüfung bestanden, PR angelegt |

Regel: Änderungen sammeln sich auf den beiden Wochenzweigen. Ein PR pro Moodle-Linie erst vor dem Wochen-Release, damit die GitHub Actions nicht für jede Kleinigkeit laufen.

## Geplant als 1.0.0-beta.9.4 (20. Dezember 2026)

Alles steht in `CHANGES.md` unter „1.0.0-beta.9.4“.

Schon auf `main` und `MOODLE_500_STABLE` gemergt (PR #61 bis #68):

- Builder-Editor auf dem Handy: Werkzeugleiste in zwei Zeilen.
- Bewertungsansicht auf dem Tablet: Nutzerauswahl bleibt schmal, Leiste unten wächst nach oben.
- QA: E2E für Abgabe, Test und Forum; Testdaten für frische Sites.

Auf den Wochenzweigen, mit diesem PR:

- Abgabenübersicht: Tabelle scrollt in der Inhaltskarte, Filterleiste bricht um, klebende Kopfzeile verdeckt die erste Abgabe nicht mehr.
- Bewertungsansicht auf dem Handy: Pfeile und Nutzersuche in einer Zeile, 44 px Tippfläche.
- Bewerterübersicht: Inhaltskarte wächst mit der Tabelle.
- Tabellen auf dem Handy: Screenreader-Texte verbreitern die Seite nicht mehr.
- Notenübersicht im Dunkelmodus lesbar, Aktivitätssymbole sichtbar.
- QA: E2E für Note, Feedback, Notenübersicht und Datei-Upload (33 Prüfungen je Version), Dunkelmodus wird im axe-Lauf wirklich geprüft, Touren werden geschlossen.

Geprüft am 8. Dezember 2026 auf frischen Testsites (Moodle 5.3 und 5.0): E2E 33 von 33, axe hell und dunkel auf 20 Seiten ohne Lyra-Befund, Tastatur auf 20 Seiten ohne Befund, Clean-Room-Audit bestanden. Details: `docs/QA-REPORT.de.md`, Abschnitt „Zwischenprüfung im Wochenzweig für 1.0.0-beta.9.4“.

## Nächste Schritte der Entwicklung

1. PRs für beta.9.4 mergen, sobald die CI grün ist.
2. Am 20. Dezember 2026 (nicht früher, Wochenregel): Release `v1.0.0-beta.9.4` auf `main` und `v1.0.0-beta.9.4+moodle50` auf `MOODLE_500_STABLE` anlegen; der Workflow baut die ZIP-Dateien.
3. Neue Änderungen danach auf neuen Wochenzweigen für beta.9.5 (27. Dezember 2026) sammeln.

Pflichtprüfung beta.9.4 am 8. Dezember 2026: alle 15 Prüfungen je Moodle-Linie bestanden (`docs/qa/QA-1.0.0-beta.9.4-vorab.de.md`, `docs/qa/QA-1.0.0-beta.9.4+moodle50-vorab.de.md`), volle CI-Matrix Läufe 48118811359 und 48118817400, Update von beta.9.3 auf beta.9.4 auf beiden Testsites ohne Fehler.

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

Für `scripts/release-check.sh` brauchen die Testsites PHPUnit und Behat: Einträge `phpunit_*` und `behat_*` in `config.php`, `composer install`, eine Datei `composer.phar` im Moodle-Ordner (Moodle lädt sie sonst von einem gesperrten Server), das Sprachpaket `en_AU.UTF-8` und je einen zweiten PHP-Server für Behat (Port 8153 und 8150). Die QA-Skripte brauchen axe-core 4.10.3 (wie in `tests/qa/package.json`); neuere Versionen melden zusätzliche Moodle-Kernbefunde.
