# Lyra: Leitfaden für Administrator:innen

Stand: Version 0.1.0 (Theme). Der Page Builder folgt in späteren Versionen.

## 1. Grundidee

Lyra trennt **Gestaltung** (Farben, Schriften, Radius, Dichte, Tiefe, Bewegung) von der
**Struktur** (Layouts, Komponenten). Gestaltungswerte heißen *Tokens*. Sie werden bei jedem
Seitenaufruf direkt ausgegeben, daher gilt:

* Änderungen an Farben, Schriften und Layout-Werten wirken **sofort**, ohne Caches zu leeren.
* Nur eigenes SCSS (Tab *Erweitert*) und hochgeladene Dateien lösen eine Neukompilierung aus.

## 2. Einrichtungsassistent

Nach dem Aktivieren erscheint für Administrator:innen unten rechts ein Hinweis. Der Assistent
(`/theme/lyra/setup.php`) fragt vier Dinge ab:

1. **Logo**: wird in der Moodle-Logo-Einstellung gespeichert (gilt auch für App und E-Mails).
2. **Skin**: Learnteq, Hochschule, Unternehmensakademie, Schule oder Kursmarktplatz.
3. **Markenfarbe**: optional; leer bedeutet "Farbe des Skins".
4. **Header- und Login-Design**.

"Später" blendet den Hinweis dauerhaft aus.

## 3. Einstellungen (Website-Administration > Darstellung > Lyra)

| Tab | Inhalt |
|---|---|
| Marke | Skin-Auswahl, Link zum Assistenten und zu den Moodle-Logo-Einstellungen |
| Farben & Schrift | Farben für hellen und dunklen Modus mit Kontrastprüfung, Schriften, eigene WOFF2-Dateien, Grundgröße, typografische Skala |
| Layout | Eckenradius, Dichte, Tiefe (Schatten), Inhaltsbreite, Animationen |
| Header | Design (klassisch, zentriert, transparent), Sticky-Verhalten, Mega-Menü |
| Footer | Layout, Über-uns-Text, Linkspalten, Social Media, rechtliche Links, Copyright, Sprachauswahl, Partnerlogos |
| Login | Design (geteilt, zentriert, Vollbild), Bild, Überschrift, Text |
| Kursseiten | Kurs-Header (Bild, Fortschritt, Lehrende), Fokus-Modus |
| Katalog, Builder | Hinweise; die Funktionen kommen mit dem Lyra Builder (local_lyra) |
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
* **Layout > Links**: Standard ist *Automatisch*. Links sind dann nicht unterstrichen, wenn ihre
  Farbe 4,5:1 zum Hintergrund und 3:1 zum Fließtext erreicht (WCAG-Technik G183). Sonst
  unterstreicht Lyra automatisch. Bei Hover und Tastaturfokus wird immer unterstrichen.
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
  (abdunkeln, anheben, leuchten, Farbwischer, keiner), Größe, Schriftstärke, Großbuchstaben und
  eigene Buttonfarben. Link-Effekte (Unterstreichen, Hervorhebungsfläche, wachsende Linie, Textmarker),
  Karten-Effekte und die Marken-Akzentlinie.
* **Login**: Kartenstil, -position und -breite, Markenbereich (Verlauf, Markenfarbe, dunkel),
  Breite, Bildabdunklung, Hintergrund, Logo und Footer.
* **Fehlgeschlagene Anmeldeversuche**: Die Anmeldeseite zeigt die Fehlversuche der laufenden
  Browsersitzung und die Sperrregel (Website-Administration > Sicherheit > Sicherheit der Website,
  "Schwellenwert für Kontosperre"). Die Anzeige ist bewusst nicht kontobezogen, damit niemand
  über die Anmeldeseite Konten ausspähen kann. Nach erfolgreicher Anmeldung sieht die Person einmalig,
  wie viele Fehlversuche es seit ihrer letzten Anmeldung auf ihrem Konto gab, mit Link zum Passwortwechsel.

## 3c. Lyra Builder (local_lyra) und Lyra-Inhaltsblock (block_lyra)

**Seiten verwalten**: *Website-Administration > Darstellung > Lyra Builder > Seiten*.

1. **Neue Seite**: Titel, Adresse (Slug), Seitentyp und optional eine Startvorlage wählen
   (z. B. "Learnteq: Startseite").
2. **Bearbeiten**: In dieser Version mit dem Experten-Editor (JSON). Jede Eingabe wird gegen das
   Schema des Section-Typs geprüft; unsichere Links und Skripte werden entfernt. Der visuelle Editor
   mit Drag and Drop folgt in der nächsten Version.
3. **Entwurf ansehen** zeigt die Seite, wie sie nach dem Veröffentlichen aussieht; Sections, die für
   Sie aufgrund von Sichtbarkeitsregeln verborgen wären, sind markiert.
4. **Veröffentlichen**: Erst dann sehen Besucher:innen die Änderungen. Frühere Fassungen bleiben unter
   *Revisionen* erhalten (die letzten 30) und lassen sich als Entwurf wiederherstellen.
5. **Export/Import**: Seiten als JSON-Datei sichern oder auf eine andere Website übertragen.

**Startseite**: *Lyra Builder > Einstellungen > Startseite* wählt die veröffentlichte Seite. Im Modus
"Ersetzen" werden die Standardinhalte der Moodle-Startseite ausgeblendet. Hinweis: In Moodle 5.3 muss
die Startseite aktiviert sein (*Darstellung > Navigation*, "Startseite aktivieren"), sonst leitet
Moodle nicht angemeldete Personen zur Anmeldung um.

**Landingpages**: Jede veröffentlichte Seite ist unter `/local/lyra/page.php?slug=...` erreichbar
(optional nur für angemeldete Personen, mit Meta-Beschreibung und "noindex").

**Inhaltsblock**: Den Block "Lyra-Inhalt" im Bearbeitungsmodus auf Dashboard, Kurs- oder
Kategorieseiten hinzufügen und in den Blockeinstellungen eine Seite (z. B. vom Typ "Blockinhalt")
wählen.

**Sections (Version 0.1.0)**: Hero (mit Kurssuche), Text, Vorteile, Kurs-Grid (echte Kurse, auch als
Karussell), Kategorie-Kacheln, Kennzahlen (manuell oder live gezählt), Call to Action, FAQ.
Pro Section: Abstand, Hintergrund (u. a. Markenverlauf), Breite, Ausrichtung, Anker, Ausblenden pro
Bildschirmgröße und Sichtbarkeitsregeln (angemeldet/Gäste, Rollen, Kohorten, Sprachen, Zeitraum).

## 3d. Neu ab theme_lyra 0.4.0 und local_lyra 0.2.0

Alle neuen Funktionen lassen sich einzeln aktivieren, anpassen und wieder deaktivieren. Ausgeschaltete Funktionen erzeugen keine Ausgabe und keine zusätzlichen Datenbankabfragen auf den Seiten.

### Block-Regionen (Darstellung > Lyra > Block-Regionen)
Lyra ergänzt die gewählten Layouts um vier Regionen: **Band unter dem Header**, **Über dem Inhalt**, **Unter dem Inhalt** und **Band über dem Footer**. Bearbeitungsmodus einschalten, in der gewünschten Region "Block hinzufügen" wählen. Pro Region wählen Sie die Spaltenzahl (Automatisch oder 1 bis 4). Die Bänder können die Inhaltsbreite oder die volle Fensterbreite nutzen. Blöcke lassen sich wie gewohnt per Drag and Drop zwischen allen Regionen verschieben. Leere Regionen sehen Besucher:innen nicht.

### Komfort (Darstellung > Lyra > Komfort)
- **Schnellzugriff (Strg+K / Cmd+K)**: Suchschaltfläche im Header; Tippen filtert eigene Kurse und wichtige Seiten. Eigene Einträge unter "Weitere Links im Schnellzugriff" als `Bezeichnung|URL`.
- **Passwort anzeigen** und **Warnung bei Feststelltaste** in Passwortfeldern. Wo Moodle bereits eine eigene Anzeigen-Schaltfläche hat (Anmeldeseite), ergänzt Lyra nur die Warnung.
- **Begrüßung im Dashboard**, **Lesefortschritt** auf Aktivitätsseiten, **Externe Links kennzeichnen**, **Links zu Überschriften**.

### Lyra Builder > News-Ticker
Meldungen je Zeile, optional mit Link (`Text|URL`), getrennt für Gäste und angemeldete Personen. Optional werden Website-Ankündigungen ergänzt. Der Ticker hält bei Maus und Tastaturfokus an und hat eine Pause-Taste; bei reduzierter Bewegung läuft er nicht.

### Lyra Builder > Pop-ups und Ankündigungen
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
Website-Administration > Darstellung > Lyra Builder > Seiten > **Bearbeiten** öffnet den visuellen Editor:
- **Links** die Sections der Seite. Reihenfolge per Drag and Drop am Griff oder mit den Pfeil-Schaltflächen ändern. Weitere Schaltflächen: ausblenden (bleibt erhalten, erscheint aber nicht auf der veröffentlichten Seite), duplizieren, löschen.
- **Klick auf eine Section** (in der Liste oder in der Vorschau) öffnet ihre Einstellungen mit den Reitern **Inhalt**, **Gestaltung** (Abstand, Hintergrund, Breite, Ausrichtung, Anker, auf Geräten ausblenden) und **Sichtbarkeit** (Zielgruppe, Rollen, globale Gruppen, Sprachen, Zeitraum).
- **Rechts** die Live-Vorschau; oben zwischen Desktop, Tablet und Mobil umschalten.
- **Hinzufügen** öffnet die Section-Bibliothek: fertige Bausteine (mit Beispielinhalt) und leere Sections, mit Suche und Kategorien. Neue Sections werden hinter der ausgewählten eingefügt.
- **Bilder**: in Bildfeldern "Auswählen" öffnet die Mediathek mit Upload. Hochgeladene Bilder sind öffentlich abrufbar (damit sie auch auf öffentlichen Landingpages funktionieren); bitte keine vertraulichen Bilder hochladen und immer einen Alternativtext ergänzen.
- **Tastenkürzel**: Strg+S speichert den Entwurf, Strg+Z macht rückgängig, Strg+Y stellt wieder her.
- **Veröffentlichen** macht den Entwurf sichtbar. Ältere Fassungen bleiben unter "Revisionen".
- Der bisherige JSON-Editor ist im Menü "Mehr" als **Experten-Editor** erreichbar.

### Neue Section-Typen
Bild und Text, Stimmen, Logos, Schritte, Team, Angebote und Preise, Video, Tabs, Countdown, Eigenes HTML, Trenner.
- **Video**: Bei YouTube und Vimeo wird nichts vom Anbieter geladen, bis Besucher:innen auf "Video laden" klicken (Zwei-Klick-Lösung, DSGVO). Für Barrierefreiheit ein Transkript ergänzen.
- **Eigenes HTML** braucht die Berechtigung `local/lyra:managecustomhtml` (Risiko: XSS). Sie ist standardmäßig keiner Rolle zugewiesen.

### Live-Customizer (Darstellung > Designs > Live-Customizer)
Skin, Farben (hell und dunkel), Schriften, Formen, Buttons und Effekte ändern und sofort auf echten Seiten sehen: Startseite, Dashboard, Kurskatalog, ein Kurs und der Styleguide. Umschalter für Hell/Dunkel und Mobil. Die **Kontrastprüfung** zeigt live, ob Texte, Links und Buttons WCAG 2.2 AA erreichen; ist eine Markenfarbe für Button-Texte zu hell oder zu dunkel, nutzt Lyra automatisch eine zugängliche Variante und erklärt das. **Änderungen verwerfen** setzt auf den gespeicherten Stand zurück, **Änderungen speichern** übernimmt sie sofort (ohne Neuaufbau des Theme-Caches).

### Styleguide
`/theme/lyra/styleguide.php` zeigt alle gängigen Komponenten (Farben, Schriftgrößen, Buttons, Formulare, Hinweise, Karten, Navigation, Tabellen) im aktuellen Design.

## 3f. Neu in Phase 4

### Schriftenbibliothek (Darstellung > Designs > Schriftenbibliothek)
- **Standard**: Der Learnteq-Skin nutzt die Hausschrift Poppins für Überschriften und Fließtext. Solange unter "Farben und Schriften" bei Überschrift und Fließtext "Aus dem Skin" gewählt ist, bleibt das so.
- **21 mitgelieferte Schriften** (alle unter SIL Open Font License, auf Ihrer Website gespeichert, keine Anfragen an Google Fonts oder andere Dienste): serifenlose, geometrische, Serifen-, besonders gut lesbare (Lexend, Andika, Atkinson) und eine Festbreitenschrift.
- Auf der Seite **Schriftenbibliothek** sehen Sie jede Schrift mit eigenem Beispieltext und wählen sie mit einem Klick für Überschriften oder Fließtext. Auch der Live-Customizer bietet alle Schriften an.
- **Eigene Schriften**: Darstellung > Lyra > Farben und Schriften > "Eigene Schriften". Dateien hochladen (WOFF2 empfohlen). Der Dateiname bestimmt Familie, Stärke und Stil, zum Beispiel `Hausschrift-Regular.woff2`, `Hausschrift-Bold.woff2`, `Hausschrift-Italic.woff2` oder `Hausschrift[wght].woff2` für eine variable Schrift. Bitte nur Schriften hochladen, deren Lizenz die Nutzung im Web erlaubt.
- Geladen werden nur die gewählten Schriften, aufgeteilt in Latein und Latein erweitert.

### Kurskatalog (Lyra Builder > Kurskatalog)
- Aufruf unter `/local/lyra/catalogue.php` mit Suche, Kategorie, Zugang (Selbsteinschreibung, Gastzugang, kostenfrei, kostenpflichtig), Sortierung und Seitenblättern. Funktioniert auch ohne JavaScript.
- **Kursfelder**: Kurznamen benutzerdefinierter Kursfelder eintragen (zum Beispiel `dauer,niveau`). Sie erscheinen auf den Karten, Auswahlmenü-Felder zusätzlich als Filter.
- **Kursinfoseite**: Nicht eingeschriebene Personen landen auf einer Infoseite mit Beschreibung, Eckdaten, Gliederung, Lehrenden, Terminen und dem passenden Button (Einschreiben, Gastzugang, Anmelden).
- **Statt der Moodle-Kursliste**: Optional führt `/course/index.php` zum Katalog (nicht für Personen, die Kursbereiche verwalten).

### Formulare (Section "Formular" im visuellen Editor)
- Fertiger Baustein "Kontaktformular" in der Bibliothek. Feldtypen: Text, E-Mail, langer Text, Auswahlmenü, Kontrollkästchen, Datum, Telefon, Zahl.
- **Einwilligung**: Text für die Einwilligungs-Checkbox eintragen (Zweck und Löschfrist nennen). Ohne Text wird keine Checkbox gezeigt.
- **Speicherung**: Einsendungen werden nach der eingestellten Frist (Standard 180 Tage) automatisch gelöscht. Optional geht jede Einsendung zusätzlich per E-Mail an eine Adresse.
- **Spam-Schutz** ohne externe Dienste: verstecktes Feld, Mindestzeit beim Ausfüllen, höchstens 5 Einsendungen in 10 Minuten pro Netzwerkadresse (es wird nur ein Hash verwendet, keine IP gespeichert).
- **Einsendungen** ansehen, herunterladen (CSV, Excel, ODS, JSON, HTML, PDF) und löschen: Seiten-Liste > "Einsendungen" (Berechtigung `local/lyra:viewsubmissions`, Standard: Manager:innen).

### KI-Schreibassistent (Lyra Builder > KI-Schreibassistent, standardmäßig aus)
- Voraussetzung: ein KI-Anbieter unter Website-Administration > Allgemein > KI mit aktivierter Aktion "Text erzeugen".
- Im visuellen Editor erscheint an Textfeldern "KI": neu schreiben, verbessern, kürzen, einfache Sprache, einladender, übersetzen, optional mit eigener Anweisung. Der Vorschlag wird erst nach "Text übernehmen" eingesetzt.
- Datenschutz: Lyra nutzt ausschließlich das Moodle-KI-Subsystem; es gelten dessen Anbieter, Protokollierung und die KI-Richtlinie, die jede Person einmal bestätigt.

### Lyra-Bausteine im Texteditor (tiny_lyra)
Im TinyMCE-Editor gibt es die Schaltfläche **Lyra-Bausteine** (und im Menü Einfügen): Hinweisboxen (Information, Tipp, Achtung, Wichtig, Lernziele), Hervorhebungsbox, zwei oder drei Spalten, aufklappbare Abschnitte, nummerierte Schritte und Button-Links. Die Bausteine sehen auch in anderen Themes ordentlich aus. Freigabe über die Berechtigung `tiny/lyra:use`.

## 4. Dark Mode

Die Dark-Mode-Farben stellen Sie im Tab *Farben & Schrift* unter "Dark Mode" ein. Wie der Dark Mode eingeschaltet wird, hängt von der Moodle-Version ab.

**Moodle 5.3 und neuer:** Lyra verwendet die Farbmodus-Funktion von Moodle.

1. *Website-Administration > Darstellung > Boost > Farbmodi aktivieren* einschalten.
2. Standardmodus wählen: Hell, Dunkel oder System (folgt dem Gerät).
3. Personen wählen ihren Modus im Header.

**Moodle 5.0, 5.1 und 5.2:** Diese Versionen haben keine eigenen Farbmodi. Lyra bringt sie mit, standardmäßig sind sie aus.

1. *Website-Administration > Darstellung > Lyra*, Tab *Farben & Schrift*, Abschnitt "Dark Mode".
2. Einstellung **Dark Mode auf dieser Moodle-Version** wählen:
   - **Aus (immer hell):** wie bisher.
   - **Dem Gerät folgen:** dunkel, wenn Betriebssystem oder Browser der Besuchenden auf dunkel stehen. Ein Wechsel am Gerät wirkt sofort, ohne neues Laden der Seite.
   - **Immer dunkel:** alle Seiten dunkel.
3. Speichern. Zum Abschalten wieder "Aus" wählen.

Einen Umschalter im Header gibt es auf diesen Versionen nicht; Personen steuern den Modus über die Einstellung ihres Geräts. Lyra speichert dafür nichts und lädt nichts nach. Nach einem Update auf Moodle 5.3 verschwindet die Einstellung, dann gilt die Moodle-Einstellung.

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

Keine externen Anfragen, kein Tracking. Schriften liegen im Theme. Gespeichert wird nur die
Fokus-Modus-Präferenz; sie ist über die Moodle-Datenschutz-Werkzeuge exportierbar.

**Externe Anfragen durch Moodle selbst:** Lyra lädt nichts von fremden Servern. Moodle-Filter können es aber tun. Der Filter **MathJax** lädt seine Skripte standardmäßig von `cdn.jsdelivr.net`, sobald eine Seite Formeln enthalten könnte. Prüfen Sie im Netzwerk-Tab des Browsers, ob solche Anfragen auftreten. Abhilfe, je nach Bedarf:

1. Keine Formeln nötig: *Website-Administration > Plugins > Filter > Filter verwalten*, "MathJax" auf "Aus" stellen.
2. Formeln nötig: MathJax auf dem eigenen Server ablegen und unter *Filter > MathJax > MathJax-URL* die eigene Adresse eintragen.
3. Oder den CDN-Abruf in die Datenschutzerklärung aufnehmen.

## 8. Häufige Fragen

**Meine Farbänderung ist nicht sichtbar.** Prüfen Sie, ob der Browser die Seite neu geladen hat.
Ein Cache-Leeren ist nicht nötig. Bei eigenem SCSS dagegen schon.

**Auf der Startseite stehen Zahlen wie "98 %" oder "24/7", die nicht zu uns passen.** Das sind Beispielwerte aus der Vorlage "Learnteq Startseite". Ersetzen Sie sie vor dem Veröffentlichen: *Lyra Builder > Seiten*, Seite im visuellen Editor öffnen, Section "Kennzahlen" auswählen und jede Zahl ändern. Als Quelle können Sie statt "Eingetragener Wert" auch einen echten Wert aus Moodle wählen ("Anzahl Kurse", "Anzahl Lernende", "Anzahl Aktivitäten", "Anzahl Kursbereiche"). Das gilt für alle Texte und Bilder der Vorlagen.

**Der transparente Header ist nicht transparent.** Er wird nur auf der Startseite genutzt und nur,
wenn sie mit einem Hero aus dem Lyra Builder beginnt; sonst wäre Text unter dem Header verdeckt.

**Kann ich eigene Schriften nutzen?** Ja: variable WOFF2-Datei im Tab *Farben & Schrift* hochladen
und "Hochgeladene Schrift" wählen. Achten Sie auf die Lizenz der Schrift.
