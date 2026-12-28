# QA-Bericht Lyra 1.0.0-beta.9.5+moodle50

Erzeugt von `scripts/release-check.sh` am 28.12.2026 16:32 gegen die Testsite http://localhost:8060 (Moodle 5.0.12 (Build: 20261112), PHP 8.4.27), Stand 4ba790c auf `docs/qa-beta-9.5-500`.

**Ergebnis: 2 Prüfung(en) fehlgeschlagen.** Kein Release, bis die Befunde behoben und alle Prüfungen erneut bestanden sind.

| Testart | Prüfung | Ergebnis | Zusammenfassung |
|---|---|---|---|
| Unit | PHPUnit block_lyra_testsuite | bestanden | OK (1 test, 3 assertions) |
| Unit | PHPUnit local_lyra_testsuite | bestanden | OK (67 tests, 875 assertions) |
| Unit | PHPUnit theme_lyra_testsuite | bestanden | OK (60 tests, 808 assertions) |
| Unit | PHPUnit tiny_lyra_testsuite | bestanden | OK (1 test, 4 assertions) |
| Integration | Behat (Lyra, ohne JavaScript) | bestanden | 15 scenarios (15 passed) |
| Integration | Volle CI-Matrix (Lauf 51982146869) | bestanden | skipped: 1, success: 38 |
| End-to-End | Barrierefreiheit (axe, hell und dunkel) | bestanden | 10 pages x 2 colour schemes: 0 violations  |
| End-to-End | Barrierefreiheit (axe, Handybreite) | bestanden | 10 pages x 2 colour schemes (phone width): 0 violations  |
| End-to-End | Tastaturbedienung | bestanden | 7 Abläufe in Ordnung, 0 Befunde |
| End-to-End | Kernabläufe Lernende, Lehrende und Builder | **fehlgeschlagen** | 8 Abläufe in Ordnung, 7 Befunde |
| End-to-End | Speichern in Builder und Customizer | bestanden | 7 Prüfungen, 0 fehlgeschlagen |
| Performance | Budget (CSS, Schriften, Antwortzeit, keine externen Anfragen) | **fehlgeschlagen** | 13 Prüfungen, 4 über Budget |
| Performance | Lasttest | bestanden | 4 Seiten ohne Fehler |
| Sicherheit | Zugriffsrechte und Eingaben | bestanden | 49 Prüfungen, 0 Befunde |
| Sicherheit | Clean-Room-Audit | bestanden | Clean room audit passed. |
| Sicherheit | Abhängigkeiten (npm audit) | bestanden | found 0 vulnerabilities |

## Befunde

### Kernabläufe Lernende, Lehrende und Builder

```
node:internal/process/promises:394
    triggerUncaughtException(err, true /* fromPromise */);
    ^

page.goto: Timeout 30000ms exceeded.
Call log:
[2m  - navigating to "http://localhost:8060/mod/assign/view.php?id=2&action=editsubmission", waiting until "load"[22m

    at C:\Projekti\Learnteq\_lyra-testsite\repo50\tests\qa\e2e.js:73:23 {
  log: [
    '  - navigating to "http://localhost:8060/mod/assign/view.php?id=2&action=editsubmission", waiting until "load"'
  ],
  name: 'TimeoutError'
}

Node.js v24.20.0
```

### Budget (CSS, Schriften, Antwortzeit, keine externen Anfragen)

```
FAIL /: Antwortzeit: Median 311 ms, p95 459 ms (Budget 400 ms)
FAIL /local/lyra/catalogue.php: Antwortzeit: Median 379 ms, p95 1052 ms (Budget 400 ms)
FAIL /local/lyra/page.php?slug=kursstart: Antwortzeit: Median 251 ms, p95 427 ms (Budget 400 ms)
FAIL /login/index.php: Antwortzeit: Median 212 ms, p95 506 ms (Budget 400 ms)
13 Prüfungen, 4 über Budget
```

