# Deployment: Lyra

Stand: 15.12.2026, geprüft am Repository und am Server. Bei jeder Änderung am Ablauf diese Datei im selben Pull Request anpassen.

## Kurz

Moodle-Plugins ohne eigenen Server. Ausgeliefert wird ein GitHub-Release; beim Veröffentlichen baut `release.yml` die vier ZIP-Dateien mit Prüfsummen und hängt sie an.

```bash
gh release create vX.Y.Z -R Learnteq/Lyra --target main --title "Lyra X.Y.Z" --notes "Siehe CHANGES.md"
gh run watch -R Learnteq/Lyra
```

Vorabversionen zusätzlich mit `--prerelease`. Dateien für einen vorhandenen Tag neu bauen: `gh workflow run release.yml -R Learnteq/Lyra -f tag=vX.Y.Z`.

## Ablauf

1. Versionen und `CHANGES.md` auf `main`; Prüfung: `scripts/check-versions.sh vX.Y.Z`.
2. Offene Punkte in [docs/RELEASE-PLAN-1.0.de.md](docs/RELEASE-PLAN-1.0.de.md) beachten. 1.0.0 erst nach ausdrücklicher Freigabe.
3. Release veröffentlichen (Befehle oben).
4. Prüfen: `gh release view vX.Y.Z -R Learnteq/Lyra`, vier ZIP-Dateien und `SHA256SUMS.txt` vorhanden.

Einspielen und Aktualisieren: [docs/ADMIN-GUIDE.de.md](docs/ADMIN-GUIDE.de.md) und [UPGRADING.md](UPGRADING.md). Vorher Datenbank und Dateien des Moodle sichern. Einen veröffentlichten Tag nicht verschieben; Fehler mit einer neuen Version beheben.

## Regeln

- Ausliefern nur auf ausdrückliche Anweisung. Merge, Tag und Release sind keine Anweisung zum Ausliefern auf einen Server.
- Vor jeder Produktivsetzung laufen auf genau diesem Commit Unit-, Integrations-, End-to-End-, Performance- und Sicherheitstests. Kein offener kritischer, hoher oder mittlerer Befund.
- Keine Passwörter, Schlüssel oder Tokens in dieses Repository, in Issues oder in Chats.
- Auf einem neuen Rechner genügt `gh auth login` mit einem Konto, das Zugriff auf die Organisation Learnteq hat.
