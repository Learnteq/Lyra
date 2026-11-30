# QA-Bericht Lyra 1.0.0-beta.9.2 (Vorabprüfung vor der Versionserhöhung)

Erzeugt von `scripts/release-check.sh` am 24.11.2026 23:16 gegen die Testsite http://localhost:8053 (Moodle 5.3+ (Build: 20261030), PHP 8.3.6), Stand 9735bc8 auf `week/2026-12-06`.

**Ergebnis: alle Prüfungen bestanden.** Das Release darf veröffentlicht werden (Regel 7 in `docs/VERSIONING.de.md`).

| Testart | Prüfung | Ergebnis | Zusammenfassung |
|---|---|---|---|
| Unit | PHPUnit block_lyra_testsuite | bestanden | OK (1 test, 3 assertions) |
| Unit | PHPUnit local_lyra_testsuite | bestanden | OK (46 tests, 777 assertions) |
| Unit | PHPUnit theme_lyra_testsuite | bestanden | OK (55 tests, 735 assertions) |
| Unit | PHPUnit tiny_lyra_testsuite | bestanden | OK (1 test, 4 assertions) |
| Integration | Behat (Lyra, ohne JavaScript) | bestanden | 15 scenarios (15 passed) |
| Integration | Volle CI-Matrix (Lauf 45464280832) | bestanden | success: 39 |
| End-to-End | Barrierefreiheit (axe, hell und dunkel) | bestanden | 10 pages x 2 colour schemes: 0 violations  |
| End-to-End | Barrierefreiheit (axe, Handybreite) | bestanden | 10 pages x 2 colour schemes (phone width): 0 violations  |
| End-to-End | Tastaturbedienung | bestanden | 7 Abläufe in Ordnung, 0 Befunde |
| End-to-End | Kernabläufe Lernende und Builder | bestanden | 19 Prüfungen, 0 fehlgeschlagen |
| Performance | Budget (CSS, Schriften, Antwortzeit, keine externen Anfragen) | bestanden | 13 Prüfungen, 0 über Budget |
| Performance | Lasttest | bestanden | 4 Seiten ohne Fehler |
| Sicherheit | Zugriffsrechte und Eingaben | bestanden | 49 Prüfungen, 0 Befunde |
| Sicherheit | Clean-Room-Audit | bestanden | Clean room audit passed. |
| Sicherheit | Abhängigkeiten (npm audit) | bestanden | found 0 vulnerabilities |

## Verlauf und behobene Befunde

| Lauf | Ergebnis | Befund | Behebung |
|---|---|---|---|
| 1 (24.11.2026) | 14 von 15 bestanden | Kernabläufe Builder: Editor zeigte 0 Bereiche, Muster nicht in der Bibliothek (3 Schritte). Kein JavaScript-Fehler; einzeln und mit leeren Caches nicht reproduzierbar, also Zeitpunkt unter Last: der Test wartete fest 2,5 Sekunden | Test wartet jetzt auf den Zustand (Editor geladen, Bibliothek befüllt, Muster eingefügt) statt auf feste Zeiten und speichert bei Fehlschlag ein Bildschirmfoto für den Bericht (`tests/qa/e2e.js`) |
| 2 (24.11.2026) | 15 von 15 bestanden | keiner | |

Weitere Befunde dieser Woche, vor dem Lauf behoben und mit Tests abgesichert:

- Sicherheits-Suite: vier Erkennungsmerkmale passten nicht zur Seite, die Prüfung hätte dort nichts geprüft. Gefunden durch die neue Gegenprobe als Admin; Merkmale korrigiert, die Gegenprobe läuft in jedem Lauf mit.
- Vorlagen-Formular: Auswahl nur noch mit gültigem Namen und Formularprüfung (`tests/form/page_form_test.php`; der Test schlägt ohne die Prüfung fehl).
- CI: Die Frühwarnung gegen die nächste Moodle-Version installierte den Builder nicht mit; behoben, Lauf grün.
