# Lyra by Learnteq

Modernes, schnelles und upgrade-sicheres Theme für Moodle, mit visuellem Page Builder,
Live-Customizer und Editor-Erweiterung.

> **Dies ist der Zweig `MOODLE_500_STABLE` für Moodle 5.0 und 5.1.** Für Moodle 5.2 und 5.3
> gilt der Hauptzweig `main`. Releases dieses Zweigs tragen den Zusatz `+moodle50`
> (zum Beispiel `1.0.0-beta.4+moodle50`). Funktionen und Korrekturen entstehen zuerst in
> `main` und werden hierher übernommen.

Entwickelt von der Learnteq UG (haftungsbeschränkt), Stuttgart. Lizenz: GNU GPL v3 oder später.

## Bestandteile

| Komponente | Verzeichnis im Repository | Installationsort in Moodle | Status |
|---|---|---|---|
| `theme_lyra` | `theme/lyra` | `theme/lyra` | 1.0.0-beta.4+moodle50 |
| `local_lyra` | `local/lyra` | `local/lyra` | 1.0.0-beta.4+moodle50 |
| `block_lyra` | `blocks/lyra` | `blocks/lyra` | 1.0.0-beta.4+moodle50 |
| `tiny_lyra` | `tiny/lyra` | `lib/editor/tiny/plugins/lyra` | 1.0.0-beta.4+moodle50 |

Das Theme funktioniert vollständig ohne die anderen drei Komponenten.

## Voraussetzungen

* Moodle 5.0 oder 5.1
* PHP 8.2, 8.3 oder 8.4
* PostgreSQL ab 14 (Moodle 5.0) oder ab 15 (Moodle 5.1), MariaDB ab 10.11 oder MySQL ab 8.4

Hinweis: Moodle 5.0 und 5.1 sind keine Langzeit-Releases und erhalten nur begrenzt Sicherheitsupdates
(siehe https://moodledev.io/general/releases). Ein Update auf Moodle 5.2 oder 5.3 mit dem Hauptzweig
von Lyra wird empfohlen.

## Installation

1. ZIP `theme_lyra-<version>.zip` unter *Website-Administration > Plugins > Plugin installieren* hochladen
   oder den Ordner `theme/lyra` in Moodle kopieren: bei Moodle 5.0 nach `theme/lyra`, bei Moodle 5.1 nach `public/theme/lyra`.
2. Upgrade bestätigen (oder `php admin/cli/upgrade.php`).
3. Unter *Darstellung > Themes* das Theme **Lyra** auswählen.
4. Der **Einrichtungsassistent** erscheint als Hinweis unten rechts: Logo, Skin, Markenfarbe,
   Header und Login wählen, fertig. Er ist jederzeit unter `/theme/lyra/setup.php` erreichbar.
5. Optional: Dark Mode unter *Darstellung > Boost > Farbmodi* aktivieren. Lyra nutzt den Moodle-Mechanismus.

Ausführliche Anleitung für Administrator:innen: [docs/ADMIN-GUIDE.de.md](docs/ADMIN-GUIDE.de.md).
Anleitung für Lernende, zum Weitergeben an Teilnehmende: [docs/LEARNER-GUIDE.de.md](docs/LEARNER-GUIDE.de.md).
Anleitung für den Lyra Builder, den Inhaltsblock und die Texteditor-Bausteine (für Admins, Redaktion und Lehrende): [docs/BUILDER-GUIDE.de.md](docs/BUILDER-GUIDE.de.md).
Kurzanleitung für Lehrende (2 Seiten: Begrüßung, Events, Lyra-Bausteine): [docs/TEACHER-GUIDE.de.md](docs/TEACHER-GUIDE.de.md).
English short guide for administrators: [docs/ADMIN-GUIDE.en.md](docs/ADMIN-GUIDE.en.md).

## Für Entwickler:innen

* Architektur und Entscheidungen: [docs/adr/0001-architecture.md](docs/adr/0001-architecture.md)
* Eigene Erweiterungen und Tokens: [docs/DEVELOPER-GUIDE.md](docs/DEVELOPER-GUIDE.md)
* Kompatibilität und Overrides: [COMPATIBILITY.md](COMPATIBILITY.md)
* Checkliste für neue Moodle-Versionen: [UPGRADING.md](UPGRADING.md)
* Änderungen: [CHANGES.md](CHANGES.md)

### Hilfsskripte

| Skript | Zweck |
|---|---|
| `scripts/build-zips.sh` | Erzeugt installierbare ZIPs je Komponente in `dist/` |
| `scripts/cleanroom-audit.sh` | Volltextsuche nach fremden Marken, Gedankenstrichen und unerlaubten externen URLs |
| `scripts/rename-prefix.sh` | Benennt alle Komponenten auf das Präfix `ltlyra` um, falls die Namen im Plugin-Verzeichnis vergeben sind |

## Qualität

Tests, Barrierefreiheits-Audit, Lighthouse, Performance-Budget und Sicherheitsprüfung: siehe [docs/QA-REPORT.de.md](docs/QA-REPORT.de.md). Unterstützte Plattformen: [COMPATIBILITY.md](COMPATIBILITY.md).
Vor dem Echtbetrieb: Prüfung auf einer Kopie der eigenen Site nach [docs/STAGING-TEST.de.md](docs/STAGING-TEST.de.md).
Sicherheitslücken melden: [SECURITY.md](SECURITY.md). GitHub-Einstellungen für Kosten und Sicherheit: [docs/GITHUB-SETTINGS.de.md](docs/GITHUB-SETTINGS.de.md).

## Datenschutz

Lyra lädt im Standard keine externen Ressourcen: Schriften werden mitgeliefert, es gibt kein
CDN und kein Tracking. Das Theme speichert nur die Nutzerpräferenz für den Fokus-Modus
(Privacy-API-Export vorhanden).

## Lizenz und Schriften

* Code: GNU GPL v3 oder später, siehe [LICENSE](LICENSE).
* Schriften: Poppins (Learnteq-Hausschrift), Fraunces und Atkinson Hyperlegible Next, SIL Open Font License 1.1
  (Lizenztexte in `theme/lyra/fonts/`). Für Lyra auf Latin und Latin Extended reduziert.
