# QA-Berichte je Release

Für jedes Release, das auf eine Produktivumgebung geht, liegt hier ein QA-Bericht: `QA-<Version>.de.md` (zum Beispiel `QA-1.0.0-beta.9.2.de.md`, für den Moodle-5.0-Zweig `QA-1.0.0-beta.9.2+moodle50.de.md`). Bei jedem Major-Release (neue erste Ziffer, zum Beispiel 2.0.0) ist der Bericht zusätzlich Teil der Release-Notizen.

## So entsteht ein Bericht

1. Testsite auf den Stand des Release-Zweigs bringen (Plugins, Upgrade, Caches leeren).
2. Testdaten anlegen: `php tests/qa/fixtures.php --moodle=<Moodle-Pfad> --course=<Kurs-ID>`; die IDs in die QA-Konfiguration eintragen.
3. Volle CI-Matrix auf GitHub starten ("Run workflow" mit `full`) und die Lauf-ID notieren.
4. Alle fünf Testarten ausführen, der Bericht wird geschrieben:

   ```bash
   MOODLE_DIR=<Moodle-Pfad> LYRA_QA_CONFIG=<config.json> BEHAT_CONFIG=<behat.yml> CI_RUN=<Lauf-ID> scripts/release-check.sh
   ```

5. Für beide Zweige (aktuelle Moodle-Version und Moodle 5.0) je einmal.

## Regeln

- **Ohne bestandenen Bericht kein Release** (Regel 7 in `docs/VERSIONING.de.md`).
- **Befunde werden repariert**, nicht ausgeblendet: Fehler beheben, einen Test ergänzen, der den Fehler erkennt (der Test muss ohne die Korrektur fehlschlagen), dann den Lauf wiederholen, bis alles bestanden ist.
- Fehlalarme werden nicht weggefiltert, sondern im Test korrigiert (zum Beispiel ein falsches Erkennungsmerkmal), und die Korrektur wird mit einer Gegenprobe abgesichert.
- Der Bericht nennt Stand (Commit), Testsite, Moodle- und PHP-Version und jede einzelne Prüfung.
