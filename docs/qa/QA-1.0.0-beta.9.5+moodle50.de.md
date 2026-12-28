# QA-Bericht Lyra 1.0.0-beta.9.5+moodle50

Erzeugt von `scripts/release-check.sh` am 28.12.2026 21:43 gegen die Testsite http://127.0.0.1:8060 (Moodle 5.0.12 (Build: 20261112), PHP 8.4.27), Stand 8d9932d auf `docs/qa-beta-9.5-500-rerun`.

**Ergebnis: 4 Prüfung(en) fehlgeschlagen.** Kein Release, bis die Befunde behoben und alle Prüfungen erneut bestanden sind.

| Testart | Prüfung | Ergebnis | Zusammenfassung |
|---|---|---|---|
| Unit | PHPUnit block_lyra_testsuite | bestanden | OK (1 test, 3 assertions) |
| Unit | PHPUnit local_lyra_testsuite | bestanden | OK (67 tests, 875 assertions) |
| Unit | PHPUnit theme_lyra_testsuite | bestanden | OK (60 tests, 808 assertions) |
| Unit | PHPUnit tiny_lyra_testsuite | bestanden | OK (1 test, 4 assertions) |
| Integration | Behat (Lyra, ohne JavaScript) | bestanden | 15 scenarios (15 passed) |
| Integration | Volle CI-Matrix (Lauf 51982146869) | bestanden | skipped: 1, success: 38 |
| End-to-End | Barrierefreiheit (axe, hell und dunkel) | **fehlgeschlagen** | 0 Abläufe in Ordnung, 8 Befunde |
| End-to-End | Barrierefreiheit (axe, Handybreite) | bestanden | 10 pages x 2 colour schemes (phone width): 0 violations  |
| End-to-End | Tastaturbedienung | bestanden | 7 Abläufe in Ordnung, 0 Befunde |
| End-to-End | Kernabläufe Lernende, Lehrende und Builder | **fehlgeschlagen** | 1 Abläufe in Ordnung, 7 Befunde |
| End-to-End | Speichern in Builder und Customizer | bestanden | 7 Prüfungen, 0 fehlgeschlagen |
| Performance | Budget (CSS, Schriften, Antwortzeit, keine externen Anfragen) | bestanden | 13 Prüfungen, 0 über Budget |
| Performance | Lasttest | **fehlgeschlagen** | 3 Seiten ohne Fehler |
| Sicherheit | Zugriffsrechte und Eingaben | **fehlgeschlagen** | 0 Abläufe in Ordnung, 8 Befunde |
| Sicherheit | Clean-Room-Audit | bestanden | Clean room audit passed. |
| Sicherheit | Abhängigkeiten (npm audit) | bestanden | found 0 vulnerabilities |

## Befunde

### Barrierefreiheit (axe, hell und dunkel)

```
node:internal/process/promises:394
    triggerUncaughtException(err, true /* fromPromise */);
    ^

page.goto: Timeout 30000ms exceeded.
Call log:
[2m  - navigating to "http://127.0.0.1:8060/login/index.php", waiting until "load"[22m

    at login (C:\Projekti\Learnteq\_lyra-testsite\repo50\tests\qa\lib.js:87:16)
    at C:\Projekti\Learnteq\_lyra-testsite\repo50\tests\qa\axe.js:43:23 {
  log: [
    '  - navigating to "http://127.0.0.1:8060/login/index.php", waiting until "load"'
  ],
  name: 'TimeoutError'
}

Node.js v24.20.0
```

### Kernabläufe Lernende, Lehrende und Builder

```
node:internal/process/promises:394
    triggerUncaughtException(err, true /* fromPromise */);
    ^

page.goto: Timeout 30000ms exceeded.
Call log:
[2m  - navigating to "http://127.0.0.1:8060/my/", waiting until "load"[22m

    at C:\Projekti\Learnteq\_lyra-testsite\repo50\tests\qa\e2e.js:63:40 {
  log: [
    '  - navigating to "http://127.0.0.1:8060/my/", waiting until "load"'
  ],
  name: 'TimeoutError'
}

Node.js v24.20.0
```

### Lasttest

```
/ {"perSecond":7.8,"medianMs":603,"p95Ms":1012,"errors":0}
/local/lyra/page.php?slug=kursstart {"perSecond":8.7,"medianMs":498,"p95Ms":812,"errors":0}
/local/lyra/catalogue.php {"perSecond":11.1,"medianMs":662,"p95Ms":1118,"errors":0}
/login/index.php {"perSecond":0.3,"medianMs":723,"p95Ms":80830,"errors":2}
```

### Zugriffsrechte und Eingaben

```
node:internal/process/promises:394
    triggerUncaughtException(err, true /* fromPromise */);
    ^

page.goto: Timeout 30000ms exceeded.
Call log:
[2m  - navigating to "http://127.0.0.1:8060/login/index.php", waiting until "load"[22m

    at login (C:\Projekti\Learnteq\_lyra-testsite\repo50\tests\qa\lib.js:87:16)
    at C:\Projekti\Learnteq\_lyra-testsite\repo50\tests\qa\security.js:47:19 {
  log: [
    '  - navigating to "http://127.0.0.1:8060/login/index.php", waiting until "load"'
  ],
  name: 'TimeoutError'
}

Node.js v24.20.0
```

