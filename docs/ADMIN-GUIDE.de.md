# Lyra: Leitfaden für Administrator:innen

Stand: Version 1.0.0-beta.5. Diese Anleitung beschreibt das Design (theme_lyra) und die Einstellungen. Seiten gestalten, Formulare, Events, den Inhaltsblock und die Texteditor-Bausteine erklärt die **[Builder-Anleitung](BUILDER-GUIDE.de.md)**. Was Lernende sehen, steht in der **[Anleitung für Lernende](LEARNER-GUIDE.de.md)**.

Orange Rahmen mit Nummern in den Bildern markieren die Stellen, auf die sich die nummerierten Schritte beziehen.

## 1. Grundidee

Lyra trennt **Gestaltung** (Farben, Schriften, Radius, Dichte, Tiefe, Bewegung) von der
**Struktur** (Layouts, Komponenten). Gestaltungswerte heißen *Tokens*. Sie werden bei jedem
Seitenaufruf direkt ausgegeben, daher gilt:

* Änderungen an Farben, Schriften und Layout-Werten wirken **sofort**, ohne Caches zu leeren.
* Nur eigenes SCSS (Tab *Erweitert*) und hochgeladene Dateien lösen eine Neukompilierung aus.

## 2. Einrichtungsassistent

Nach dem Aktivieren erscheint für Administrator:innen unten rechts ein Hinweis "Geben Sie Ihrer Website mit dem Lyra-Einrichtungsassistenten einen eigenen Auftritt".

![Einrichtungsassistent mit dem ersten Schritt Logo](images/admin/01-assistent.png)

1. Klicken Sie im Hinweis auf **Einrichtung starten**. Alternativ: *Darstellung > Lyra > Marke > Einrichtungsassistent* oder `/theme/lyra/setup.php`.
2. **Logo** (1): Datei hochladen, am besten SVG oder PNG mit transparentem Hintergrund. Lyra speichert es in der Logo-Einstellung von Moodle, so erscheint es auch in der App und in E-Mails.
3. **Skin**: Learnteq, Hochschule, Unternehmensakademie, Schule, Kursmarktplatz oder Studio (ruhig, Learnteq-Farben, stark gerundet). Ein Skin setzt Farben, Schriften, Radius, Dichte und Schatten auf einmal.
4. **Markenfarbe**: optional; leer bedeutet "Farbe des Skins".
5. **Header- und Login-Design** wählen und speichern.

Alles lässt sich später ändern. **Später** im Hinweis blendet ihn dauerhaft aus.

## 3. Einstellungen (Website-Administration > Darstellung > Lyra)

![Lyra-Einstellungen mit Reitern, Skin-Auswahl und Speichern](images/admin/02-einstellungen.png)

1. Öffnen Sie *Website-Administration > Darstellung > Designs > Lyra*. Die Einstellungen sind auf **Reiter** (1) verteilt (Übersicht in der Tabelle unten).
2. Im Reiter **Marke** wählen Sie den **Skin** (2).
3. Jeder Reiter hat unten **Änderungen speichern** (3). Speichern Sie, bevor Sie den Reiter wechseln.
4. Farben, Schriften und Layout wirken sofort, ohne Caches zu leeren. Wer lieber direkt auf der Seite gestaltet, nutzt den Live-Customizer (Abschnitt 3e).

| Tab | Inhalt |
|---|---|
| Marke | Skin-Auswahl, Link zum Assistenten und zu den Moodle-Logo-Einstellungen |
| Farben & Schrift | Farben für hellen und dunklen Modus mit Kontrastprüfung, Schriften, eigene WOFF2-Dateien, Grundgröße, typografische Skala |
| Layout | Eckenradius, Dichte, Tiefe (Schatten), Inhaltsbreite, Animationen |
| Header | Design (klassisch, zentriert, transparent), Sticky-Verhalten, Mega-Menü |
| Footer | Layout, Über-uns-Text, Linkspalten, Social Media, rechtliche Links, Copyright, Sprachauswahl, Partnerlogos |
| Login | Design (geteilt, zentriert, Vollbild), Bild, Überschrift, Text |
| Kursseiten | Kurs-Header (Bild, Fortschritt, Lehrende), Fokus-Modus |
| Katalog, Builder | Hinweise und Links zu den Einstellungen des Lyra Builders |
| Elemente, Buttons & Effekte, Barrierefreiheit, Block-Regionen, Komfort | siehe Abschnitte 3a, 3b und 3d |
| Erweitert | Eigenes CSS (sofort wirksam), eigenes SCSS (mit Neukompilierung) |

Leere Felder bedeuten immer "Wert aus dem Skin". So können Sie einen Skin wählen und nur
einzelne Werte anpassen.

### Kontrastprüfung

Unter jeder Farbe zeigt Lyra die Kontrastwerte nach WCAG 2.2 AA:

* Buttontext auf Markenfarbe und Markenfarbe auf Seitenhintergrund: mindestens 4,5:1.
* Textfarbe auf Hintergrund und Fläche: mindestens 4,5:1.
* Akzentfarbe: gilt als dekorativ. Für Text in Akzentfarbe nutzt Lyra automatisch eine
  abgedunkelte (im Dark Mode aufgehellte) Variante, die 4,5:1 erreicht.

Eine gelbe Warnung bedeutet: Die Farbe ist für Text auf diesem Untergrund zu schwach.
Links und Buttons leitet Lyra automatisch in einer ausreichend kontrastreichen Abstufung ab.
Beispiel Learnteq: Die Markenfarbe `#117DD6` bleibt für dekorative Flächen erhalten, Buttons
nutzen das optisch fast identische `#1077CB`, damit die weiße Schrift 4,5:1 erreicht.

### Mega-Menü

Das Mega-Menü nutzt die Syntax der Moodle-Custom-Menu-Items:

```
Studienangebot
-Studiengänge
--Bachelor|/course/index.php?categoryid=2
--Master|/course/index.php?categoryid=3
-Weiterbildung
--Zertifikate|/course/index.php?categoryid=4
Kontakt|/local/lyra/page.php?slug=kontakt
```

* Zeile ohne Strich: Menüpunkt in der Kopfzeile (mit Panel, wenn Unterpunkte folgen).
* Ein Strich: Spaltenüberschrift im Panel (oder einfacher Link, wenn keine Unterpunkte folgen).
* Zwei Striche: Link in der Spalte.
* Mehrsprachigkeit: wie bei Moodle mit `|de` am Zeilenende oder dem Multilang-Filter.

Auf Mobilgeräten erscheinen die Einträge in der Seitenleiste.

### Footer

Linkspalten:

```
# Lernen
Alle Kurse|/course/index.php
Kalender|/calendar/view.php
# Hilfe
Hilfe-Center|https://example.org/hilfe
Kontakt|mailto:hallo@example.org
```

Rechtliche Links (eine Zeile pro Link): `Impressum|https://example.org/impressum`.
Social Media: `linkedin|https://www.linkedin.com/company/...`.
Partnerlogos: Der Dateiname wird Alternativtext, also z. B. `Hochschule-Musterstadt.svg`.

## 3a. Neue Optionen ab Version 0.2.0

* **Layout > Seitenbreite**: *Boxed* rahmt den Inhalt als Fläche ein und richtet Header und
  Ankündigungsleiste an der Inhaltsbreite aus; *Volle Breite* nutzt das ganze Fenster.
* **Layout > Links**: Standard ist *Ohne Unterstreichung*. Lyra wählt eine Linkfarbe mit 4,5:1
  zum Hintergrund und 3:1 zum Fließtext (WCAG-Technik G183). Lässt die Markenfarbe das nicht zu,
  werden Links halbfett gesetzt. Bei Hover und Tastaturfokus wird unterstrichen. Wer
  Unterstreichungen braucht, schaltet sie im Anzeige-Panel für sich ein.
* **Header**: Stil (Hell, Glas, Markenfarbe, Dunkel), Ausrichtung der Navigation, Website-Name
  neben dem Logo und eine **Ankündigungsleiste** mit Zeitraum (`JJJJ-MM-TT HH:MM`), Zielgruppe
  und Schließen-Button.
* **Footer**: Stil (Dunkel, Markenfarbe, Hell) und Link "Nach oben".
* **Kursseiten > Weiter lernen**: Lernende sehen im Kurs-Header einen Button zur nächsten offenen
  Aktivität (nutzt die Abschlussverfolgung, keine Logauswertung).
* **Barrierefreiheit > Darstellung anpassen**: Button im Header, mit dem jede Person Textgröße,
  Zeilen- und Zeichenabstand, Link-Unterstreichung, hohen Kontrast, reduzierte Bewegung und eine
  besonders gut lesbare Schrift einstellt. Gespeichert pro Person (Gäste: Cookie) und schon beim
  Laden der Seite angewendet.

## 3b. Neue Optionen ab Version 0.3.0

* **Elemente**: Eckenradius pro Element (Buttons, Felder, Karten, Chips, Menüs, Bilder) und Farben
  pro Element (Karte, Feld, Überschrift, Header- und Footer-Hintergrund). Jede Farbe wird geprüft
  und bei Bedarf automatisch auf WCAG AA angepasst; die Einstellungsseite zeigt den angepassten Wert.
* **Buttons & Effekte**: Button-Stil (vollflächig, Markenverlauf, Kontur, soft), Hover-Effekt
  (abdunkeln, anheben, leuchten, Farbwischer, Lichtreflex, Farbschein, keiner), Größe, Schriftstärke, Großbuchstaben und
  eigene Buttonfarben. Link-Effekte (Unterstreichen, Hervorhebungsfläche, wachsende Linie, Textmarker),
  Karten-Effekte (anheben, leuchten, farbiger Rahmen, Farbschein) und die Marken-Akzentlinie.
* **Login**: Kartenstil, -position und -breite, Markenbereich (Verlauf, Markenfarbe, dunkel),
  Breite, Bildabdunklung, Hintergrund, Logo und Footer.
* **Fehlgeschlagene Anmeldeversuche**: Die Anmeldeseite zeigt die Fehlversuche der laufenden
  Browsersitzung und die Sperrregel (Website-Administration > Sicherheit > Sicherheit der Website,
  "Schwellenwert für Kontosperre"). Die Anzeige ist bewusst nicht kontobezogen, damit niemand
  über die Anmeldeseite Konten ausspähen kann. Nach erfolgreicher Anmeldung sieht die Person einmalig,
  wie viele Fehlversuche es seit ihrer letzten Anmeldung auf ihrem Konto gab, mit Link zum Passwortwechsel.

## 3c. Lyra Builder (local_lyra) und Lyra-Inhaltsblock (block_lyra)

Seiten anlegen, der visuelle Editor, Sections, Veröffentlichen und Revisionen, die eigene Startseite, Landingpages, der Block "Lyra-Inhalt" und die Lyra-Bausteine im Texteditor sind Schritt für Schritt mit Bildern in der **[Builder-Anleitung](BUILDER-GUIDE.de.md)** beschrieben.

Neu: **Startseiten nach Rolle** (*Lyra Builder > Startseite*): bis zu fünf Regeln, die Lernenden, Lehrenden, Gästen oder anderen Rollen jeweils eine eigene Startseite zeigen. Schritt für Schritt in der Builder-Anleitung, Abschnitt 7.

Hier nur, wo die Einstellungen liegen: *Website-Administration > Darstellung > Lyra Builder* mit den Seiten **Seiten**, **Einstellungen** (Startseite), **News-Ticker**, **Pop-ups und Ankündigungen**, **Kurs-Begrüßung**, **Gamification**, **Lernerfolg**, **Kurskatalog**, **Formular**, **KI-Schreibassistent** und **Events**.

## 3d. Neu ab theme_lyra 0.4.0 und local_lyra 0.2.0

Alle neuen Funktionen lassen sich einzeln aktivieren, anpassen und wieder deaktivieren. Ausgeschaltete Funktionen erzeugen keine Ausgabe und keine zusätzlichen Datenbankabfragen auf den Seiten.

### Block-Regionen (Darstellung > Lyra > Block-Regionen)
Lyra ergänzt die gewählten Layouts um vier Regionen: **Band unter dem Header**, **Über dem Inhalt**, **Unter dem Inhalt** und **Band über dem Footer**. Bearbeitungsmodus einschalten, in der gewünschten Region "Block hinzufügen" wählen. Pro Region wählen Sie die Spaltenzahl (Automatisch oder 1 bis 4). Die Bänder können die Inhaltsbreite oder die volle Fensterbreite nutzen. Blöcke lassen sich wie gewohnt per Drag and Drop zwischen allen Regionen verschieben. Leere Regionen sehen Besucher:innen nicht.

### Komfort (Darstellung > Lyra > Komfort)
- **Schnellzugriff (Strg+K / Cmd+K)**: Suchschaltfläche im Header; Tippen filtert eigene Kurse und wichtige Seiten. Eigene Einträge unter "Weitere Links im Schnellzugriff" als `Bezeichnung|URL`.
- **Passwort anzeigen** und **Warnung bei Feststelltaste** in Passwortfeldern. Wo Moodle bereits eine eigene Anzeigen-Schaltfläche hat (Anmeldeseite), ergänzt Lyra nur die Warnung.
- **Begrüßung im Dashboard**, **Lesefortschritt** auf Aktivitätsseiten, **Externe Links kennzeichnen**, **Links zu Überschriften**.

### Lyra Builder > News-Ticker
Meldungen je Zeile, optional mit Link (`Text|URL`), getrennt für Gäste und angemeldete Personen. Optional werden Website-Ankündigungen ergänzt. Der Ticker hält bei Maus und Tastaturfokus an und hat eine Pause-Taste; bei reduzierter Bewegung läuft er nicht. Mit **Ticker schließbar** (Standard an) können Personen ihn mit dem X ausblenden; er bleibt dann auf dem Gerät 30 Tage weg und erscheint wieder, sobald sich die Meldungen ändern. Ein Cookie speichert dafür nur eine Prüfsumme der Meldungen. Stil: Markenfarbe, Dezent (halbtransparente Tönung) oder Dunkel.

### Lyra Builder > Pop-ups und Ankündigungen

![Einstellungen Pop-ups und Ankündigungen](images/admin/04-popups.png)

1. Öffnen Sie *Lyra Builder > Pop-ups und Ankündigungen*.
2. Setzen Sie den Haken bei **Pop-up vor der Anmeldung aktivieren** (1).
3. Tragen Sie **Titel** (2) und Text ein, optional eine Schaltfläche mit Link.
4. Speichern. Zum Abschalten den Haken wieder entfernen.

Optionen im Überblick:
- **Pop-up vor der Anmeldung**: auf Anmeldeseite und Startseite.
- **Ankündigung nach der Anmeldung**: auf Dashboard und Startseite oder auf jeder Seite.
- Häufigkeit: einmal, einmal pro Sitzung, einmal am Tag, bei jedem Aufruf. Ein geänderter Text erscheint erneut. Zeitfenster mit "Anzeigen ab" und "Anzeigen bis" (z. B. `2026-12-01 08:00`).

### Lyra Builder > Kurs-Begrüßung
Standardtext für alle Kurse mit Platzhaltern `{coursename}`, `{firstname}`, `{fullname}`. Lehrende passen den Text pro Kurs im Kursmenü unter "Begrüßung" an (Berechtigung `local/lyra:managewelcome`).

### Lyra Builder > Gamification
Punkte je Aktivität, Kurs, Badge und aktivem Tag, Level als `Name|Punkte`, Level-Chip im Header, Gratulation nach Kursabschluss. Es werden nur Daten genutzt, die Moodle ohnehin speichert, plus ein Zähler pro Person und Tag (wird nach 400 Tagen gelöscht).

### Lyra Builder > Lernerfolg
Seite "Mein Lernerfolg" (`/local/lyra/profile.php`) mit Level-Ring, Kennzahlen, Kursfortschritt, Aktivitätskalender, Erfolgen, Badges und Zertifikaten. Manager:innen sehen den Lernerfolg anderer Personen (Berechtigung `local/lyra:viewprogress`). Optional Link im Personenmenü.

### Lyra Builder > Events
Nach dem Aktivieren:
- **Website-Events**: `/local/lyra/events.php`, "Neues Event".
- **Kurs-Events**: im Kursmenü unter "Events".
- Anlegen dürfen Personen mit `moodle/calendar:manageentries` (Standard: Manager:innen, Lehrende im Kurs).
- Pro Event: Beginn, Dauer, Beschreibung, Ort, Online-Link, Rückmeldungen (Ja, Vielleicht, Nein), Plätze. Ist ein Event ausgebucht, ist "Ja" nicht mehr möglich.
- **Einladungen**: einzelne Personen, alle Kursteilnehmer:innen oder Mitglieder einer globalen Gruppe. Eingeladene erhalten eine Moodle-Mitteilung (einstellbar unter Mitteilungseinstellungen).
- Events stehen im Moodle-Kalender und lassen sich als `.ics` in eigene Kalender übernehmen.
- **Als Block**: Block "Lyra-Inhalt" hinzufügen, Inhalt "Anstehende Events" wählen (Automatisch, Website-Events, Website und eigene Kurse, aktueller Kurs).
- **Auf Builder-Seiten**: Section-Typ "Events".

## 3e. Neu in Phase 3: Visueller Editor, Section-Bibliothek, Live-Customizer

### Seiten visuell bearbeiten
Siehe [Builder-Anleitung](BUILDER-GUIDE.de.md), Abschnitte 2 bis 6.

### Neue Section-Typen
Bild und Text, Stimmen, Logos, Schritte, Team, Angebote und Preise, Video, Tabs, Countdown, Eigenes HTML, Trenner.
- **Video**: Bei YouTube und Vimeo wird nichts vom Anbieter geladen, bis Besucher:innen auf "Video laden" klicken (Zwei-Klick-Lösung, DSGVO). Für Barrierefreiheit ein Transkript ergänzen.
- **Eigenes HTML** braucht die Berechtigung `local/lyra:managecustomhtml` (Risiko: XSS). Sie ist standardmäßig keiner Rolle zugewiesen.

### Live-Customizer (Darstellung > Designs > Live-Customizer)

![Live-Customizer mit Geräte- und Farbmodus-Umschaltern](images/admin/03-customizer.png)

1. Öffnen Sie *Darstellung > Designs > Live-Customizer*. Links die Einstellungen, rechts eine echte Seite Ihrer Website. Oben wählen Sie, welche Seite angezeigt wird.
2. Mit **Desktop / Mobil** (1) prüfen Sie die Handy-Ansicht.
3. Mit **Hell / Dunkel** (2) prüfen Sie den Dark Mode.
4. Ändern Sie Skin, Farben, Schriften und Formen. Die Vorschau zeigt alles sofort, noch ohne Wirkung für Besucher:innen.
5. **Änderungen speichern** (3) übernimmt sie für alle. **Änderungen verwerfen** setzt auf den gespeicherten Stand zurück.

Skin, Farben (hell und dunkel), Schriften, Formen, Buttons und Effekte ändern und sofort auf echten Seiten sehen: Startseite, Dashboard, Kurskatalog, ein Kurs und der Styleguide. Umschalter für Hell/Dunkel und Mobil. Die **Kontrastprüfung** zeigt live, ob Texte, Links und Buttons WCAG 2.2 AA erreichen; ist eine Markenfarbe für Button-Texte zu hell oder zu dunkel, nutzt Lyra automatisch eine zugängliche Variante und erklärt das. **Änderungen verwerfen** setzt auf den gespeicherten Stand zurück, **Änderungen speichern** übernimmt sie sofort (ohne Neuaufbau des Theme-Caches).

### Styleguide
`/theme/lyra/styleguide.php` zeigt alle gängigen Komponenten (Farben, Schriftgrößen, Buttons, Formulare, Hinweise, Karten, Navigation, Tabellen) im aktuellen Design.

## 3f. Neu in Phase 4

### Schriftenbibliothek (Darstellung > Designs > Schriftenbibliothek)

![Schriftenbibliothek mit Schriftkarten](images/admin/07-schriften.png)

1. Öffnen Sie *Darstellung > Designs > Schriftenbibliothek*.
2. Tippen Sie einen eigenen **Beispieltext** ein und filtern Sie nach Art (geometrisch, mit Serifen, leicht lesbar ...).
3. Wählen Sie auf einer Schriftkarte **Für Überschriften** oder **Für Fließtext**.
4. Eigene Schriften laden Sie über **Eigene Schriften hochladen** (1).

- **Standard**: Der Learnteq-Skin nutzt die Hausschrift Poppins für Überschriften und Fließtext. Solange unter "Farben und Schriften" bei Überschrift und Fließtext "Aus dem Skin" gewählt ist, bleibt das so.
- **21 mitgelieferte Schriften** (alle unter SIL Open Font License, auf Ihrer Website gespeichert, keine Anfragen an Google Fonts oder andere Dienste): serifenlose, geometrische, Serifen-, besonders gut lesbare (Lexend, Andika, Atkinson) und eine Festbreitenschrift.
- Auf der Seite **Schriftenbibliothek** sehen Sie jede Schrift mit eigenem Beispieltext und wählen sie mit einem Klick für Überschriften oder Fließtext. Auch der Live-Customizer bietet alle Schriften an.
- **Eigene Schriften**: Darstellung > Lyra > Farben und Schriften > "Eigene Schriften". Dateien hochladen (WOFF2 empfohlen). Der Dateiname bestimmt Familie, Stärke und Stil, zum Beispiel `Hausschrift-Regular.woff2`, `Hausschrift-Bold.woff2`, `Hausschrift-Italic.woff2` oder `Hausschrift[wght].woff2` für eine variable Schrift. Bitte nur Schriften hochladen, deren Lizenz die Nutzung im Web erlaubt.
- Geladen werden nur die gewählten Schriften, aufgeteilt in Latein und Latein erweitert.

### Kurskatalog (Lyra Builder > Kurskatalog)

![Einstellungen Kurskatalog](images/admin/05-katalog.png)

1. Öffnen Sie *Lyra Builder > Kurskatalog*. **Kurskatalog aktivieren** (1) ist standardmäßig an.
2. Optional: **Kursfelder auf Karten und als Filter** (2) mit den Kurznamen eigener Kursfelder, zum Beispiel `dauer,niveau`.
3. Speichern. Der Katalog ist unter `/local/lyra/catalogue.php` erreichbar.

- Aufruf unter `/local/lyra/catalogue.php` mit Suche, Kategorie, Zugang (Selbsteinschreibung, Gastzugang, kostenfrei, kostenpflichtig), Sortierung und Seitenblättern. Funktioniert auch ohne JavaScript.
- **Kursfelder**: Kurznamen benutzerdefinierter Kursfelder eintragen (zum Beispiel `dauer,niveau`). Sie erscheinen auf den Karten, Auswahlmenü-Felder zusätzlich als Filter.
- **Kursinfoseite**: Nicht eingeschriebene Personen landen auf einer Infoseite mit Beschreibung, Eckdaten, Gliederung, Lehrenden, Terminen und dem passenden Button (Einschreiben, Gastzugang, Anmelden).
- **Statt der Moodle-Kursliste**: Optional führt `/course/index.php` zum Katalog (nicht für Personen, die Kursbereiche verwalten).

### Formulare (Section "Formular" im visuellen Editor)
Schritt für Schritt: [Builder-Anleitung](BUILDER-GUIDE.de.md), Abschnitt 8.
- Fertiger Baustein "Kontaktformular" in der Bibliothek. Feldtypen: Text, E-Mail, langer Text, Auswahlmenü, Kontrollkästchen, Datum, Telefon, Zahl.
- **Einwilligung**: Text für die Einwilligungs-Checkbox eintragen (Zweck und Löschfrist nennen). Ohne Text wird keine Checkbox gezeigt.
- **Speicherung**: Einsendungen werden nach der eingestellten Frist (Standard 180 Tage) automatisch gelöscht. Optional geht jede Einsendung zusätzlich per E-Mail an eine Adresse.
- **Spam-Schutz** ohne externe Dienste: verstecktes Feld, Mindestzeit beim Ausfüllen, höchstens 5 Einsendungen in 10 Minuten pro Netzwerkadresse (es wird nur ein Hash verwendet, keine IP gespeichert).
- **Einsendungen** ansehen, herunterladen (CSV, Excel, ODS, JSON, HTML, PDF) und löschen: Seiten-Liste > "Einsendungen" (Berechtigung `local/lyra:viewsubmissions`, Standard: Manager:innen).

### KI-Schreibassistent (Lyra Builder > KI-Schreibassistent, standardmäßig aus)

![Einstellung KI-Schreibassistent](images/admin/06-ki.png)

1. Richten Sie zuerst einen KI-Anbieter ein: *Website-Administration > Allgemein > KI > KI-Anbieter*, mit API-Schlüssel und der Aktion "Text erzeugen".
2. Öffnen Sie *Lyra Builder > KI-Schreibassistent* und setzen Sie den Haken bei **KI-Schreibassistent aktivieren** (1). Speichern.
3. Geben Sie `local/lyra:useaiassist` nur den Rollen, die den Assistenten nutzen sollen (Standard: Manager:in).

- Voraussetzung: ein KI-Anbieter unter Website-Administration > Allgemein > KI mit aktivierter Aktion "Text erzeugen".
- Im visuellen Editor erscheint an Textfeldern "KI": neu schreiben, verbessern, kürzen, einfache Sprache, einladender, übersetzen, optional mit eigener Anweisung. Der Vorschlag wird erst nach "Text übernehmen" eingesetzt.
- Datenschutz: Lyra nutzt ausschließlich das Moodle-KI-Subsystem; es gelten dessen Anbieter, Protokollierung und die KI-Richtlinie, die jede Person einmal bestätigt.

### Lyra-Bausteine im Texteditor (tiny_lyra)
Schritt für Schritt mit Bild: [Builder-Anleitung](BUILDER-GUIDE.de.md), Abschnitt 11.
Im TinyMCE-Editor gibt es die Schaltfläche **Lyra-Bausteine** (und im Menü Einfügen): Hinweisboxen (Information, Tipp, Achtung, Wichtig, Lernziele), Hervorhebungsbox, zwei oder drei Spalten, aufklappbare Abschnitte, nummerierte Schritte und Button-Links. Die Bausteine sehen auch in anderen Themes ordentlich aus. Freigabe über die Berechtigung `tiny/lyra:use`.

## 4. Dark Mode

Die Dark-Mode-Farben stellen Sie im Tab *Farben & Schrift* unter "Dark Mode" ein. Wie der Dark Mode eingeschaltet wird, hängt von der Moodle-Version ab.

**Moodle 5.3 und neuer:** Lyra verwendet die Farbmodus-Funktion von Moodle.

![Boost-Einstellungen, Reiter Experimentelle Einstellungen, Farbmodus](images/admin/08-farbmodi-53.png)

1. Öffnen Sie *Website-Administration > Darstellung > Designs > Boost*, Reiter **Experimentelle Einstellungen**.
2. Setzen Sie den Haken bei **Farbmodus aktivieren** (1).
3. Wählen Sie den **Standardmäßigen Farbmodus** (2): Hell, Dunkel oder System (folgt dem Gerät). Speichern.
4. Personen wählen ihren Modus im Header über das Symbol mit dem halben Kreis.

**Moodle 5.0, 5.1 und 5.2:** Diese Versionen haben keine eigenen Farbmodi. Lyra bringt sie mit: einen Standard für die Website und einen Schalter, mit dem jede Person selbst hell oder dunkel wählt.

![Lyra-Einstellung Dark Mode auf dieser Moodle-Version](images/admin/09-darkmode-50.png)

1. *Website-Administration > Darstellung > Lyra*, Tab *Farben & Schrift*, Abschnitt "Dark Mode".
2. Einstellung **Dark Mode auf dieser Moodle-Version** (1) wählen:
   - **Hell:** wie bisher (Standard).
   - **Dem Gerät folgen:** dunkel, wenn Betriebssystem oder Browser der Besuchenden auf dunkel stehen. Ein Wechsel am Gerät wirkt sofort, ohne neues Laden der Seite.
   - **Immer dunkel:** alle Seiten dunkel.
3. **Hell oder dunkel selbst wählen** (2), an oder aus: zeigt im Header einen Schalter mit Mond bzw. Sonne und im Panel "Darstellung anpassen" die Wahl **Farbmodus** (Automatisch, Hell, Dunkel). "Automatisch" folgt dem Standard aus Schritt 2.
4. Speichern.

Die persönliche Wahl wird wie die anderen Anzeige-Einstellungen gespeichert: bei angemeldeten Personen in ihrem Profil, bei Gästen in einem Cookie dieser Website, ohne Weitergabe an Dritte. Lyra lädt dafür nichts nach. Nach einem Update auf Moodle 5.3 verschwinden beide Einstellungen, dann gilt die Moodle-Einstellung.

## 5. Fokus-Modus

Auf Kurs- und Aktivitätsseiten erscheint im Header ein Button. Er blendet Kursindex,
Blöcke, Navigation und Footer aus und verbreitert den Lesetext. Die Wahl wird pro Person
gespeichert. Abschalten: Tab *Kursseiten > Fokus-Modus*.

## 6. Barrierefreiheit

* Sichtbarer Fokusrahmen (3 px) auf allen Bedienelementen.
* Skip-Links von Moodle bleiben erhalten und werden beim Fokussieren gut sichtbar dargestellt.
* Mega-Menü als Disclosure-Muster: mit Tab, Enter und Escape bedienbar.
* Animationen sind abschaltbar und bei "reduzierte Bewegung" im Betriebssystem immer aus.
* Rechts-nach-links-Sprachen (z. B. Arabisch, Hebräisch) werden über logische CSS-Eigenschaften gespiegelt.

## 7. Datenschutz

Keine externen Anfragen, kein Tracking. Schriften liegen im Theme. Gespeichert werden:

- pro Person: Fokus-Modus, die Einstellungen aus "Darstellung anpassen" (mit Farbmodus), tägliche Aktivitätszähler für die Gamification (nach 400 Tagen gelöscht), Zusagen zu Events, Formular-Einsendungen (nach der Frist des Formulars gelöscht) und wann ein Pop-up zuletzt gesehen wurde. Alles ist über die Moodle-Datenschutz-Werkzeuge exportierbar und löschbar.
- bei Gästen in Cookies dieser Website: die Einstellungen aus "Darstellung anpassen" und, nach dem Schließen des Tickers, eine Prüfsumme der Meldungen (30 Tage). Keine Weitergabe an Dritte.

**Externe Anfragen durch Moodle selbst:** Lyra lädt nichts von fremden Servern. Moodle-Filter können es aber tun. Der Filter **MathJax** lädt seine Skripte standardmäßig von `cdn.jsdelivr.net`, sobald eine Seite Formeln enthalten könnte. Prüfen Sie im Netzwerk-Tab des Browsers, ob solche Anfragen auftreten. Abhilfe, je nach Bedarf:

1. Keine Formeln nötig: *Website-Administration > Plugins > Filter > Filter verwalten*, "MathJax" auf "Aus" stellen.
2. Formeln nötig: MathJax auf dem eigenen Server ablegen und unter *Filter > MathJax > MathJax-URL* die eigene Adresse eintragen.
3. Oder den CDN-Abruf in die Datenschutzerklärung aufnehmen.

Moodle 5.0.0 lädt MathJax auf **jeder** Seite, auch ohne Formeln und schon auf der Anmeldeseite. Neuere 5.0-Versionen laden es nur dort, wo Formeln stehen: Halten Sie Moodle auf der aktuellen Wartungsversion. Bewertung und Formulierung für die Datenschutzerklärung: QA-Bericht, Abschnitt "MathJax".

## 8. Cron einrichten (geplante Aufgaben)

Moodle erledigt Aufgaben im Hintergrund über den Cron: Mitteilungen und E-Mails versenden, Caches aufräumen, Kursabschlüsse berechnen. Lyra nutzt ihn für Event-Einladungen, das Löschen abgelaufener Formular-Einsendungen und alter Aktivitätszähler. Läuft der Cron nicht, bleiben zum Beispiel Einladungen liegen.

**So prüfen Sie, ob der Cron läuft:** *Website-Administration > Server > Aufgaben > Geplante Aufgaben*. In der Spalte **Letzte Ausführung** sollten Zeiten von vor wenigen Minuten stehen. Steht dort "Nie" oder ein alter Zeitpunkt, fehlt der Cron.

**Cron beim Hoster einrichten** (Menüpunkt meist "Cronjobs" oder "Geplante Aufgaben" im Kundenbereich):

1. Neuen Cronjob anlegen, Ausführung **jede Minute** (`* * * * *`).
2. Als Befehl den PHP-Aufruf des Moodle-Crons eintragen, mit dem Pfad Ihrer Installation, zum Beispiel:
   `/usr/bin/php /pfad/zu/moodle/admin/cli/cron.php >/dev/null`
   Den genauen PHP-Pfad und den Pfad zu Moodle nennt der Hoster (oft unter "PHP-Version" oder "Dateipfad").
3. Speichern und nach fünf Minuten die Liste der geplanten Aufgaben prüfen (siehe oben).

**Hoster ohne Kommandozeilen-Cron:** Manche Hoster rufen nur Adressen auf. Dann *Website-Administration > Sicherheit > Website-Sicherheit*: **Cron nur über die Kommandozeile** ausschalten und ein **Cron-Kennwort** setzen. Als Cronjob die Adresse `https://ihre-domain/admin/cron.php?password=IHR-KENNWORT` jede Minute aufrufen lassen. Das Kennwort nur dort eintragen, nirgends sonst weitergeben.

**Wenn ein Cron-Lauf abbricht:** Fehlen Moodle-Dateien (zum Beispiel nach einem unvollständigen Upload), bricht der Lauf mit einer Fehlermeldung ab. Dann den Moodle-Code vollständig neu hochladen (ohne `config.php` und ohne das Datenverzeichnis zu überschreiben).

**Sonderfall Moodle 5.0.0: Cron bricht wegen `post_install` ab.** Meldet der Cron-Lauf eine fehlende Klasse `tool_installaddon\task\post_install`, wartet in der Datenbank eine Aufgabe, deren Datei es erst ab einer späteren 5.0-Version gibt. Ohne Moodle-Update hilft die einzelne Datei `post_install.php` aus Moodle 5.0.11 (unverändert aus dem Moodle-Kern, GPL). Sie ist **kein Plugin**: Der Plugin-Installer von Moodle lehnt sie mit "Die Datei version.php wurde nicht gefunden" ab. Sie wird per FTP oder mit dem Dateimanager des Hosters hochgeladen:

1. Im Moodle-Programmordner zum Ordner `admin/tool/installaddon/classes/` gehen.
2. Dort den Ordner `task` anlegen, falls er fehlt.
3. `post_install.php` in diesen Ordner hochladen. Der vollständige Pfad lautet `admin/tool/installaddon/classes/task/post_install.php`; es wird nichts überschrieben.
4. Nach dem nächsten Cron-Lauf unter *Server > Aufgaben > Ad-hoc-Aufgaben* prüfen: Die Aufgabe `post_install` ist verschwunden.

Die Aufgabe setzt nur eine Einstellung für die Aktivitätenauswahl und hat keine weitere Wirkung.

## 8a. Moodle aktualisieren (Wartungsversion)

Moodle veröffentlicht etwa alle zwei Monate eine Wartungsversion mit Sicherheitskorrekturen (zum Beispiel 5.0.12). Installieren Sie sie zeitnah. Lyra bleibt dabei unverändert. Welche Version läuft, steht unter *Website-Administration > Mitteilungen*, ganz unten.

**Vorher sichern** (beim Hoster oder per FTP und Datenbank-Werkzeug):
1. die Datenbank (Export),
2. das Moodle-Datenverzeichnis (`moodledata`, Pfad steht in `config.php` unter `dataroot`),
3. den Moodle-Programmordner, mindestens `config.php` und die vier Lyra-Ordner: `theme/lyra`, `local/lyra`, `blocks/lyra`, `lib/editor/tiny/plugins/lyra`.

**Aktualisieren:**
1. *Website-Administration > Server > Wartungsmodus*: **Wartungsmodus aktivieren**.
2. Die neueste Wartungsversion Ihrer Moodle-Version als ZIP von download.moodle.org laden (für Moodle 5.0 die Reihe "5.0.x") und auf dem eigenen Rechner entpacken.
3. Auf dem Server den alten Moodle-Programmordner umbenennen (zum Beispiel `lms_alt`) und den neuen Ordner unter dem bisherigen Namen hochladen. Das Datenverzeichnis bleibt, wo es ist.
4. Aus dem alten Ordner zurückkopieren: `config.php` und die vier Lyra-Ordner (Pfade siehe oben). Ohne die Lyra-Ordner meldet Moodle beim nächsten Schritt "fehlende Plugins".
5. Im Browser *Website-Administration > Mitteilungen* öffnen und die Aktualisierung bestätigen.
6. Wartungsmodus wieder ausschalten. Danach Startseite, Anmeldung, einen Kurs und *Server > Aufgaben > Geplante Aufgaben* prüfen.
7. Läuft alles, den alten Ordner `lms_alt` löschen.

**Zurück, falls etwas nicht klappt:** neuen Ordner wieder umbenennen, `lms_alt` zurückbenennen und die gesicherte Datenbank einspielen.

**Wenn der Hoster das Update nicht anbietet:** Ein-Klick-Installationen der Hoster bieten oft nur bestimmte Versionen an. Der Weg oben funktioniert trotzdem von Hand, denn die Versionen 5.0.x haben fast dieselben Voraussetzungen wie 5.0.0: PHP ab 8.2, dieselben Datenbankversionen; neu ist nur die PHP-Erweiterung `filter`, die praktisch jeder Hoster mitbringt. Meldet Moodle in Schritt 5 eine fehlende Voraussetzung, steht sie unter *Website-Administration > Server > Umgebung*; diese Meldung bitte an die Entwicklung oder den Hoster weitergeben. Ist ein Update dauerhaft nicht möglich, bleiben zwei Ersatzmaßnahmen: die Cron-Datei aus Abschnitt 8 und MathJax vom eigenen Server (Abschnitt 7). Die Sicherheitskorrekturen von Moodle seit April 2025 fehlen dann weiterhin.

Ein vollständig ersetzter Programmordner behebt auch fehlende Moodle-Dateien, zum Beispiel wenn der Cron mit einer Fehlermeldung über eine fehlende Datei abbricht (Abschnitt 8).

## 9. Häufige Fragen

**Meine Farbänderung ist nicht sichtbar.** Prüfen Sie, ob der Browser die Seite neu geladen hat.
Ein Cache-Leeren ist nicht nötig. Bei eigenem SCSS dagegen schon.

**Auf der Startseite stehen Zahlen wie "98 %" oder "24/7", die nicht zu uns passen.** Das sind Beispielwerte aus der Vorlage "Learnteq Startseite". Ersetzen Sie sie vor dem Veröffentlichen: *Lyra Builder > Seiten*, Seite im visuellen Editor öffnen, Section "Kennzahlen" auswählen und jede Zahl ändern. Als Quelle können Sie statt "Eingetragener Wert" auch einen echten Wert aus Moodle wählen ("Anzahl Kurse", "Anzahl Lernende", "Anzahl Aktivitäten", "Anzahl Kursbereiche"). Das gilt für alle Texte und Bilder der Vorlagen.

**Der transparente Header ist nicht transparent.** Er wird nur auf der Startseite genutzt und nur,
wenn sie mit einem Hero aus dem Lyra Builder beginnt; sonst wäre Text unter dem Header verdeckt.

**Kann ich eigene Schriften nutzen?** Ja: variable WOFF2-Datei im Tab *Farben & Schrift* hochladen
und "Hochgeladene Schrift" wählen. Achten Sie auf die Lizenz der Schrift.
