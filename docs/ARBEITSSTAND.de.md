# Arbeitsstand Lyra

Diese Datei hält fest, wo die Entwicklung steht. Sie wird am Ende jeder Arbeitssitzung aktualisiert und mit gepusht, damit die nächste Sitzung ohne Suchen weitermachen kann.

Stand: 29. Dezember 2026 (beta.9.5 ist auf beiden Linien als Vorabversion veröffentlicht; die Handy-Korrektur für „Meine Kurse“ ist gemergt, aber nicht Teil von beta.9.5).

## Zweige

| Zweig | Moodle | Inhalt |
|---|---|---|
| `main` | 5.2 und 5.3 | 1.0.0-beta.9.5 (Version 2026122700), zuletzt PR #91 (Release-Commit `b8d2d1c`). Gesamtlauf grün auf `e1a8a04` (Lauf 51823764948, 39 Jobs; seit dem Release-Commit nur Dokumentation) |
| `MOODLE_500_STABLE` | 5.0 | 1.0.0-beta.9.5+moodle50, zuletzt PR #92 (Release-Commit `8797405`). Gesamtlauf grün auf `024422f` (Lauf 51823769276, 38 Jobs, Job `main` übersprungen; seit dem Release-Commit nur Dokumentation) |
| `fix/editor-save` | 5.2 und 5.3 | PR #78: Reparatur von J1 bis J5 mit neuem Browser-Test, nach `main` |
| `ci/test-pipeline` und `ci/test-pipeline-500` | beide | Ergänzung der CI: Secret-Scan (Gitleaks), statische Analyse (Semgrep), Job `gate`, Label `test:full`. Gepusht, noch kein PR. In der CI nie gelaufen; der erste Lauf kann Befunde von Semgrep oder Gitleaks am bestehenden Code zeigen |

Die Wochenzweige `week/beta-9.4` und `week/beta-9.4-500` sind gemergt (PR #69 und #70). Die Releases `v1.0.0-beta.9.4` (Commit `60b8ce9`) und `v1.0.0-beta.9.4+moodle50` (Commit `4eb6c1b`) sind seit dem 25. Dezember 2026 als Vorabversionen veröffentlicht, mit ZIP-Dateien und Prüfsummen. Die Pflichtprüfung mit allen fünf Testarten wurde auf diesen Commits nicht wiederholt; das steht in den Release-Notizen.

Am 25. Dezember 2026 wurden 31 Zweige gelöscht, die vollständig in `main` oder `MOODLE_500_STABLE` enthalten waren. Geblieben sind, jeweils mit Commits außerhalb der beiden Linien: `ci/test-pipeline`, `fix/security-review`, `fix/ux-hero-title-ticker`, `week/beta-9.4`, `wip/lyra-icon-svg` (alle auch mit `-500`) und `wip/editor-save`.

## Beta 9.5 veröffentlicht (29. Dezember 2026)

- Auf Anweisung veröffentlicht, beide als Vorabversion: `v1.0.0-beta.9.5` auf Commit `3bf7416` (Moodle 5.2 und 5.3) und `v1.0.0-beta.9.5+moodle50` auf Commit `8595305` (Moodle 5.0 und 5.1). Markiert sind die geprüften Stände, nicht die Spitzen der Zweige; gegenüber den Paketständen `607ce75` und `a992908` kam nur Dokumentation dazu.
- Der Workflow `release.yml` hat je vier ZIP-Dateien und `SHA256SUMS.txt` angehängt (Läufe 52571234438 und 52571243203). Ihr Inhalt ist Datei für Datei gleich den geprüften Paketen in `dist/1.0.0-beta.9.5` und `dist/1.0.0-beta.9.5+moodle50`; die Prüfsummen der ZIP-Dateien selbst weichen ab, weil GitHub neu packt. Vor dem Veröffentlichen bestanden: `scripts/check-versions.sh` mit dem Tag und das Clean-Room-Audit auf beiden Commits.
- Nicht enthalten: „Meine Kurse“ auf dem Handy. Befund vom Live-Durchgang am 28. Dezember 2026 auf learnteq.de/lms (Moodle 5.0.0), niedrige Schwere: Bei 375 px war die Seite 139 px zu breit, weil die Filterzeile der Kursübersicht in Moodle 5.0.0 nicht umbricht (im Kern seit 5.0.12 behoben, deshalb zeigte die lokale Testsite es nicht), und die Überschrift brach neben den beiden Buttons nach Silben um (63 px). Repariert im Theme mit PR #123 (main, Merge `500264f`) und #124 (Moodle 5.0, Merge `a70effc`), mit Behat-Szenario; auf `main` ohne Reparatur rot (Lauf 52533423182), mit ihr grün (Lauf 52534977098), auf 5.0 mit ihr grün (Lauf 52536487732; den Zustand davor belegt dort nur die Messung auf der Live-Site). Steht in `CHANGES.md` unter „Unreleased“ und kommt mit dem nächsten Release.
- Die Pflichtprüfung mit allen fünf Testarten ist auf den Ständen mit dieser Korrektur (`500264f`, `a70effc`) nicht gelaufen.
- Live-Site: Dort läuft das korrigierte Theme aus `a70effc` unter derselben Versionsnummer 2026122700 (Paket lokal in `dist/1.0.0-beta.9.5-nachbesserung`, nicht im Repository). Das veröffentlichte Theme-Paket von beta.9.5 dort nicht einspielen, sonst ist „Meine Kurse“ auf dem Handy wieder zu breit. Nach dem Einspielen nachgemessen: Überlauf 0 px, Überschrift 179 px in einer Zeile, Suchfeld 314 px; Desktop unverändert.
- Live-Durchgang als Administrator, dunkel und hell (28. und 29. Dezember 2026): bei 1440 px sind Dashboard, „Meine Kurse“, Administration und Lyra-Einstellungen gleich breit (1311 px), bei 375 px kein seitliches Überlaufen außer dem Befund oben, keine Konsolenfehler, keine kaputten Bilder; das Startseitenmenü ist im dunklen Modus lesbar (7,7:1, aktiver Punkt 16,0:1). Im hellen Modus erfüllt aller Text auf einfarbigem Grund 4,5:1; Text über Bildern und Verläufen wurde nur angesehen. Nicht geprüft: Ansicht als Teilnehmer, echte Geräte, Screenreader.
- Inhalt der Live-Site, auf Anweisung geändert: Im Kurs „Start bei Learnteq: Deine ersten 30 Tage“ (Woche 4, Lernpfad A, B und C) hatte die Zeile „Dein Lernpfad“ 3,5:1 (`#1f9d63` auf Weiß); sie hat jetzt `#187d4e` (5,1:1). Das ist Kursinhalt, kein Teil der Plugins.
- Beobachtet, nicht geändert: Auf der Live-Site lief Cron seit über 16 Stunden nicht, und Moodle meldet Updates (5.0.12).

## Beta 9.5 vorbereitet (25. Dezember 2026)

- `CHANGES.md` beginnt mit „1.0.0-beta.9.5 (2026-12-27)“; alle vier `version.php` stehen auf 2026122700. Gemergt mit PR #91 (5.3) und #92 (5.0).
- Kein Tag und kein Release. Wegen der Wochenregel darf der Tag frühestens am 27. Dezember 2026 veröffentlicht werden; `scripts/check-versions.sh v1.0.0-beta.9.5` meldet vorher einen Fehler.
- Pakete liegen lokal in `dist/1.0.0-beta.9.5` und `dist/1.0.0-beta.9.5+moodle50` (nicht im Repository), gebaut aus `b8d2d1c` und `8797405`, mit Prüfsummen. Beim Veröffentlichen baut der Workflow `release.yml` sie neu.
- Die ersten fünfzehn Punkte des Abschnitts (Sicherheitsprüfung) steckten schon in den Paketen von beta.9.4; das steht jetzt im Abschnitt.
- Der Gesamtlauf der CI mit voller Matrix ist am 25. Dezember 2026 auf beiden Linien grün gelaufen (Läufe 51823764948 und 51823769276).
- Nachtrag vom 25. Dezember 2026 (PR #97 für 5.3, #98 für 5.0): Kästen mit festem hellem Hintergrund im Kurs- oder Seitentext sind im dunklen Modus lesbar. Auf learnteq.de/lms betraf das 77 Kästen in 13 Kursen; geprüft mit dem Selektor auf den Live-Seiten und mit einem Behat-Szenario. Die Gesamtläufe oben sind älter als dieser Nachtrag; ein neuer Gesamtlauf wurde auf den Spitzen beider Linien gestartet. Die Pakete in `dist` sind danach neu gebaut (aus `d251441` und `14a8b75`).
- Nachtrag vom 25. Dezember 2026: neue, abgeschaltete Effekte zur Auswahl (Darstellung, Lyra, Buttons & Effekte): Button-Hover „Lichtreflex“ und „Farbschein“, Karten-Effekt „Farbschein“. Voreinstellungen und Presets sind unverändert. Geprüft mit PHPUnit (Werte erreichen die Attribute), lokalem Sass-Lauf und im Browser auf Live-Seiten mit testweise eingefügtem CSS. Nicht erneuert: die Bildschirmfotos der Handbücher (brauchen eine Testsite).
- Stand nach den Effekten: Pull Requests #101 (main, `b1a6aae`) und #102 (Moodle 5.0, `a47048a`) gemergt, Pakete aus diesen beiden Ständen neu gebaut. Volle CI darauf: Lauf 51850521734 (main, 39 Jobs erfolgreich) und Lauf 51850524719 (Moodle 5.0, 38 erfolgreich, der Job `main` planmäßig übersprungen). Im Browser nachgeprüft: Fokusring bleibt mit „Farbschein“ sichtbar, „Lichtreflex“ wirkt auf allen vier Button-Stilen. Kein Behat-Szenario für das Aussehen der Effekte.
- Nachtrag vom 25. Dezember 2026, nach dem Einspielen von beta.9.5+moodle50 auf learnteq.de/lms (alle vier Plugins dort auf 2026122700): Durchsicht im Browser als Administrator, 23 Seiten hell und dunkel, ohne Fehlermeldung, ohne seitliches Überlaufen, ohne kaputte Bilder. Zwei Befunde niedriger Schwere repariert, PR #105 (main, Merge `1763847`) und #106 (Moodle 5.0, Merge `4851a2c`): Links im Verfügbarkeitshinweis („Mehr anzeigen“) hatten 4,0:1 und nehmen jetzt die Textfarbe mit Unterstreichung; gesperrte Einträge im Kursindex hatten im dunklen Modus 3,0:1 und nutzen jetzt die gedämpfte Textfarbe. Zwei neue Behat-Szenarien; ohne Reparatur rot auf Moodle 5.0 (beide, Lauf 51857880447) und auf Moodle 5.3 (nur „Mehr anzeigen“, Lauf 51857734153; den Kursindex passt Moodle 5.3 selbst an). Volle CI mit Reparatur: Lauf 51859354291 (main, `7851a86`, 39 Jobs erfolgreich) und Lauf 51859399435 (Moodle 5.0, `ef20625`, 38 erfolgreich, der Job `main` planmäßig übersprungen). Die Pakete in `dist` sind aus den beiden Merge-Commits neu gebaut; die Versionsnummer ist unverändert, auf der Live-Site läuft noch der Stand ohne diese Reparatur. Bei der Durchsicht nicht geprüft: Gastseiten, Sicht als Teilnehmer/in, Tastatur, Screenreader, eingeschaltete Effekte, Speichern im Seitenbaukasten. Am Betrieb der Live-Site aufgefallen: Der Cron lief laut Systemnachrichten seit knapp fünf Stunden nicht.
- Nachtrag vom 26. Dezember 2026: Das Theme-Paket mit den Kontrast-Reparaturen ist auf learnteq.de/lms eingespielt und dort hell und dunkel nachgemessen („Mehr anzeigen“ 14,6:1 und 12,4:1, gesperrte Einträge im Kursindex 4,5:1 und 6,0:1). Neuer Befund von der Live-Site, niedrige Schwere: Im Layout „Boxed“ waren Administrationsseiten und Berichte so breit wie das Fenster statt so breit wie Header und übrige Seiten. Repariert mit PR #109 (main, Merge `9868109`) und #110 (Moodle 5.0, Merge `4167408`), mit Behat-Szenario; ohne Reparatur rot (Lauf 51964017557, Inhalt 1656 px bei eingestellten 1240 px), mit Reparatur grün (Läufe 51965151851 und 51965256012, jeweils die vier Komponenten der Pull-Request-Matrix, keine volle Matrix). Die Pakete in `dist` sind aus diesen beiden Merge-Commits neu gebaut; auf der Live-Site läuft noch der Stand ohne diese Reparatur. Als Gast lesend gegen die Live-Site gelaufen: Zugriffsschutz von 11 geschützten Seiten und Maskierung von drei Eingaben ohne Befund, Lasttest (200 Anfragen je Seite, 8 gleichzeitig) ohne Fehler, Schriften 191 KB, Theme-CSS 191 KB (gzip). Zwei Befunde am Betrieb der Site, nicht am Theme: Der Moodle-Filter MathJax lädt von `cdn.jsdelivr.net`, und Startseite sowie die Seite „akademie“ antworten langsamer als das Budget von 400 ms (95 % bei 1007 ms und 1100 ms). Auf der Live-Site nicht gelaufen: PHPUnit, Behat, axe, alle Prüfungen mit Anmeldung.
- Zweiter Nachtrag vom 26. Dezember 2026: Die Breiten-Reparatur ist auf learnteq.de/lms eingespielt und nachgemessen (neun Seiten bei 2000 px Fensterbreite, Inhalt und Header je 1360 px am selben Rand). Weiterer Befund von der Live-Site, niedrige Schwere: Auf Builder-Seiten wie der Startseite lief das zweite Menü, das Administratoren sehen, von Fensterrand zu Fensterrand mit einer Linie darunter. Es folgt jetzt der Inhaltsbreite, ohne Linie; der aktive Punkt behält seine Hinterlegung. PR #113 (main, Merge `607ce75`) und #114 (Moodle 5.0, Merge `a992908`), mit Behat-Szenario; ohne Reparatur rot (Lauf 51976633326, Menü bei 0 px und 1752 px breit, Header bei 256 px und 1240 px), mit Reparatur grün (Läufe 51977504454 und 51977529426, Pull-Request-Matrix, keine volle Matrix). Die Pakete in `dist` sind aus diesen beiden Merge-Commits neu gebaut; auf der Live-Site läuft noch der Stand ohne diese Reparatur.
- Vor der Veröffentlichung offen: die Pflichtprüfung mit allen fünf Testarten (`scripts/release-check.sh`). Sie lief am 26. und 28. Dezember 2026 auf der neuen lokalen Testsite (siehe Testumgebung), ist seit dem Abend des 28. Dezember auf beiden Linien bestanden, nach mehreren Anläufen: siehe "Pflichtprüfung Beta 9.5" unten.

## Feinschliff nach beta.9.4 (25. Dezember 2026)

Grundlage war eine Durchsicht der Live-Site `learnteq.de/lms` im Browser, hell und dunkel, als Gast und als Administrator. Alle Punkte stehen in `CHANGES.md` unter „Unreleased“ und sind in keinem Release enthalten.

| PR | Linie | Inhalt |
|---|---|---|
| #81 und #82 | 5.3 und 5.0 | Die zwei Demo-Bilder des Seitenbaukastens (`pix/demo/hero.jpg`, `cta.jpg`) sind Fotos unter CC0 statt gezeichneter Grafiken; Herkunft in `local/lyra/thirdpartylibs.xml` |
| #83 und #84 | 5.3 und 5.0 | Kurskopf zeigt ein hochgeladenes Kursbild ganz; Glocke und Mitteilungen im Kopf sind 32 px groß (vorher 15 px hoch); im dunklen Modus sind der Verfügbarkeitshinweis einer gesperrten Aktivität und der Fortschrittstext der Kurskarten lesbar. Vier neue Behat-Szenarien in `theme_lyra_layout.feature` |
| #87 und #88 | 5.3 und 5.0 | Dunkler Modus: Abschlussbedingungen auf der Aktivitätsseite (auf Moodle 5.0 schwarz auf dunklem Kopf), helle Kästen mit dunkler Schrift (`bg-light text-dark`), Fragenliste eines Tests. Testbericht: hervorgehobene Wörter in beiden Modi lesbar. Drei neue Behat-Szenarien und ein allgemeiner Schritt für den Textkontrast |

Geprüft: CI der Pull Requests (Code-Checker, PHPUnit, Behat) auf Moodle 5.3 und 5.0. Die Korrekturen wurden vorher auf der Live-Site nur als eingeblendetes CSS ausprobiert; die Live-Site selbst läuft weiter mit dem alten Stand, bis ein neues Paket eingespielt wird.

Im Browser auf der Live-Site durchgesehen, hell und dunkel, ohne weiteren Befund am Theme: Anmeldeseite, „Kennwort vergessen“ und Startseite als Gast, Test (Ansicht, Fragenliste, Bericht), Lernpaket (SCORM, Startseite des Pakets), Seitenbaukasten, Customizer, Tastaturbedienung im Kurs (Sprunglink, Reihenfolge, sichtbarer Fokus, Menü „Lernen“ mit Eingabetaste und Escape).

Nicht geprüft: `scripts/release-check.sh` mit allen fünf Testarten und die Skripte aus `tests/qa` (dafür fehlt eine Testsite, siehe unten), ein Testversuch und ein laufendes Lernpaket als Teilnehmer/in, Aufgabe (auf der Live-Site gibt es keine), Screenreader. Der Szenario-Schritt für den Testbericht öffnet auf beiden Linien nicht den Bericht selbst, sondern bildet ihn auf der Testseite nach: Der Bericht von Moodle 5.3 enthält eine veraltete Kern-Klasse (`.sr-only`), die einen Behat-Lauf mit `--scss-deprecations` abbricht.

Auf der Live-Site geändert (Seite „Startseite“ im Seitenbaukasten, frühere Fassungen unter „Revisionen“): Fotos im Hero und im Abschlussbereich; der Knopf „Kontakt aufnehmen“ führt zu `/kontakt/` der Website statt zu einer Platzhalter-Adresse; „Jetzt starten“ führt zur Anmeldung, weil die Selbstregistrierung abgeschaltet ist und der alte Link den Fehler 404 lieferte.

Offene Punkte am Inhalt der Live-Site, nicht am Theme:

- Der Kurs „Lyra Testkurs: Moodle Grundlagen“ ist öffentlich gelistet.
- Die Kursbilder mischen Abzeichen, Fotos und Verläufe.
- Kursbeschreibungen mit fest eingetragenem hellem Hintergrund (zum Beispiel der Kasten „So sammelst du Punkte“ im Kurs „Start bei Learnteq“) sind im dunklen Modus nicht lesbar, weil die Textfarbe fehlt. Das betrifft alle zwölf Kurse der Akademie; zu beheben im Kurstext (Textfarbe ergänzen) oder durch Bausteine aus `tiny_lyra` statt fester Farben.

Nicht geändert, weil Moodle-Kern: Überschriftenebene auf der Kursbereichsseite, Schaltfläche „Mehr anzeigen“ mit 23 px Höhe.

Unstimmigkeit in `CHANGES.md`: Der Abschnitt „Unreleased“ führt auch die Reparaturen der Sicherheitsprüfung (S1 bis S17) auf, die in den veröffentlichten Paketen von beta.9.4 schon enthalten sind. Die Release-Notizen von beta.9.4 nennen sie deshalb nicht. Beim nächsten Release klären, unter welcher Version sie stehen sollen.

Die lokale Testsite `C:\Projekti\Learnteq\_lyra-testsite` wurde am 26. Dezember 2026 neu aufgebaut (siehe Testumgebung).

## Pflichtprüfung Beta 9.5 (26. und 28. Dezember 2026)

Stand: **auf beiden Linien bestanden** (Moodle 5.3 um 21:11 Uhr, Moodle 5.0 um 22:12 Uhr am 28. Dezember 2026). Veröffentlicht am 29. Dezember 2026, siehe „Beta 9.5 veröffentlicht“ oben. Bericht dieser Linie: `docs/qa/QA-1.0.0-beta.9.5+moodle50.de.md` (Moodle 5.0, Stand a7b3ed9, alle Prüfungen bestanden), erzeugt am 28. Dezember 2026 um 22:12 Uhr. Der Bericht der Linie 5.3 liegt auf `main` (`QA-1.0.0-beta.9.5.de.md`).

- Bestanden auf beiden Linien: PHPUnit aller vier Komponenten, Behat ohne JavaScript (15 Szenarien), die volle CI-Matrix (Lauf 51982143376 auf `main`, 51982146869 auf `MOODLE_500_STABLE`), Barrierefreiheit hell und dunkel (0 Verstöße), Lasttest (4 Seiten ohne Fehlerantwort), Sicherheit (49 Prüfungen, 0 Befunde), Clean-Room-Audit, `npm audit`.
- Moodle 5.0, Gesamtlauf vom 28. Dezember: zusätzlich bestanden Barrierefreiheit in Handybreite, Tastaturbedienung und Speichern in Builder und Customizer. Fehlgeschlagen: Kernabläufe (Zeitüberschreitung beim Laden einer Seite; in der Einzelwiederholung am selben Tag 33 von 33 bestanden) und das Antwortzeit-Budget (4 Seiten über 400 ms im 95. Perzentil).
- Moodle 5.3, Gesamtlauf vom 28. Dezember: fehlgeschlagen sind Barrierefreiheit in Handybreite, Tastaturbedienung, Kernabläufe, Speichern in Builder und Customizer und das Budget, alle mit Zeitüberschreitungen beim Seitenladen. Einzelwiederholung am selben Tag: Handybreite 0 Verstöße und Speichern 7 von 7 bestanden; Tastaturbedienung und Kernabläufe erneut Zeitüberschreitung; Budget 3 Seiten über der Zeitgrenze. Am 26. Dezember waren auf 5.3 die Tastaturbedienung (7 Abläufe, 0 Befunde) und in einer Einzelwiederholung die Kernabläufe (33 von 33) bestanden.
- Inhaltliche Befunde am Produkt: keine. Alle Fehlschläge sind Zeitüberschreitungen oder Antwortzeiten. Die übrigen Budgetprüfungen (CSS-Größe, Schriften, keine externen Anfragen) sind bestanden.
- Ursache, soweit eingegrenzt: Auf dem Windows-Rechner bleiben Anfragen der Testsite zufällig 10, 20 oder 30 Sekunden stehen. Im Protokoll von PostgreSQL liegt die Pause zwischen "connection received" und "connection authorized" einer neuen Verbindung, die Datenbank selbst ist dabei untätig; auch ein einzelner `psql`-Aufruf blieb hängen. In der PHP-Kommandozeile tritt es nicht auf. Die Hänger nahmen im Lauf des 28. Dezember zu. Versucht und ohne Wirkung: `php -S` durch `php-cgi` ersetzt, FastCGI-Verbindungen offen gehalten, `dbpersist` (wirkt in Moodle nicht, weil der Treiber `PGSQL_CONNECT_FORCE_NEW` setzt), Kerberos- und TLS-Aushandlung abgeschaltet, ein eigener Verbindungspuffer vor der Datenbank, Webserver und Adressen nur auf IPv4. Vermutet, nicht belegt: die Sicherheitssoftware des Rechners (Prozess `model_host.exe` von Norton), an der nichts geändert wurde. Vergleich vom 26. Dezember mit dem Theme Boost auf denselben Sites: Boost war gleich langsam oder langsamer, die Zeitüberschreitung kommt also nicht vom Theme.
- Abend des 28. Dezember, fünf vollständige Läufe je Linie an diesem Tag (einer am Nachmittag, vier am Abend): Moodle 5.3 hat **zwei von fünf Läufen vollständig bestanden** (Beginn 20:08 und 20:52 Uhr, alle 16 Prüfungen); die drei Läufe davor scheiterten an Zeitüberschreitungen (zuletzt nur noch am Antwortzeit-Budget einer Seite). Moodle 5.0 hat **keinen von fünf Läufen vollständig bestanden**: in drei Abendläufen scheiterte nur das Antwortzeit-Budget (eine oder zwei Seiten, zum Beispiel Anmeldeseite mit Median 152 ms und 95. Perzentil 10206 ms durch einen einzelnen Hänger), im letzten Lauf (21:11 Uhr) scheiterten Barrierefreiheit hell und dunkel, Kernabläufe, Lasttest und Sicherheitsprüfung an Hängern von 30 bis 80 Sekunden. Jede Prüfung ist auf 5.0 in mindestens einem Lauf bestanden, aber nie alle in einem Lauf; das zählt nicht als bestanden.
- Getesteter Stand und Pakete: Die Läufe prüften `b86bf03` (5.3) und `8d9932d` (5.0). Gegenüber den Paketständen `607ce75` und `a992908` sind `theme/`, `local/`, `blocks/` und `tiny/` unverändert (nur Dokumentation kam dazu).
- Später Abend des 28. Dezember: Ein sechster vollständiger Lauf auf Moodle 5.0 (21:50 bis 22:12 Uhr, Stand `a7b3ed9`, im Produktcode gleich dem Paketstand `a992908`) hat **alle 16 Prüfungen bestanden**. Damit hat Moodle 5.0 einen von sechs und Moodle 5.3 zwei von fünf vollständigen Läufen dieses Tages bestanden. Die Wiederholungen waren nötig, weil die Hänger der Testumgebung zufällig auftreten; kein Lauf hatte einen inhaltlichen Befund, und kein Ergebnis wurde aus mehreren Läufen zusammengesetzt.
- Folge: Antwortzeiten und Browserprüfungen dieser Testsite sind nur bei ruhigem Rechner belastbar. Ein verlässlich wiederholbarer Lauf braucht eine andere Umgebung (Cloud-Umgebung oder ein Rechner ohne diese Hänger) oder eine Ausnahme für den Ordner der Testsite in der Sicherheitssoftware; das entscheidet Learnteq.
- Nicht getestet: Behat mit JavaScript lokal (nur in der CI), Screenreader, echte Geräte, der dunkle Modus des Startseitenmenüs auf der Live-Site.

## PRs #76 und #77 (am 24. Dezember 2026 gemergt)

Inhalt: `CHANGES.md` unter „1.0.0-beta.9.4“ (letzte zwölf Punkte). Befunde mit Schweregrad, Reparatur, Test und der Liste des Nichtgetesteten: `docs/qa/BEFUNDE-beta.9.4-nachtrag.de.md`.

- Gemergt ohne grünen CI-Lauf auf dem letzten Stand, weil die CI blockiert ist.
- Letzte grüne CI-Läufe: `3e110c3` auf 5.3 (50160596787) und `d84a090` auf 5.0 (50160605318), 17. Dezember 2026.
- Danach kam nur noch die Regel für einen einzelnen überlangen Brotkrumen-Eintrag (`e084d2e` auf 5.3, `3475148` auf 5.0) und Dokumentation. Diese Regel ist live im Browser geprüft, aber nicht in der CI (Befund B10).

Neu am 22. Dezember 2026: Befund B11 (Navigationsleiste des SCORM-Moduls unter dem Fensterrand), auf der lokalen Testsite gefunden, repariert und im Browser nachgemessen; der Behat-Schritt dazu ist erweitert, aber in der CI nicht gelaufen. Auf Moodle 5.0 ist die Reparatur ungetestet.

**B12 (22. Dezember 2026):** Die Reparatur der fehlenden SVG-Symbole ist in die Zweige beider Pull Requests übernommen. Auf Moodle 5.3 lokal mit PHPUnit geprüft, auf 5.0 nur per Dateiabgleich. Die Zweige `wip/lyra-icon-svg` und `wip/lyra-icon-svg-500` werden nicht mehr gebraucht. Außerdem lokal geprüft: Code-Checker ohne Meldung, Farbmodus-Schalter, Darstellung von rechts nach links, CSS- und JavaScript-Budget (Einzelheiten im QA-Nachtrag).

**Sicherheitsprüfung (23. Dezember 2026):** Fünf Befunde mittlerer und zwölf niedriger Schwere (S1 bis S17) sind repariert und seit dem 23. Dezember 2026 in #76 (5.3) und #77 (5.0; dort liefen keine PHPUnit-Tests) enthalten. Die mittleren Befunde bestehen im veröffentlichten Stand und sollten ins nächste Release.

## CI blockiert vom 18. bis 24. Dezember 2026

Seit dem 24. Dezember 2026, 18:17 UTC, starten die Läufe wieder (erste Läufe: 51642228197 auf 5.3, 51642234026 auf 5.0). Der Rest dieses Abschnitts beschreibt die Zeit davor.

GitHub beendet seit 18. Dezember 2026, 14:22 UTC, jeden Lauf von `ci.yml` sofort mit `startup_failure`, zuletzt geprüft am 21. Dezember 2026 (Lauf 50928527614).

- An der Workflow-Datei liegt es nach allem, was prüfbar ist, nicht: Sie ist seit 24. November 2026 unverändert, am 17. Dezember liefen die Läufe grün, die festgelegten Actions sind erreichbar.
- Ein anderes Repository der Organisation (`self-service-portal`) bricht seit 19. Dezember 2026 genauso ab. Die Ursache liegt also bei der Organisation.
- Beobachtung, kein Beleg: Die Abrechnung der Organisation weist für Dezember rund 53.000 Actions-Minuten und erstmals Nettokosten aus. Ein erreichtes Budget würde das Verhalten erklären. Die Budget-Einstellungen kann nur ein Admin der Organisation sehen.

Ersatz, solange die CI steht: eine lokale Testsite auf dem Windows-Rechner (siehe Testumgebung). Dort lief am 22. Dezember 2026 PHPUnit für alle vier Komponenten auf dem Stand `b8ed745` von `feature/lyra-width` (Moodle 5.3.2+, PHP 8.4, PostgreSQL 17): `theme_lyra` 58 Tests, `local_lyra` 46, `block_lyra` 1, `tiny_lyra` 1, alle bestanden, mit `--fail-on-warning`. Das ersetzt die CI nicht: Behat, die Code-Prüfungen (phpcs, phpdoc, mustache, grunt) und die QA-Skripte liefen lokal nicht, der Zweig für Moodle 5.0 wurde lokal gar nicht getestet, und die CI nutzt PHP 8.3. `php -l`, `scripts/cleanroom-audit.sh` und `scripts/check-versions.sh` sind am selben Tag bestanden.

## Nächste Schritte der Entwicklung

1. Voller Lauf (`gh workflow run ci.yml --ref <Zweig> -f full=true`) auf `fix/editor-save` und `fix/editor-save-500`; Ergebnisse stehen in PR #78 und #79.
2. `fix/editor-save` und `fix/editor-save-500` mergen. Erst damit verschwinden die mittleren Befunde J1 und J2 von den Hauptzweigen; bis dahin kein Release.
3. Vor dem Release die Pflichtprüfung mit allen fünf Testarten auf genau dem Commit wiederholen (`scripts/release-check.sh` in der Cloud-Umgebung). Die Pflichtprüfung vom 8. Dezember 2026 gilt für den Stand von PR #69 und #70, nicht für die Änderungen danach.
4. Das Datum von beta.9.4 in `CHANGES.md` (20. Dezember 2026) und die Wochenregel in `VERSIONING.de.md` prüfen, bevor die Releases angelegt werden: Der Termin ist verstrichen, ohne dass veröffentlicht wurde.
5. Neue Änderungen danach auf neuen Wochenzweigen für die nächste Beta sammeln.

## Offen bei Learnteq

- GitHub Actions: Budget und Abrechnung der Organisation prüfen (siehe oben). Ohne CI ist kein Merge und kein Release belegbar.
- Release beta.9.3: Die ZIP-Dateien fehlen weiter (beide Release-Läufe vom 2. Dezember 2026 sind fehlgeschlagen). Die Läufe neu starten oder die ZIP-Dateien von Hand anhängen, sobald die CI wieder läuft.
- S1 KI-Anbieter testen, S2 Logo, Farben und Beispielzahlen, S4 alte Zweige löschen, S7 Moodle-Kern der Live-Site aktualisieren, M11 Freigabe für 1.0.0 (siehe `RELEASE-PLAN-1.0.de.md`).

## Testumgebung

**JavaScript bauen (lokal):** Die Node-Pakete von Moodle liegen in `_lyra-testsite\nodebuild` und sind als `m53\node_modules` verknüpft (ohne `shifter`, das nur YUI braucht). In `m53`: `node node_modules/grunt/bin/grunt amd --root=public/local/lyra`, danach `amd/build` ins Repository kopieren. Die Quelldateien brauchen LF-Zeilenenden, sonst bricht eslint ab. Lange Läufe nur, wenn der Rechner nicht in den Standby geht.

**Lokal (Windows-Rechner), Stand 28. Dezember 2026:** `C:\Projekti\Learnteq\_lyra-testsite`, außerhalb des Repositorys.

- Moodle 5.3.2+ unter `m53` (Webroot `m53/public`, Port 8063, Behat 8153) und Moodle 5.0.12 unter `m50` (Port 8060, Behat 8150), beide aus dem Moodle-Repository geklont, mit Composer-Paketen, PHPUnit und Behat ohne JavaScript. `wwwroot` und die QA-Konfigurationen `qa-config53.json` und `qa-config50.json` nutzen `127.0.0.1`.
- Datenbanken: PostgreSQL 16.16 (`%USERPROFILE%\tools\postgresql-16.16`, Port 5434, Daten in `pgdata`) für Moodle 5.0 und PostgreSQL 17.12 (`%USERPROFILE%\tools\postgresql-17.12`, Port 5435, Daten in `pgdata17`) für Moodle 5.3, das Version 17 verlangt. Davor läuft je ein eigener Verbindungspuffer `pgpool.js` (Ports 6434 und 6435), den `config.php` als `dbport` nutzt.
- Webserver: eigenes Skript `fcgi.js` (Node) mit sechs `php-cgi`-Prozessen je Site, gestartet mit `PHPRC` auf den Ordner der Testsite und `OPENSSL_CONF` auf `extras/ssl/openssl.cnf` der PHP-Installation. `php -S` ist auf diesem Rechner unbrauchbar (schneidet große Antworten ab und bleibt hängen).
- Die Linie 5.0 liegt als Git-Worktree unter `repo50`. `axe-core` 4.10.3 liegt in `qa-node`, die Kennwörter der Testkonten nur in `qa-passwords.env`. Hilfsskript für eine einzelne Prüfung: `rerun.sh <50|53> <Name> <Skript>`.
- Grenzen: siehe "Pflichtprüfung Beta 9.5" (zufällige Hänger von 10 bis 30 Sekunden).

**Älterer lokaler Aufbau (bis 22. Dezember 2026, so nicht mehr vorhanden):** `C:\Projekti\Learnteq\_lyra-testsite`, außerhalb des Repositorys. Moodle 5.3 unter `m53`, PostgreSQL 17 ohne Installation unter `pg` (Port 5434, Daten in `pgdata`), eigene `php.ini` mit der Erweiterung `pgsql`. Die Plugins werden als Kopie eines Commits eingespielt, nicht verlinkt, damit genau dieser Stand getestet wird:

```bash
git -c core.autocrlf=false -c core.eol=lf archive fix/editor-save:theme/lyra | tar -x -C /c/Projekti/Learnteq/_lyra-testsite/m53/public/theme/lyra
```

Ebenso `local/lyra` nach `public/local/lyra`, `blocks/lyra` nach `public/blocks/lyra` und `tiny/lyra` nach `public/lib/editor/tiny/plugins/lyra`. Datenbank starten, PHPUnit einrichten und eine Komponente testen (Git Bash; `PHPRC` gibt die `php.ini` auch an die Unterprozesse von Moodle weiter):

```bash
/c/Projekti/Learnteq/_lyra-testsite/pg/bin/pg_ctl.exe -D /c/Projekti/Learnteq/_lyra-testsite/pgdata -o "-p 5434" start
```

```bash
cd /c/Projekti/Learnteq/_lyra-testsite/m53 && PHPRC='C:\Projekti\Learnteq\_lyra-testsite' php public/admin/tool/phpunit/cli/init.php
```

```bash
cd /c/Projekti/Learnteq/_lyra-testsite/m53 && PHPRC='C:\Projekti\Learnteq\_lyra-testsite' php vendor/bin/phpunit --testsuite theme_lyra_testsuite --fail-on-warning
```

Nach jedem neuen Einspielen der Plugins die Einrichtung (`init.php`) wiederholen. Behat ist dort nicht eingerichtet (kein Selenium, kein zweiter PHP-Server), eine Site mit Moodle 5.0 fehlt.

Die Site ist auch als normale Moodle-Site installiert (Theme Lyra, QA-Testdaten aus `tests/qa/fixtures.php`, dazu ein SCORM-Paket und Kategorien mit langen Namen). Webserver: `php -c C:/Projekti/Learnteq/_lyra-testsite/php.ini -S localhost:8063 -t C:/Projekti/Learnteq/_lyra-testsite/m53/public`. Die Kennwörter der Testkonten stehen nur in `qa-passwords.env` im Ordner der Testsite. Auf einer neuen Moodle-5.3-Site sind "Anmeldung erzwingen" an sowie Startseite (`enablemyhome`) und "Meine Kurse" (`enablemycourses`) aus; für die Prüfung der Gastseiten und der Builder-Startseite wurden sie auf der Testsite umgestellt. Ohne den Bytecode-Cache (`opcache` in der `php.ini` der Testsite) laufen Admin-Seiten in das Zeitlimit.

Die QA-Skripte aus `tests/qa` laufen gegen diese Site mit `LYRA_QA_CONFIG=C:/Projekti/Learnteq/_lyra-testsite/qa-config.json`, den Kennwörtern aus `qa-passwords.env` und `NODE_PATH` auf eine vorhandene lokale Installation von Playwright 1.63.0 (dort liegt axe-core 4.14.1, nicht die festgeschriebene 4.10.3). Moodles REST-Router (`/r.php`) braucht unter Windows einen Schlüssel, den PHP ohne `OPENSSL_CONF` nicht erzeugt: einmal mit gesetzter Variable (Datei `extras/ssl/openssl.cnf` der PHP-Installation) erzeugen und als `oauth2_private_key` speichern, sonst antworten die Benutzereinstellungen und die Bewertungsansicht mit Fehler 500. Nach einem Neustart des Servers oder dem Leeren der Caches die Site erst einmal aufrufen, die ersten Antworten dauern bis zu 40 Sekunden.

**Cloud:**

Die Cloud-Umgebung „Lyra“ hat ein Setup-Skript: PostgreSQL 17 in Docker (Port 5433), Moodle 5.3 unter `ref/moodle503` (Port 8053, Code aus `lyra`) und Moodle 5.0 unter `ref/moodle500` (Port 8050, Code aus `lyra-500`), dazu die QA-Testdaten aus `tests/qa/fixtures.php`. Nach einem Neustart der Sitzung das Skript erneut ausführen und die beiden PHP-Server starten:

```bash
php -d max_input_vars=5000 -S localhost:8053 -t /home/user/ref/moodle503/public
```

```bash
php -d max_input_vars=5000 -S localhost:8050 -t /home/user/ref/moodle500
```

Für `scripts/release-check.sh` brauchen die Testsites PHPUnit und Behat: Einträge `phpunit_*` und `behat_*` in `config.php`, `composer install`, eine Datei `composer.phar` im Moodle-Ordner (Moodle lädt sie sonst von einem gesperrten Server), das Sprachpaket `en_AU.UTF-8` und je einen zweiten PHP-Server für Behat (Port 8153 und 8150). Die QA-Skripte brauchen axe-core 4.10.3 (wie in `tests/qa/package.json`); neuere Versionen melden zusätzliche Moodle-Kernbefunde.
