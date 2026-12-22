# GitHub-Einstellungen für Lyra

Diese Einstellungen lassen sich nur in der GitHub-Oberfläche ändern. Sie senken Kosten, erhöhen die Sicherheit und halten das Repository übersichtlich. Für alle Schritte sind Owner-Rechte in der Organisation **Learnteq** nötig.

## 1. Kosten begrenzen

**Ausgabenlimit für Actions festlegen**
1. *github.com/organizations/Learnteq/settings/billing* öffnen.
2. Unter *Budgets and alerts* ein Budget für **Actions** anlegen, zum Beispiel 10 €, mit *Stop usage when budget limit is reached*.
3. Eine Warnung bei 75 Prozent aktivieren.

**Aufbewahrung von Logs und Artefakten verkürzen** (spart Speicherplatz)
1. Repository *Lyra* > *Settings* > *Actions* > *General*.
2. *Artifact and log retention* auf **14 Tage** setzen, *Save*.

So arbeitet die Testpipeline seit dieser Version:

| Auslöser | Test-Jobs |
|---|---|
| Pull Request | 4 (schlank) |
| Merge, Hochladen eines Branches, Release-Tag | keine |
| Release veröffentlichen | 1 kurzer Lauf (ZIPs und Prüfsummen) |
| Volle Matrix (36 bis 38 Jobs) | nur von Hand, einmal vor einem Release, oder durch das Label `test:full` an einem Pull Request |
| Sicherheitsprüfung (Secrets mit Gitleaks, statische Analyse mit Semgrep) | 2 kurze Jobs in jedem Lauf; mit der vollen Matrix über die ganze Historie und alle Dateien |
| Aktualisierung der Actions (Dependabot) | höchstens 1 Pull Request pro Monat |

## 2. Sicherheit

**Rechte der Workflows auf Lesen beschränken**
1. *Settings* > *Actions* > *General* > *Workflow permissions*.
2. **Read repository contents and packages permissions** wählen. Die Release-Pipeline fordert das Schreibrecht selbst an.
3. *Allow GitHub Actions to create and approve pull requests* **ausschalten**, *Save*.

**Nur geprüfte Actions zulassen**
1. *Settings* > *Actions* > *General* > *Actions permissions*.
2. **Allow Learnteq, and select non-Learnteq, actions and reusable workflows** wählen.
3. Haken bei *Allow actions created by GitHub*.
4. Unter *Allow specified actions and reusable workflows* eintragen: `shivammathur/setup-php@*`, *Save*.

Alle Actions sind in den Workflows zusätzlich auf einen festen Commit festgelegt. Dependabot hält diese Festlegung einmal im Monat aktuell.

**Pflicht-Check für den Merge**
1. *Settings* > *Branches* (oder *Rules* > *Rulesets*): Regel für `main` und `MOODLE_500_STABLE`.
2. Unter *Require status checks to pass* den Check **gate** eintragen. Er schlägt fehl, sobald ein Job des Laufs fehlschlägt.
3. Achtung: Pull Requests, die nur Markdown oder `docs/` ändern, starten keinen Lauf und bekommen deshalb keinen Check `gate`. Solche Pull Requests muss ein Admin dann von Hand freigeben, oder der Check bleibt freiwillig.

**Label für die volle Prüfung**
Das Label `test:full` an einem Pull Request startet beim nächsten Push die volle Matrix statt der schlanken. Es gehört an Änderungen an Anmeldung, Rechten, gespeicherten Daten oder `db/`.

**Sicherheitswarnungen einschalten**
1. *Settings* > *Advanced Security* (bei älteren Oberflächen *Code security and analysis*).
2. **Dependabot alerts** und **Dependabot security updates** aktivieren.
3. **Private vulnerability reporting** aktivieren. Darüber können Sicherheitslücken vertraulich gemeldet werden (siehe `SECURITY.md`).
4. **Secret scanning** und **Push protection** aktivieren, falls Ihr GitHub-Plan sie für private Repositories anbietet.

**Zwei-Faktor-Anmeldung für alle Mitglieder**
1. *github.com/organizations/Learnteq/settings/security*.
2. **Require two-factor authentication for everyone in the Learnteq organization** aktivieren.

## 3. Ordnung

**Branches nach dem Merge automatisch löschen**
1. Repository *Settings* > *General* > Abschnitt *Pull Requests*.
2. **Automatically delete head branches** aktivieren.

**Nicht genutzte Funktionen ausblenden**
1. Repository *Settings* > *General* > *Features*.
2. *Wikis* und *Projects* ausschalten, wenn sie nicht genutzt werden. *Issues* bleibt an (Fehlermeldungen aus dem Staging-Test).

**Bereits zusammengeführte Branches aufräumen**
1. Repository > *Branches* > *Yours* bzw. *All*.
2. Bei allen zusammengeführten Branches (lila Symbol *Merged*) auf den Papierkorb klicken.

## 4. Ablauf eines Releases

1. Die gesammelten Änderungen kommen als ein Pull Request pro Zweig (`main`, `MOODLE_500_STABLE`). Die schlanke Prüfung läuft automatisch.
2. Vor dem Release einmal die volle Matrix starten: *Actions* > *Moodle Plugin CI* > *Run workflow*, Branch wählen.
3. Pull Request zusammenführen.
4. *Releases* > *Draft a new release*: Tag eingeben (unter dem Feld muss **Create new tag on publish** stehen), **Target** auf den richtigen Zweig setzen, *Set as a pre-release* für Beta-Versionen, *Publish*.
5. Nach etwa einer Minute hängen die vier ZIPs und `SHA256SUMS.txt` am Release. Leere Release-Notes werden aus `CHANGES.md` übernommen.
