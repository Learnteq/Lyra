# Lyra Builder: Anleitung für Seiten, Inhaltsblock und Texteditor-Bausteine

Diese Anleitung erklärt Schritt für Schritt, wie Sie mit Lyra eigene Seiten gestalten und Inhalte in Moodle einbinden. Sie richtet sich an Administrator:innen, Manager:innen und an Lehrende, die dafür freigeschaltet sind.

Lyra besteht aus vier Plugins, die zusammen installiert werden:

| Plugin | Was es tut | Wo Sie es finden |
|---|---|---|
| **Lyra Builder** (local_lyra) | Seiten mit dem visuellen Editor gestalten: Startseite, Landingpages, Inhalte für Blöcke. Dazu Formulare, Events, Kurskatalog, Pop-ups, News-Ticker und Lernerfolg | *Website-Administration > Darstellung > Lyra Builder* |
| **Lyra-Inhalt** (block_lyra) | Zeigt eine Lyra-Seite oder anstehende Events als Block auf Dashboard, Kurs- oder Kategorieseiten | Bearbeitungsmodus, "Block hinzufügen" |
| **Lyra-Bausteine** (tiny_lyra) | Fertige Elemente im Texteditor: Hinweisboxen, Spalten, aufklappbare Abschnitte, Schritte, Button-Links | Texteditor, Schaltfläche **Lyra-Bausteine** |
| **Lyra** (theme_lyra) | Das Design selbst | siehe Admin-Anleitung |

Die Bilder zeigen eine Testplattform; Ihre Inhalte sehen anders aus. Orange Rahmen mit Nummern markieren die Stellen, auf die sich die nummerierten Schritte beziehen.

## Inhalt

1. Wer darf was?
2. Eine neue Seite anlegen
3. Der visuelle Editor
4. Sections hinzufügen
5. Eine Section bearbeiten
6. Speichern, veröffentlichen, frühere Fassungen
7. Startseite und Landingpages
8. Formulare und Einsendungen
9. Events
10. Inhaltsblock "Lyra-Inhalt"
11. Lyra-Bausteine im Texteditor
12. Häufige Fragen

## 1. Wer darf was?

Die Rechte vergeben Sie unter *Website-Administration > Nutzer/innen > Rechte ändern > Rollen verwalten*.

| Berechtigung | Wofür | Standard |
|---|---|---|
| `local/lyra:design` | Seiten anlegen und Entwürfe bearbeiten | Manager:in |
| `local/lyra:publish` | Seiten veröffentlichen, wiederherstellen, löschen | Manager:in |
| `local/lyra:viewsubmissions` | Formular-Einsendungen ansehen, herunterladen, löschen | Manager:in |
| `local/lyra:useaiassist` | KI-Schreibassistent im Editor | Manager:in |
| `local/lyra:managecustomhtml` | Section "Eigenes HTML" (Sicherheitsrisiko) | niemand |
| `local/lyra:managewelcome` | Begrüßungstext eines Kurses | Lehrende, Manager:in |
| `block/lyra:addinstance` | Block "Lyra-Inhalt" in Kursen hinzufügen | Lehrende, Manager:in |
| `tiny/lyra:use` | Lyra-Bausteine im Texteditor | alle, die Texte bearbeiten |

Tipp: Wenn ein Redaktionsteam Seiten vorbereiten, aber nicht selbst veröffentlichen soll, geben Sie nur `local/lyra:design`.

## 2. Eine neue Seite anlegen

![Seitenliste mit Schaltfläche Neue Seite und Aktionen](images/builder/01-seiten.png)

1. Öffnen Sie *Website-Administration > Darstellung > Lyra Builder > Seiten*. Klicken Sie auf **Neue Seite** (1).
2. In der Liste finden Sie bei jeder Seite die **Aktionen** (2): die Schaltfläche **Bearbeiten** und daneben das Menü **...** mit Veröffentlichen, Einstellungen, Revisionen, Duplizieren, Exportieren und Löschen. Bei Seiten mit Formular steht dort auch **Einsendungen**.

![Formular Neue Seite](images/builder/02-neue-seite.png)

3. Geben Sie einen **Titel** ein (1), zum Beispiel "Sommerakademie 2027".
4. Die **Adresse (Slug)** (2) bildet den Link der Seite: `.../local/lyra/page.php?slug=sommerakademie`. Nur Kleinbuchstaben, Ziffern und Bindestriche.
5. Wählen Sie den **Seitentyp** (3):
   - **Landingpage**: eigene Seite mit eigenem Link.
   - **Startseite**: für die Startseite der Website (siehe Abschnitt 7).
   - **Blockinhalt**: wird nur in einem Block "Lyra-Inhalt" gezeigt.
   - **Dashboard** und **Kategorieseite**: Inhalte für diese Bereiche.
6. Bei **Beginnen mit** (4) wählen Sie eine Vorlage per Klick auf ihre Karte; das Vorschaubild zeigt, wie die Seite aussieht. Zum Beispiel "Learnteq: Startseite", "Studio: Startseite" oder "Leere Seite". Die Auswahl geht auch mit der Tastatur (Tab, dann Pfeiltasten).
7. Optional: **Nur für angemeldete Personen**, eine **Meta-Beschreibung** für Suchmaschinen und **Vor Suchmaschinen verbergen**.
8. **Änderungen speichern**. Der visuelle Editor öffnet sich.

Wichtig: Vorlagen enthalten Beispieltexte, Beispielbilder und Beispielzahlen (zum Beispiel "98 %" oder "24/7"). Ersetzen Sie alle vor dem Veröffentlichen.

## 3. Der visuelle Editor

![Visueller Editor mit Section-Liste, Hinzufügen und Veröffentlichen](images/builder/03-editor.png)

Der Editor hat zwei Bereiche: links die Liste der Sections, rechts die Live-Vorschau der Seite.

1. Die **Section-Liste** (1) zeigt alle Bausteine der Seite von oben nach unten. Je Section gibt es:
   - den **Griff** zum Verschieben per Drag and Drop, oder die **Pfeile** nach oben und unten,
   - das **Auge** zum Ausblenden (die Section bleibt erhalten, erscheint aber nicht auf der Seite),
   - **Duplizieren** und **Löschen**.
2. **Hinzufügen** (2) öffnet die Section-Bibliothek (Abschnitt 4).
3. **Veröffentlichen** (3) macht den Entwurf für alle sichtbar (Abschnitt 6).

Tastenkürzel: **Strg+S** speichert den Entwurf, **Strg+Z** macht rückgängig, **Strg+Y** stellt wieder her (Mac: Cmd statt Strg).

## 4. Sections hinzufügen

![Section-Bibliothek mit Suche, Kategorien und fertigen Bausteinen](images/builder/04-bibliothek.png)

1. Wählen Sie in der Liste die Section aus, **nach** der die neue erscheinen soll. Klicken Sie auf **Hinzufügen**.
2. Suchen Sie im **Suchfeld** (1), zum Beispiel nach "FAQ" oder "Kurse".
3. Oder filtern Sie nach **Kategorie** (2): Kurse und Events, Handlungsaufforderung, Vertrauen und Vorteile, Bilder und Video, Text und Struktur, Seitenkopf.
4. Klicken Sie auf einen Baustein (3). **Fertige Bausteine** bringen Beispielinhalt mit, den Sie danach anpassen. Leere Sections starten ohne Inhalt.

Verfügbare Sections: Hero (mit Kurssuche), Text, Bild und Text, Vorteile, Kurs-Grid (echte Kurse, auch als Karussell), Kategorie-Kacheln, Kennzahlen (eingetragen oder live gezählt), Call to Action, FAQ, Stimmen, Logos, Schritte, Team, Angebote und Preise, Video, Tabs, Countdown, Events, Formular, Trenner und Eigenes HTML.

Für einen ruhigen, modernen Startseiten-Stil: Hero in der Variante **Abgesetzt** (stark gerundete, leicht getönte Fläche mit Abstand zum Fensterrand) und darunter Kennzahlen in der Variante **Kacheln** (große Zahlen auf zarten Flächen in Primär-, Akzent- und Neutralfarbe, auf Wunsch mit Symbol pro Kennzahl). Für Bild und Text passen dazu die Varianten **Bild auf Fläche links** und **Bild auf Fläche rechts**, abwechselnd eingesetzt. Fertig zusammengestellt gibt es das als Seitenvorlage **Studio: Startseite** (beim Anlegen einer Seite unter „Beginnen mit“ als Karte mit Vorschaubild wählbar) und als einzelne Muster im Editor: „Hero auf abgesetzter Fläche“, „Kennzahlen als Kacheln“ und „Bild auf Fläche mit Text“.

## 5. Eine Section bearbeiten

![Einstellungen einer Section mit den Reitern Inhalt, Gestaltung, Sichtbarkeit](images/builder/05-section-bearbeiten.png)

1. Klicken Sie auf eine Section, in der Liste oder direkt in der Vorschau. Links erscheinen ihre Einstellungen mit drei **Reitern** (1):
   - **Inhalt**: Texte, Bilder, Links, Zahlen, Kursauswahl.
   - **Gestaltung**: Abstand, Hintergrund (zum Beispiel Markenverlauf), Breite, Ausrichtung, Anker für Sprunglinks, auf bestimmten Geräten ausblenden.
   - **Sichtbarkeit**: nur für angemeldete Personen oder Gäste, bestimmte Rollen, globale Gruppen, Sprachen oder einen Zeitraum.
2. Ändern Sie die **Felder** (2). Die Vorschau aktualisiert sich sofort.
3. Prüfen Sie die Seite auf **Desktop, Tablet und Handy** (3).
4. **Alle Sections** (oben links) bringt Sie zurück zur Liste.

**Bilder:** Klicken Sie in einem Bildfeld auf **Auswählen**. Die Mediathek öffnet sich; dort laden Sie Bilder hoch oder wählen vorhandene. Tragen Sie immer einen **Alternativtext** ein, der beschreibt, was auf dem Bild zu sehen ist. Hochgeladene Bilder sind öffentlich abrufbar, bitte keine vertraulichen Bilder verwenden.

**Videos:** YouTube und Vimeo laden erst, wenn Besucher:innen auf "Video laden" klicken. Vorher geht keine Anfrage an den Anbieter (DSGVO). Ergänzen Sie ein Transkript.

**KI-Schreibassistent** (wenn eingeschaltet, siehe Admin-Anleitung): An Textfeldern erscheint **KI**. Wählen Sie neu schreiben, verbessern, kürzen, einfache Sprache, einladender oder übersetzen. Der Vorschlag wird erst mit **Text übernehmen** eingesetzt.

## 6. Speichern, veröffentlichen, frühere Fassungen

1. Klicken Sie auf **Entwurf speichern** (oder Strg+S), um Ihre Änderungen zu sichern. Danach steht oben "Alle Änderungen gespeichert". Beim Verlassen mit ungespeicherten Änderungen fragt der Browser nach.
2. Besucher:innen sehen den Entwurf noch nicht. Erst **Veröffentlichen** macht ihn sichtbar.
3. Im Menü **...** (Mehr) finden Sie **Entwurf ansehen** (Vorschau in neuem Tab), **Seiteneinstellungen** (Titel, Adresse, Seitentyp), **Revisionen** und den **Experten-Editor (JSON)**.

![Revisionen einer Seite mit Wiederherstellen](images/builder/06-revisionen.png)

4. Jede veröffentlichte Fassung bleibt unter **Revisionen** erhalten (die letzten 30). Mit **Als Entwurf wiederherstellen** (1) holen Sie eine frühere Fassung zurück. Sie wird zum Entwurf; veröffentlichen Sie sie danach erneut.
5. **Exportieren** in der Seitenliste speichert eine Seite als Datei. Mit **Seite importieren** übertragen Sie sie auf eine andere Moodle-Website.

## 7. Startseite und Landingpages

**Eigene Startseite:**

1. Legen Sie eine Seite vom Typ **Startseite** an (zum Beispiel mit der Vorlage "Learnteq: Startseite") und veröffentlichen Sie sie.
2. Öffnen Sie *Lyra Builder > Einstellungen*. Wählen Sie bei **Startseite** Ihre Seite.
3. **Modus der Startseite:** "Ersetzen" blendet Neuigkeiten und Kursliste der Moodle-Startseite aus; "Über den Inhalten der Moodle-Startseite" zeigt Ihre Seite darüber.
4. Ab Moodle 5.2: Unter *Darstellung > Navigation* muss "Startseite aktivieren" eingeschaltet sein. Neue Sites starten mit ausgeschalteter Startseite; dann schickt Moodle nicht angemeldete Personen direkt zur Anmeldung und Angemeldete zum Dashboard. Ist eine Lyra-Startseite eingerichtet und die Moodle-Startseite aus, zeigt die Seitenliste des Builders einen Hinweis mit Link zur Einstellung. Moodle 5.0 hat diese Einstellung nicht.

**Startseiten nach Rolle:** Zeigen Sie unterschiedlichen Personen unterschiedliche Startseiten, zum Beispiel Lernenden ihre nächsten Schritte und Lehrenden ihre Werkzeuge.

![Einstellungen Startseiten nach Rolle](images/builder/11-startseiten-rollen.png)

1. Legen Sie für jede Gruppe eine Seite vom Typ **Startseite** oder **Landingpage** an und veröffentlichen Sie sie.
2. Öffnen Sie *Lyra Builder > Einstellungen*, Abschnitt **Startseiten nach Rolle**.
3. Wählen Sie bei **Regel 1: Seite** (1) die Seite, zum Beispiel "Start für Lehrende".
4. Wählen Sie die **Zielgruppe** (2): Alle, Angemeldete Personen oder Besucher:innen und Gäste.
5. Optional: Markieren Sie bei **Rollen** (3) eine oder mehrere Rollen (Strg oder Cmd gedrückt halten), zum Beispiel Trainer:in. Es zählt, ob die Person die Rolle irgendwo auf der Website hat, also auch in einem einzigen Kurs. Administrator:innen zählen als Manager:innen.
6. Legen Sie bei Bedarf weitere Regeln an (bis zu fünf) und speichern Sie.

Lyra prüft die Regeln **von oben nach unten**. Die erste passende Regel entscheidet. Passt keine Regel, erscheint die Startseite aus der Einstellung **Startseite**. Wer Lehrende und Lernende zugleich ist, sieht deshalb die Seite der weiter oben stehenden Regel. Zum Abschalten einer Regel wählen Sie bei **Seite** "Keine Regel". Wird eine Seite gelöscht, entfernt Lyra sie aus den Regeln.

Damit angemeldete Personen nach der Anmeldung auf der Startseite landen und nicht im Dashboard, stellen Sie unter *Website-Administration > Darstellung > Navigation* die Einstellung **Startseite für Nutzer/innen** auf "Startseite".

**Landingpages** sind unter `.../local/lyra/page.php?slug=IHR-SLUG` erreichbar. Verlinken Sie sie zum Beispiel im Mega-Menü oder im Footer (Admin-Anleitung).

## 8. Formulare und Einsendungen

1. Fügen Sie im Editor die Section **Formular** hinzu, am schnellsten den fertigen Baustein **Kontaktformular**.
2. Legen Sie die **Felder** fest: Text, E-Mail, langer Text, Auswahlmenü, Kontrollkästchen, Datum, Telefon, Zahl.
3. Tragen Sie bei **Einwilligung** einen Text ein, der Zweck und Löschfrist nennt. Ohne Text erscheint keine Einwilligungs-Checkbox.
4. Optional: Jede Einsendung zusätzlich per **E-Mail** an eine Adresse schicken.
5. Veröffentlichen.

![Einsendungen eines Formulars mit Download](images/builder/07-einsendungen.png)

6. Einsendungen sehen Sie in der Seitenliste über **Einsendungen**. Mit **Herunterladen** (1) erhalten Sie sie als CSV, Excel, ODS, JSON, HTML oder PDF. Einzelne oder alle Einsendungen lassen sich löschen.
7. Lyra löscht Einsendungen automatisch nach der Frist, die Sie im Formular unter **Gespeicherte Einsendungen löschen nach (Tagen)** einstellen (Standard 180 Tage).

Spam-Schutz ohne fremde Dienste: ein verstecktes Feld, eine Mindestzeit beim Ausfüllen und höchstens 5 Einsendungen in 10 Minuten pro Netzwerk. Es wird keine IP-Adresse gespeichert.

## 9. Events

Events müssen eingeschaltet sein: *Lyra Builder > Events*.

![Formular Neues Event](images/builder/08-event-anlegen.png)

1. **Website-Event:** Öffnen Sie `.../local/lyra/events.php` und klicken Sie auf **Neues Event**. **Kurs-Event:** im Kurs im Kursmenü **Events**.
2. Geben Sie den **Titel** (1) und den **Beginn** (2) ein, dazu Dauer, Beschreibung, Ort und optional einen Online-Link.
3. **Rückmeldungen erfragen** lässt Teilnehmende mit Ja, Vielleicht oder Nein antworten.
4. Bei **Plätze** (3) begrenzen Sie die Teilnehmerzahl; 0 bedeutet unbegrenzt. Ist das Event voll, ist "Ja" nicht mehr möglich.
5. **Änderungen speichern**. Danach können Sie **einladen**: einzelne Personen, alle Teilnehmenden eines Kurses oder eine globale Gruppe. Eingeladene erhalten eine Moodle-Mitteilung.

Events erscheinen im Moodle-Kalender und lassen sich als `.ics` in eigene Kalender übernehmen. Anlegen dürfen Personen mit `moodle/calendar:manageentries` (Manager:innen, Lehrende im Kurs).

Events zeigen Sie auf Seiten mit der Section **Events** oder im Block "Lyra-Inhalt" (Abschnitt 10).

## 10. Inhaltsblock "Lyra-Inhalt"

Mit dem Block zeigen Sie eine Lyra-Seite oder anstehende Events auf dem Dashboard, auf Kursseiten oder Kategorieseiten.

![Dialog Block hinzufügen mit Lyra-Inhalt](images/builder/09-block-hinzufuegen.png)

1. Öffnen Sie die Seite, auf der der Block erscheinen soll, und schalten Sie oben **Bearbeiten** ein.
2. Klicken Sie in der gewünschten Region auf **Block hinzufügen**. Lyra bietet zusätzlich vier Regionen: Band unter dem Header, Über dem Inhalt, Unter dem Inhalt, Band über dem Footer.
3. Wählen Sie **Lyra-Inhalt** (1).
4. Öffnen Sie am neuen Block das Menü (Zahnrad oder drei Punkte) und dort **'Lyra-Inhalt' konfigurieren**.
5. Wählen Sie bei **Inhalt**:
   - **Lyra-Seite**: dann bei **Lyra-Seite** eine veröffentlichte Seite (Typ Blockinhalt, Landingpage, Dashboard oder Kategorieseite).
   - **Anstehende Events**: dann bei **Angezeigte Events** "Automatisch", "Website-Events", "Website-Events und meine Kurse" oder "Aktueller Kurs".
6. Optional einen **Blocktitel** eintragen. Speichern.

Tipp: Ändern Sie später die Lyra-Seite und veröffentlichen sie, aktualisiert sich der Block überall von selbst.

## 11. Lyra-Bausteine im Texteditor

Überall, wo in Moodle der Texteditor (TinyMCE) erscheint, zum Beispiel in Textseiten, Kursbeschreibungen, Foren oder Aufgaben, gibt es die Schaltfläche **Lyra-Bausteine**.

![Texteditor mit geöffnetem Menü Lyra-Bausteine](images/builder/10-texteditor-bausteine.png)

1. Setzen Sie den Cursor an die Stelle, an der der Baustein erscheinen soll.
2. Klicken Sie in der Symbolleiste auf **Lyra-Bausteine** (1). Sie finden die Bausteine auch im Menü **Einfügen**.
3. Wählen Sie einen Baustein (2):
   - **Hinweisbox**: Information, Tipp, Achtung, Wichtig oder Lernziele.
   - **Hervorhebungsbox**: für einen wichtigen Satz.
   - **Spalten**: zwei oder drei Spalten nebeneinander, auf dem Handy untereinander.
   - **Aufklappbare Abschnitte**: erste Zeile Titel, folgende Zeilen Inhalt, eine Leerzeile zwischen den Abschnitten.
   - **Nummerierte Schritte**: ein Schritt pro Zeile.
   - **Button-Link**: ein Link, der wie ein Button aussieht.
4. Füllen Sie das kleine Formular aus und klicken Sie auf **Einfügen**. Den Text im Baustein können Sie danach direkt im Editor weiter bearbeiten.

Die Bausteine sind barrierefrei und sehen auch mit anderen Designs ordentlich aus. Wenn Lyra später nicht mehr aktiv ist, bleiben die Inhalte lesbar.

## 12. Häufige Fragen

**Meine Änderungen sind auf der Seite nicht zu sehen.** Sie sind noch im Entwurf. Klicken Sie im Editor auf **Veröffentlichen**.

**Eine Section fehlt auf der veröffentlichten Seite.** Prüfen Sie, ob sie ausgeblendet ist (Auge in der Liste) oder ob die **Sichtbarkeit** sie für Ihre Rolle, Sprache oder den Zeitraum verbirgt.

**Ich sehe den Lyra Builder nicht im Menü.** Ihnen fehlt `local/lyra:design`. Fragen Sie Ihre Administration.

**Die Section "Eigenes HTML" fehlt in der Bibliothek.** Sie braucht `local/lyra:managecustomhtml`. Die Berechtigung ist bewusst niemandem zugewiesen, weil eigenes HTML ein Sicherheitsrisiko sein kann.

**Wie bekomme ich eine alte Fassung zurück?** Über **Revisionen**, siehe Abschnitt 6.

**Welche Daten speichert Lyra?** Seiten und ihre Revisionen, Formular-Einsendungen (mit automatischer Löschung), Rückmeldungen zu Events. Alles ist über die Datenschutz-Werkzeuge von Moodle exportier- und löschbar.

Die Bilder dieser Anleitung erzeugt `tests/qa/docs-screenshots.js docs-shots.builder.json ../../docs/images/builder`.
