# QA-Bericht Lyra 1.0.0-beta.9.5

Erzeugt von `scripts/release-check.sh` am 28.12.2026 15:45 gegen die Testsite http://localhost:8063 (Moodle 5.3.2+ (Build: 20261215), PHP 8.4.27), Stand f291fc9 auf `docs/qa-beta-9.5`.

**Ergebnis: 5 Prüfung(en) fehlgeschlagen.** Kein Release, bis die Befunde behoben und alle Prüfungen erneut bestanden sind.

| Testart | Prüfung | Ergebnis | Zusammenfassung |
|---|---|---|---|
| Unit | PHPUnit block_lyra_testsuite | bestanden | OK (1 test, 3 assertions) |
| Unit | PHPUnit local_lyra_testsuite | bestanden | OK (67 tests, 875 assertions) |
| Unit | PHPUnit theme_lyra_testsuite | bestanden | OK (60 tests, 802 assertions) |
| Unit | PHPUnit tiny_lyra_testsuite | bestanden | OK (1 test, 4 assertions) |
| Integration | Behat (Lyra, ohne JavaScript) | bestanden | 15 scenarios (15 passed) |
| Integration | Volle CI-Matrix (Lauf 51982143376) | bestanden | success: 39 |
| End-to-End | Barrierefreiheit (axe, hell und dunkel) | bestanden | 10 pages x 2 colour schemes: 0 violations  |
| End-to-End | Barrierefreiheit (axe, Handybreite) | **fehlgeschlagen** | 0 Abläufe in Ordnung, 8 Befunde |
| End-to-End | Tastaturbedienung | **fehlgeschlagen** | 0 Abläufe in Ordnung, 8 Befunde |
| End-to-End | Kernabläufe Lernende, Lehrende und Builder | **fehlgeschlagen** | 8 Abläufe in Ordnung, 7 Befunde |
| End-to-End | Speichern in Builder und Customizer | **fehlgeschlagen** | 0 Abläufe in Ordnung, 6 Befunde |
| Performance | Budget (CSS, Schriften, Antwortzeit, keine externen Anfragen) | **fehlgeschlagen** | 0 Abläufe in Ordnung, 7 Befunde |
| Performance | Lasttest | bestanden | 4 Seiten ohne Fehler |
| Sicherheit | Zugriffsrechte und Eingaben | bestanden | 49 Prüfungen, 0 Befunde |
| Sicherheit | Clean-Room-Audit | bestanden | Clean room audit passed. |
| Sicherheit | Abhängigkeiten (npm audit) | bestanden | found 0 vulnerabilities |

## Befunde

### Barrierefreiheit (axe, Handybreite)

```
node:internal/process/promises:394
    triggerUncaughtException(err, true /* fromPromise */);
    ^

page.waitForNavigation: Timeout 30000ms exceeded.
=========================== logs ===========================
waiting for navigation until "load"
  navigated to "http://localhost:8063/my/"
  "domcontentloaded" event fired
============================================================
    at login (C:\Projekti\Learnteq\Lyra\tests\qa\lib.js:91:29)
    at async C:\Projekti\Learnteq\Lyra\tests\qa\axe.js:43:17 {
  log: [],
  name: 'TimeoutError'
}

Node.js v24.20.0
```

### Tastaturbedienung

```
node:internal/process/promises:394
    triggerUncaughtException(err, true /* fromPromise */);
    ^

page.goto: Timeout 90000ms exceeded.
Call log:
[2m  - navigating to "http://localhost:8063/local/lyra/catalogue.php", waiting until "load"[22m

    at goto (C:\Projekti\Learnteq\Lyra\tests\qa\lib.js:63:16)
    at C:\Projekti\Learnteq\Lyra\tests\qa\keyboard.js:180:15 {
  log: [
    '  - navigating to "http://localhost:8063/local/lyra/catalogue.php", waiting until "load"'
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
[2m  - navigating to "http://localhost:8063/mod/assign/view.php?id=2&action=editsubmission", waiting until "load"[22m

    at C:\Projekti\Learnteq\Lyra\tests\qa\e2e.js:73:23 {
  log: [
    '  - navigating to "http://localhost:8063/mod/assign/view.php?id=2&action=editsubmission", waiting until "load"'
  ],
  name: 'TimeoutError'
}

Node.js v24.20.0
```

### Speichern in Builder und Customizer

```
node:internal/process/promises:394
    triggerUncaughtException(err, true /* fromPromise */);
    ^

page.waitForNavigation: Timeout 60000ms exceeded.
=========================== logs ===========================
waiting for navigation until "load"
============================================================
    at login (C:\Projekti\Learnteq\Lyra\tests\qa\lib.js:91:29)
    at async C:\Projekti\Learnteq\Lyra\tests\qa\editor-save.js:63:5 {
  log: [],
  name: 'TimeoutError'
}

Node.js v24.20.0
```

### Budget (CSS, Schriften, Antwortzeit, keine externen Anfragen)

```
node:internal/process/promises:394
    triggerUncaughtException(err, true /* fromPromise */);
    ^

page.goto: Timeout 30000ms exceeded.
Call log:
[2m  - navigating to "http://localhost:8063/", waiting until "networkidle"[22m

    at C:\Projekti\Learnteq\Lyra\tests\qa\budget.js:58:20 {
  log: [
    '  - navigating to "http://localhost:8063/", waiting until "networkidle"'
  ],
  name: 'TimeoutError'
}

Node.js v24.20.0
```

