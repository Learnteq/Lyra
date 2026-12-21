# Arbeitsstand Lyra

Diese Datei hält fest, wo die Entwicklung steht. Sie wird am Ende jeder Arbeitssitzung aktualisiert und mit gepusht, damit die nächste Sitzung ohne Suchen weitermachen kann.

Stand: 22. Dezember 2026 (beta.9.4 noch nicht veröffentlicht, CI blockiert).

## Zweige

| Zweig | Moodle | Inhalt |
|---|---|---|
| `main` | 5.2 und 5.3 | 1.0.0-beta.9.4 (Version 2026122000), zuletzt PR #74. Enthält den Befund B2 (Mindesthöhe des SCORM-Players) und B1 (Fehler auf der SCORM-Startseite) |
| `MOODLE_500_STABLE` | 5.0 | 1.0.0-beta.9.4+moodle50, zuletzt PR #75. Enthält dieselben Befunde |
| `feature/lyra-width` | 5.2 und 5.3 | PR #76: Reparaturen B1 bis B10, Seitenbreite, SCORM-Player, Admin-Menü, Handy und Dunkelmodus |
| `feature/lyra-width-500` | 5.0 | PR #77: dasselbe für Moodle 5.0 |

Die Wochenzweige `week/beta-9.4` und `week/beta-9.4-500` sind gemergt (PR #69 und #70). Die Releases `v1.0.0-beta.9.4` und `v1.0.0-beta.9.4+moodle50` sind **nicht** angelegt.

## Offene PRs #76 und #77

Inhalt: `CHANGES.md` unter „1.0.0-beta.9.4“ (letzte zwölf Punkte). Befunde mit Schweregrad, Reparatur, Test und der Liste des Nichtgetesteten: `docs/qa/BEFUNDE-beta.9.4-nachtrag.de.md`.

- Beide PRs sind ohne Konflikt mergebar.
- Letzte grüne CI-Läufe: `3e110c3` auf 5.3 (50160596787) und `d84a090` auf 5.0 (50160605318), 17. Dezember 2026.
- Danach kam nur noch die Regel für einen einzelnen überlangen Brotkrumen-Eintrag (`e084d2e` auf 5.3, `3475148` auf 5.0) und Dokumentation. Diese Regel ist live im Browser geprüft, aber nicht in der CI (Befund B10).

## CI blockiert seit 18. Dezember 2026

GitHub beendet seit 18. Dezember 2026, 14:22 UTC, jeden Lauf von `ci.yml` sofort mit `startup_failure`, zuletzt geprüft am 21. Dezember 2026 (Lauf 50928527614).

- An der Workflow-Datei liegt es nach allem, was prüfbar ist, nicht: Sie ist seit 24. November 2026 unverändert, am 17. Dezember liefen die Läufe grün, die festgelegten Actions sind erreichbar.
- Ein anderes Repository der Organisation (`self-service-portal`) bricht seit 19. Dezember 2026 genauso ab. Die Ursache liegt also bei der Organisation.
- Beobachtung, kein Beleg: Die Abrechnung der Organisation weist für Dezember rund 53.000 Actions-Minuten und erstmals Nettokosten aus. Ein erreichtes Budget würde das Verhalten erklären. Die Budget-Einstellungen kann nur ein Admin der Organisation sehen.

Auf diesem Rechner (Windows) gibt es weder Moodle noch Datenbank oder Docker. PHPUnit, Behat und die QA-Skripte laufen nur in der Cloud-Umgebung „Lyra“ (siehe Testumgebung) oder in der CI. Lokal laufen nur `php -l`, `scripts/cleanroom-audit.sh` und `scripts/check-versions.sh`; alle drei sind am 22. Dezember 2026 bestanden.

## Nächste Schritte der Entwicklung

1. Sobald die CI wieder startet: je einen Lauf auf `feature/lyra-width` und `feature/lyra-width-500`. Sind sie grün, ist B10 belegt; den QA-Nachtrag entsprechend ergänzen.
2. PR #76 und #77 mergen (nur auf Anweisung von Learnteq). Erst damit verschwinden B1 und B2 von den Hauptzweigen.
3. Vor dem Release die Pflichtprüfung mit allen fünf Testarten auf genau dem Commit wiederholen (`scripts/release-check.sh` in der Cloud-Umgebung). Die Pflichtprüfung vom 8. Dezember 2026 gilt für den Stand von PR #69 und #70, nicht für die Änderungen danach.
4. Das Datum von beta.9.4 in `CHANGES.md` (20. Dezember 2026) und die Wochenregel in `VERSIONING.de.md` prüfen, bevor die Releases angelegt werden: Der Termin ist verstrichen, ohne dass veröffentlicht wurde.
5. Neue Änderungen danach auf neuen Wochenzweigen für die nächste Beta sammeln.

## Offen bei Learnteq

- GitHub Actions: Budget und Abrechnung der Organisation prüfen (siehe oben). Ohne CI ist kein Merge und kein Release belegbar.
- Freigabe zum Mergen von PR #76 und #77 und zum Anlegen der Releases für beta.9.4.
- Release beta.9.3: Die ZIP-Dateien fehlen weiter (beide Release-Läufe vom 2. Dezember 2026 sind fehlgeschlagen). Die Läufe neu starten oder die ZIP-Dateien von Hand anhängen, sobald die CI wieder läuft.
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
