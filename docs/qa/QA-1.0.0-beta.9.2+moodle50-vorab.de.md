# QA-Bericht Lyra 1.0.0-beta.9.2+moodle50 (Vorabprüfung vor der Versionserhöhung)

Erzeugt von `scripts/release-check.sh` am 24.11.2026 23:23 gegen die Testsite http://localhost:8050 (Moodle 5.0.11 (Build: 20261005), PHP 8.3.6), Stand 3505c97 auf `week/2026-12-06-500`.

**Ergebnis: alle Prüfungen bestanden.** Das Release darf veröffentlicht werden (Regel 7 in `docs/VERSIONING.de.md`).

| Testart | Prüfung | Ergebnis | Zusammenfassung |
|---|---|---|---|
| Unit | PHPUnit block_lyra_testsuite | bestanden | OK (1 test, 3 assertions) |
| Unit | PHPUnit local_lyra_testsuite | bestanden | OK (46 tests, 777 assertions) |
| Unit | PHPUnit theme_lyra_testsuite | bestanden | OK (55 tests, 741 assertions) |
| Unit | PHPUnit tiny_lyra_testsuite | bestanden | OK (1 test, 4 assertions) |
| Integration | Volle CI-Matrix (Lauf 45464286939) | bestanden | skipped: 1, success: 38 |
| End-to-End | Barrierefreiheit (axe, hell und dunkel) | bestanden | 10 pages x 2 colour schemes: 0 violations  |
| End-to-End | Barrierefreiheit (axe, Handybreite) | bestanden | 10 pages x 2 colour schemes (phone width): 0 violations  |
| End-to-End | Tastaturbedienung | bestanden | 7 Abläufe in Ordnung, 0 Befunde |
| End-to-End | Kernabläufe Lernende und Builder | bestanden | 19 Prüfungen, 0 fehlgeschlagen |
| Performance | Budget (CSS, Schriften, Antwortzeit, keine externen Anfragen) | bestanden | 13 Prüfungen, 0 über Budget |
| Performance | Lasttest | bestanden | 4 Seiten ohne Fehler |
| Sicherheit | Zugriffsrechte und Eingaben | bestanden | 49 Prüfungen, 0 Befunde |
| Sicherheit | Clean-Room-Audit | bestanden | Clean room audit passed. |
| Sicherheit | Abhängigkeiten (npm audit) | bestanden | found 0 vulnerabilities |

