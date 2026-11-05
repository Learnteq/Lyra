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

## 4. Dark Mode

Lyra verwendet die Farbmodus-Funktion von Moodle:
*Darstellung > Boost > Farbmodi aktivieren* und Standardmodus wählen (Hell, Dunkel, System).
Personen wählen ihren Modus im Header. Die Dark-Mode-Farben stellen Sie im Tab
*Farben & Schrift* ein.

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

## 8. Häufige Fragen

**Meine Farbänderung ist nicht sichtbar.** Prüfen Sie, ob der Browser die Seite neu geladen hat.
Ein Cache-Leeren ist nicht nötig. Bei eigenem SCSS dagegen schon.

**Der transparente Header ist nicht transparent.** Er wird nur auf der Startseite genutzt und nur,
wenn sie mit einem Hero aus dem Lyra Builder beginnt; sonst wäre Text unter dem Header verdeckt.

**Kann ich eigene Schriften nutzen?** Ja: variable WOFF2-Datei im Tab *Farben & Schrift* hochladen
und "Hochgeladene Schrift" wählen. Achten Sie auf die Lizenz der Schrift.
