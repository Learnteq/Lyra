# QA-Bericht Lyra 1.0.0-beta.9.5

Erzeugt von `scripts/release-check.sh` am 28.12.2026 21:11 gegen die Testsite http://127.0.0.1:8063 (Moodle 5.3.2+ (Build: 20261215), PHP 8.4.27), Stand b86bf03 auf `docs/qa-beta-9.5-rerun`.

**Ergebnis: alle Prüfungen bestanden.** Das Release darf veröffentlicht werden (Regel 7 in `docs/VERSIONING.de.md`).

| Testart | Prüfung | Ergebnis | Zusammenfassung |
|---|---|---|---|
| Unit | PHPUnit block_lyra_testsuite | bestanden | OK (1 test, 3 assertions) |
| Unit | PHPUnit local_lyra_testsuite | bestanden | OK (67 tests, 875 assertions) |
| Unit | PHPUnit theme_lyra_testsuite | bestanden | OK (60 tests, 802 assertions) |
| Unit | PHPUnit tiny_lyra_testsuite | bestanden | OK (1 test, 4 assertions) |
| Integration | Behat (Lyra, ohne JavaScript) | bestanden | 15 scenarios (15 passed) |
| Integration | Volle CI-Matrix (Lauf 51982143376) | bestanden | success: 39 |
| End-to-End | Barrierefreiheit (axe, hell und dunkel) | bestanden | 10 pages x 2 colour schemes: 0 violations  |
| End-to-End | Barrierefreiheit (axe, Handybreite) | bestanden | 10 pages x 2 colour schemes (phone width): 0 violations  |
| End-to-End | Tastaturbedienung | bestanden | 7 Abläufe in Ordnung, 0 Befunde |
| End-to-End | Kernabläufe Lernende, Lehrende und Builder | bestanden | 33 Prüfungen, 0 fehlgeschlagen |
| End-to-End | Speichern in Builder und Customizer | bestanden | 7 Prüfungen, 0 fehlgeschlagen |
| Performance | Budget (CSS, Schriften, Antwortzeit, keine externen Anfragen) | bestanden | 13 Prüfungen, 0 über Budget |
| Performance | Lasttest | bestanden | 4 Seiten ohne Fehler |
| Sicherheit | Zugriffsrechte und Eingaben | bestanden | 49 Prüfungen, 0 Befunde |
| Sicherheit | Clean-Room-Audit | bestanden | Clean room audit passed. |
| Sicherheit | Abhängigkeiten (npm audit) | bestanden | found 0 vulnerabilities |

