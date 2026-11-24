# Versionen und Release-Arten

Lyra nutzt semantische Versionsnummern: **MAJOR.MINOR.PATCH**, bei Vorabversionen mit Zusatz (`-beta.8`). Der Zweig für Moodle 5.0 hängt `+moodle50` an.

## Welche Art von Release ist es?

| Art | Beispiel | Wann | Reife in Moodle |
|---|---|---|---|
| Vorabversion (Beta, RC) | `1.0.0-beta.9` → `1.0.0-beta.9.1` → `1.0.0-beta.9.2` | Die Version ist noch nicht freigegeben. Jede Woche zählt nur die Nummer hoch | `MATURITY_BETA` bzw. `MATURITY_RC` |
| Stabile Version nach Vorabversionen | `1.0.0-beta.8` → `1.0.0` | Erst wenn im Release-Plan (`RELEASE-PLAN-1.0.de.md`, Abschnitt 1) **kein Punkt mehr offen** ist | `MATURITY_STABLE` |
| Patch | `1.0.0` → `1.0.1` | Nur Fehlerkorrekturen, keine neuen Funktionen, keine neuen Einstellungen | `MATURITY_STABLE` |
| Minor | `1.0.1` → `1.1.0` | Neue Funktionen, alles Bestehende funktioniert weiter | `MATURITY_STABLE` |
| Major | `1.4.0` → `2.0.0-beta.1` → `2.0.0` | Änderungen, die Bestehendes brechen (Einstellungen, Vorlagen, APIs). Beginnt immer mit einer Vorabversion | erst Beta, dann `MATURITY_STABLE` |

## Feste Regeln

1. **Kein Sprung zur stabilen Version ohne Freigabe.** Solange im Release-Plan ein Muss-Punkt "offen" ist, bleibt das Wochen-Release eine Vorabversion (nächste Beta oder RC).
2. Vorabversionen zählen lückenlos: `beta.7`, `beta.8`, `beta.9` oder der Wechsel `beta.8` → `rc.1`. Bis zur stabilen Version sind auch Unterschritte erlaubt: `beta.9` → `beta.9.1` → `beta.9.2` (danach `beta.9.3` oder `beta.10`). Learnteq arbeitet bis 1.0.0 mit diesen Unterschritten.
3. Keine Version wird zweimal veröffentlicht, keine Version wird übersprungen.
4. Eine neue Version beginnt erst, wenn die laufende Vorabreihe abgeschlossen ist (erst `1.0.0`, dann `1.0.1` oder `1.1.0`).
5. Release-Name, Reife und der oberste Abschnitt in `CHANGES.md` passen immer zusammen; alle vier Plugins haben dieselbe Versionsnummer.
6. **Ein Release pro Woche.** Das Datum eines neuen Releases in `CHANGES.md` liegt mindestens 7 Tage nach dem vorherigen, und der Tag darf nicht vor diesem Datum veröffentlicht werden. Korrekturen innerhalb der Woche sammeln sich im Wochenzweig (`week/JJJJ-MM-TT`) und erscheinen mit dem nächsten Wochen-Release.

7. **Vor jedem Produktiv-Release laufen alle fünf Testarten**, auf Moodle 5.0 und auf der aktuellen Moodle-Version, und alle sind grün. `scripts/release-check.sh` führt alle Prüfungen aus und schreibt den QA-Bericht `docs/qa/QA-<Version>.de.md` (Ablauf: `docs/qa/README.md`). Befunde werden repariert und mit einem Test abgesichert, dann wird der Lauf wiederholt. Ohne bestandenen Bericht kein Release.

| Testart | Was | Werkzeug |
|---|---|---|
| Unit-Tests | Alle PHPUnit-Suiten der vier Plugins | `vendor/bin/phpunit --testsuite <plugin>_testsuite` |
| Integrationstests | Installation, Code-Prüfungen, PHPUnit und Behat in frischer Moodle-Umgebung mit echter Datenbank, volle CI-Matrix (alle Moodle-Versionen, PHP 8.3 und 8.4, PostgreSQL, MariaDB, MySQL, Chrome und Firefox) | GitHub Actions, "Run workflow" mit `full` |
| End-to-End-Tests | Barrierefreiheit (hell, dunkel, Handy), Tastaturbedienung, Kernabläufe im echten Browser: Anmelden, Kurs, Aktivitäten, Test, Builder (Vorlage wählen, Bereich einfügen, Variante ändern, speichern) | `tests/qa/axe.js`, `tests/qa/keyboard.js`, Ablaufskripte |
| Performance-Tests | Antwortzeiten und Durchsatz öffentlicher Seiten, Seitengewicht (CSS, JS, Schriften, Bilder), Lighthouse | `tests/qa/load.js`, Lighthouse |
| Sicherheitstests | Rechte je Rolle (Gast, Lernende, Lehrende) auf allen geschützten Seiten und Web-Diensten, Angriffswerte (XSS, ungültige Werte, manipulierte Formulare), Code-Audit der Änderungen, Abhängigkeiten, Clean-Room-Audit | Prüfskripte, `npm audit`, `scripts/cleanroom-audit.sh` |

## Automatische Prüfung

`scripts/check-versions.sh` prüft alle Regeln gegen den vorherigen Abschnitt in `CHANGES.md` und meldet die Art des Releases:

```
Release type: pre-release (beta.7 to beta.8), after 1.0.0-beta.7
OK: release 1.0.0-beta.8, version 2026111500
```

Die Prüfung läuft in jedem Pull Request (CI) und beim Veröffentlichen eines Releases. Ein falscher Sprung, zum Beispiel `1.0.0` mit offenen Punkten im Release-Plan, oder ein zweites Release in derselben Woche lässt beide fehlschlagen.
