# Änderungen

## [1.7.25] - 2026-12-30

- Baukasten 1.37.0: Updates kommen jetzt direkt von theme.michael-gahn.de. Automatische Updates sind aus, bis du sie mit deinem Konto einschaltest. Von Hand aktualisieren geht immer ohne Konto.

## Nächste Version – Updates nur noch über theme.michael-gahn.de

- Das Plugin fragt nicht mehr bei GitHub nach neuen Versionen. Updates kommen über theme.michael-gahn.de und erscheinen wie gewohnt unter „Plugins“.
- „Nach Updates suchen“ fragt sofort neu ab. Die Auswahl „Update-Kanal“ entfällt.

## 1.7.24 – Impressum in den E-Mails

- In den von Germanized eingefügten Rechtstexten entfällt die Divi-Zeile „Technische Umsetzung“ einschließlich Kontaktdaten und Website-Link. Der übrige Text bleibt erhalten.

## 1.7.23 – Trennlinien im Agenda-PDF

- Die Trennlinie steht unter der letzten Textzeile beider Spalten. Vor dem Seitenwechsel berücksichtigt der Export auch mehrzeilige Titel, Speaker und Hinweise.

## 1.7.22 – Vollständige Agenda-Bilder bei langen Listen

- Bei mehr als 7.000 Pixeln Höhe wird die gesamte Agenda verkleinert. Die letzten Termine und die Fußzeile bleiben im PNG sichtbar. Kürzere Bilder behalten ihre bisherigen Maße.

## 1.7.21 – Agenda-Bild und Schreibweise des Veranstaltungsnamens

- Die Vortragskarten werden im PNG wieder unterhalb des Kopfbereichs gezeichnet. Der Text des Veranstaltungsnamens und die Höhe des Kopfes haben getrennte Variablen.
- Mit der WordPress-Option `mc_event_year_in_title=0` bleibt die Jahreszahl auf Datumsangaben beschränkt. Der Standard für bestehende Installationen bleibt aktiviert.
- Doppelte Hashtags bei gleichlautendem Kurznamen vermeiden. Schreibweise in SharePic und Speakerprofil erhalten und die Profilspalten auf schmalen Bildschirmen untereinander anordnen.

## 1.7.20 – Feste Bühnenspalten in der Agenda

- In der Agenda bleiben alle Termine ihrer Bühne zugeordnet. Gleichzeitige Programmpunkte derselben Bühne stehen untereinander. Auf schmalen Bildschirmen wird die Agenda chronologisch untereinander dargestellt.

## 1.7.19 – Dezentere Vortragsdetails

- „Mehr lesen …“ als schlichten Textlink ohne Pfeil und mit normaler Schriftstärke gestalten.

## 1.7.18 – Kompakte Programmliste

- In der Stages-Listenansicht werden längere Vortragsbeschreibungen nach zwei Zeilen gekürzt. „Mehr lesen“ öffnet den vollständigen Text mit Titel, Bühne, Zeit und Speaker im bedienbaren Dialog. Kurze Texte bleiben vollständig sichtbar.

## 1.7.17 – Interne Speaker-Kontaktadresse

- Optionales E-Mail-Feld in der Speaker-Verwaltung, unabhängig vom Login-Konto. Die Adresse bleibt in einer eigenen Tabelle und ist nur für berechtigte Team-Konten im Backend sichtbar.
- Kontaktadresse kann in der Übersicht gesucht und beim Bearbeiten geändert oder geleert werden. Keine automatische Einladung oder Registrierung. Profil-Löschung und WordPress-Datenschutzanfragen berücksichtigen die Adresse.

## 1.7.16 – Vorträge im Speaker-Profil gruppieren

- Mehrere bestätigte Programmpunkte erscheinen in einer gemeinsamen Karte „Vorträge“ mit Titel, Bühne, Zeit und jeweiliger Agenda-Aktion. Der zusätzliche Abschnitt „Auch im Programm“ entfällt.

## 1.7.15 – Programm auch für angekündigte Bühnen

- Bühnen ohne veröffentlichte Programmpunkte erscheinen als eigener Tab bzw. eigene Karte mit einem Hinweis auf das kommende Programm.
- Die Stages-Übersicht nutzt auf großen Bildschirmen die tatsächliche Bühnenanzahl (bis vier Spalten). Der Agenda-Builder zeigt bei einem leeren Bühnenfilter ebenfalls einen Hinweis.

## 1.7.14 – Zwei Messeplan-Schalter

- Unter Messeplan lässt sich die Anzeige zentral aus- und einschalten: Menü, Buttons, integrierte Planbilder, Hinweise, Planabschnitt, Shortcodes und neue Mail-Links. Die Anreiseinformationen und Aussteller-CTA bleiben sichtbar.
- Separater Schalter für interaktives Scrollen/Zoomen in der Lightbox; statische Anzeige bleibt bei deaktivierter Bedienung zugänglich.

## 1.7.13 – Ein Storno- und Änderungshinweis in der Bestellbestätigung

- Der individuelle Germanized-Hinweis wird bei der tatsächlichen Ausgabe erkannt. Der zusätzliche Bestellmail-Hinweis entfällt dann. Andere Kundenmails und die Bestellbestätigung ohne individuellen Hinweis behalten den allgemeinen Hinweis.

## 1.7.12 – Storno und Ticketänderungen auf Anfrage

- Kunden können Ticketbestellungen nicht selbst stornieren. Kontakt zum Veranstaltungsteam über die Bestellübersicht.
- Ausgefüllte Tickets sind im Kundenkonto und beim serverseitigen Speichern gesperrt. Alte, unvollständige Tickets können einmalig vervollständigt werden.
- Hinweise in Kasse, Kundenkonto, Bestellmails, Zahlungsbestätigung und Teilnehmererinnerung.
- Freiwillige Einwilligungen bleiben separat widerrufbar.

## 1.7.11 – Sicherheit und Datenschutz

- Die Mediathek ist ohne Anmeldung nicht mehr über die REST-API auflistbar.
- Teilnehmerdaten löschen leert auch die Kopien aus der Kasse an der Bestellung. Rechnungsdaten bleiben.
- Die Löschfrist erfasst keine Tickets, die nach dem Veranstaltungstag gekauft wurden.
- Kontakt-, Aussteller- und Support-Formular können nicht mehr von einer Adresse für alle gesperrt werden.
- Wartelisteneinträge werden 7 Tage nach der Veranstaltung gelöscht.
- SVG-Logos mit maskiertem CSS werden abgelehnt.

## 1.7.10 – Agenda teilen

- Der Agenda-Link zeigt die geteilte Agenda (mit Name), darüber und darunter steht „Eigene Agenda erstellen“.
- Namensfeld der Agenda: Schrift bleibt beim Tippen hell.
- Verknüpfungen in drei einfachen Schritten; Begrüßung und Verabschiedung zählen als Moderation.
- Neutraler Standardtext unter dem Messeplan.

## 1.7.9 – Panels nie zusammenführen

- Panels und Programmpunkte mit mehreren Sprechern werden nicht mehr als doppelter Vortrag vorgeschlagen.

## 1.7.8 – Speaker-Profil zeigt das Programm

- Das Speaker-Profil zeigt alle bestätigten Auftritte aus dem Programm, mit Stage, Zeit und „Zur Agenda“ (auch Panel oder zweiter Vortrag).
- Nicht bestätigte Programmpunkte und Wunsch-Stage oder -Zeit erscheinen nicht mehr öffentlich.
- Reiter Verknüpfungen: vermutlich doppelte Vorträge werden erkannt und lassen sich mit einem Klick zusammenführen.

## 1.7.7 – Alles Eventbezogene über Einstellungen

- Hintergrundbild der Profilseiten ist einstellbar (Einstellungen → Farben).
- Mail-Editor bietet die eingestellte Haupt- und dunkle Farbe an.
- Mailvorlage „Teilnehmerwechsel“ nutzt den eingestellten Menünamen.

## 1.7.6 – Aufgeräumt

- Alt-Text für das Logo im Menü wird unabhängig vom Dateinamen des Logos gesetzt.

## 1.7.5 – Aus-Schalter für Mails, Technik-Mails

- Behoben: Ausgeschaltete Mails wurden trotzdem gesendet, gilt jetzt auch für die Wartelisten-Mails.
- Neu: eigene Empfängeradresse für technische Mails (Updates, Login-Warnungen).

## 1.4.5

- Logo im Kopfbereich bekommt einen Alt-Text („… – zur Startseite")

## 1.4.4

- Veranstaltungs-Zeiten für Google (Schema) nutzen jetzt die richtige Zeitzone je nach Datum (Februar = +01:00)

## 1.4.3

- Neuer Hinweistext im Balken über dem Footer: "Wir haben technisch einiges erneuert!"
- Messeplan im Fenster lässt sich jetzt per Klick aufs Bild vergrößern und scrollen
- DHL-Logo im Kopfbereich auf gelber Fläche, "Powered by" darüber (Vorgabe von DHL)

## 1.4.2

- Sicherheit: Scan-Bremse auch beim Zurücknehmen eines Check-ins
- Sicherheit: Teilnehmerliste auf dem Scanner läuft auch ohne Eventdatum nach 14 Tagen ab
- Sicherheit: Gesamtlimit pro Stunde bei Kontakt- und Ausstellerformular
- Sicherheit: Seitentitel und Badge-Vorlage werden sauberer maskiert
- Sicherheit: Ticket-PDF heißt nach der Ticket-Nummer, nicht mehr nach Teilen des Codes
- Sicherheit: Einladungslink gilt für Verwalter-Konten als Team-Konto

## 1.4.1

- Sicherheit: Offline-Check-ins werden nur noch mit Prüfwert übernommen, dazu gilt jetzt die Scan-Bremse
- Sicherheit: SVG-Logos von Ausstellern werden strenger gesäubert (nur erlaubte Elemente bleiben)

## 1.4.0
- Neu: Baukasten MGD Tools eingebaut. Unter Dashboard > Aktualisierungen gibt es jetzt einen Kasten mit „Nach Updates suchen“ und „Diese Seite im Lizenzsystem eintragen“. Er zeigt, ob die Domain bestätigt ist und ob die Freigabe da ist.
- Neu: Updates können jetzt auch von theme.michael-gahn.de kommen (auch private Pakete, mit Installations-Schlüssel, geprüft per Prüfsumme).
- Der bisherige GitHub-Weg bleibt vorerst als Rückfall, nichts ändert sich für bestehende Seiten.

## 1.3.7
- Neu: In der Pluginliste hat das Plugin jetzt ein Icon vor dem Namen.

## 1.3.6
- Neu: Klappt die Verbindung zu GitHub nicht, steht jetzt der Grund dabei (zum Beispiel „GitHub antwortet mit HTTP 404“). Das hilft bei der Fehlersuche mit dem Token.
- Fix: Die Suche in den Einstellungen findet jetzt auch „Updates“, „GitHub“ und „Token“ und springt direkt zum Abschnitt.

## 1.3.5
- Fix: „Speichern und prüfen“ und „Nach Updates suchen“ räumen jetzt auch die 10-Minuten-Pause nach einem Fehlversuch weg. Vorher blieb die Fehlermeldung, obwohl das Token inzwischen stimmte.

## 1.3.4
- Fix: Der Bildtext (Alt-Text) im Messeplan-Fenster sagt jetzt „Messeplan“ statt „Stadionplan“.

## 1.3.3
- Neu: Die Vortragsbeschreibung hat jetzt denselben Editor wie der Profiltext (fett, Listen, Links). Im Backend und im Profil-Bereich. Auf der öffentlichen Profilseite wird sie mit der Formatierung angezeigt.
- Neu: Längere Texte sind möglich. Ist ein Text zu lang, bleibt alles stehen, was eingegeben wurde, und es kommt nur ein Hinweis.
- Neu: Im Profil-Menü gibt es einen Knopf „Bearbeiten“.
- Fix: Unter der Willkommensnachricht erschien manchmal eine leere rosa Box. Sie ist weg.
- Fix: Der Knopf „Weiter“ im Fenster beim Anlegen des Profils reagiert wieder.
- Fix: Wer nicht angemeldet ist und eine Profilseite öffnet, kommt zur Anmeldung statt auf eine 404-Seite.
- Fix: Der Knopf in den E-Mails (zum Beispiel „Zur Anmeldung“) hat jetzt Innenabstand und weiße Schrift, auch in Mail-Programmen, die das sonst ignorieren. Die Mail sagt dem Mail-Programm außerdem „nur hell darstellen“, damit der dunkle Modus sie nicht verfärbt.

## 1.3.2
- Sicherheitsverbesserungen. Bitte zeitnah aktualisieren.
- Neu: Beim Ändern eines Teilnehmernamens im Backend gibt es den Haken „alten Einlass-Code sperren“. Er ist gesetzt. Nimm ihn raus, wenn du nur einen Tippfehler korrigierst. Wurde der Code gesperrt, muss das Ticket neu heruntergeladen werden.
- Neu: In E-Mails werden nur noch Links auf die eigene Website als Knopf angezeigt, fremde Links als normaler Link.

## 1.3.1
- Fix: Beim Tauschen des Messeplans werden jetzt auch die verkleinerten Bildkopien ersetzt. Vorher konnte man auf kleinen Bildschirmen noch den alten Plan sehen.
- Neu: Eigenes Plugin-Icon (sichtbar bei den Updates).

## 1.3.0
- Neu: Bei Speaker- und Aussteller-Profilen gibt es den Tab „Freigabe“. Dort stehen alle verknüpften Profile, die gespeichert wurden und auf dich warten. Du klickst nur noch auf „Bearbeiten“ oder „Veröffentlichen“.
- Neu: Tab „Verknüpfung fehlt“ mit allen Profilen ohne Konto. Dort geht „Einladen“, „Verknüpfen“ oder „Bearbeiten“.

## 0.121.0
- Neu: Einladen geht jetzt in zwei Schritten. Erst wählst du Speaker oder Aussteller, dann einen vorhandenen Eintrag aus der Liste oder „Neu anlegen“. Das Profil wird beim Anmelden direkt mit dem Konto verbunden.
- Neu: Oben rechts bei Speaker und Aussteller gibt es die Knöpfe „Einladen“ und „Verknüpfen“. Mit „Verknüpfen“ verbindest du ein vorhandenes Konto mit einem Profil.
- Neu: In der WordPress-Benutzerliste gibt es die Spalte „Profil“ mit einem pinken Knopf „Verknüpfen“. Fenster öffnen, Speaker oder Aussteller wählen, Eintrag wählen, fertig.
- Neu: Ein Konto kann Speaker und Aussteller gleichzeitig sein. Unter „Mein Profil“ wechselt man mit „Zum Aussteller-Profil wechseln“ bzw. „Zum Speaker-Profil wechseln“.
- Einladen und Verknüpfen dürfen nur Konten mit dem Recht „Sponsoren und Aussteller verwalten“ (Admins immer). Team-Konten verknüpft nur ein Admin.
- Bestehende Profildaten bleiben beim Verknüpfen unverändert. Ein Eintrag kann nicht an zwei Konten hängen, dazu gibt es eine klare Meldung.

## 0.120.0
- Neu: Menüpunkt „Messeplan“. Dort lädst du den Messeplan als PDF hoch (nur PDF, höchstens 20 MB). Die Datei bekommt von selbst einen passenden Namen, zum Beispiel messeplan-veranstaltung-2027-20261206.pdf. Danach ist der neue Plan überall getauscht: im Messeplan-Fenster und bei allen Links auf den alten Plan, auch auf Divi-Seiten. Der alte Plan bleibt in der Mediathek.
- Neu: Feste Adresse /messeplan.pdf springt immer auf den aktuellen Plan. Dazu die Shortcodes [mc_messeplan_pdf], [mc_messeplan_bild] und [mc_messeplan_link].

## 0.119.1
- Fix: Admins und Redakteure können jetzt ihr eigenes Speaker- oder Aussteller-Profil verbinden. Über den Einladungslink: zuerst mit dem Konto anmelden, dann auf „Profil verbinden und weiter“ klicken. Oder im Backend beim Profil das eigene Konto zuweisen. Fremde Team-Konten lassen sich weiterhin nicht zuweisen.
- Fix: Beim Verknüpfen mit einem vorhandenen Speaker oder Aussteller bleiben Text, Firma, Foto, Website und Logo-Größe erhalten. Vorher konnten sie geleert werden.
- Fix: Bilder von Team-Konten werden nicht mehr automatisch aus der Mediathek gelöscht.
- Die Einladungsmail an vorhandene Konten erklärt den richtigen Weg.

## 0.119.0
- Neu: Knopf „Duplizieren“ in der Programm-Liste. Er legt eine Kopie des Programmpunkts an, mit Stage, Zeit, Text, Hinweis und Sprechern. Die Kopie heißt „… (Kopie)“, ist zuerst ein Entwurf und öffnet sich gleich zum Bearbeiten.

## 0.118.3
- Fix: Programmeinblicke: Karten mit höchstens zwei Absätzen werden nicht mehr gekürzt. Vorher verschwand bei einem langen ersten Absatz der zweite, und der Knopf „Mehr Infos“ erschien, obwohl es nur zwei Absätze gab. Längere Karten werden weiter wie bisher gekürzt.

## 0.118.2
- Neu: Jede Partner-Kachel hat eine eigene Klasse aus dem Namen, z. B. `mc-pt--firma-xy`. Damit lässt sich eine einzelne Kachel im Custom Code anpassen (etwa die Hintergrundfarbe).

## 0.118.1
- Programm: Die Sprecher kommen jetzt aus der Speaker-Liste. Sind in einem Programmpunkt Sprecher angehakt, werden immer diese gezeigt, auch wenn im Textfeld noch etwas steht (z. B. „TBA“). Der freie Text gilt nur, wenn niemand angehakt ist.
- Programm: Stehen alle Namen aus dem Textfeld (auch Tabellenansicht oder CSV) genau so in der Speaker-Liste, werden sie beim Speichern automatisch angehakt.
- Programm: Im Formular steht die Speaker-Liste oben, das Textfeld darunter wird grau, sobald jemand angehakt ist. In der Tabellenansicht werden verknüpfte Sprecher nur angezeigt.

## 0.118.0
- Neu: Hilfe im Divi-Builder. Alles, was aus dem Plugin kommt (Partner-Logos, Programm, Speaker, Formulare, Menüs usw.), hat im Builder eine graue Schraffur, einen roten Rahmen und den Knopf „Zum Bearbeiten“ mit dem Hinweis, wo es gepflegt wird. Ein Klick speichert zuerst die Divi-Seite, zeigt einen Ladebildschirm und öffnet dann die passende Seite im Plugin-Backend (bei nur einem Partner gleich sein Formular). Bedienbar mit der Tastatur, ruhig bei „Bewegung reduzieren“. Auf der normalen Webseite ändert sich nichts.
- Neu: In der E-Mail-Liste (E-Mails > Aktiv) hat jede Mail einen Knopf „Vorschau“. Er zeigt die Mail mit Beispielwerten in einem Fenster.
- Fix: Die Stage-Überschrift im Programm ist immer weiß, auch wenn sie als h2 oder h4 ausgegeben wird.

## 0.117.2
- Fix: Der Profil-Knopf wird im Divi-Builder nicht mehr geladen. Vorher lag er oben rechts über dem Knopf „Speichern“.

## 0.117.1
- Lichtwelle im Hero mit Lichteffekt: zwei weiche Polarlicht-Schleier (Hauptfarbe, hellere Abstufung, Hauch Gelb) ziehen langsam, alle paar Sekunden gleitet ein sanfter Lichtstreif schräg durch und lässt die Punkte kurz aufleuchten.

## 0.117.0
- Neu: Hero-Animation „Lichtwelle“: ruhiges, langsam wogendes Punktfeld in der Hauptfarbe. Unter der Maus leuchten Punkte auf, weichen sanft aus und verbinden sich. Bei „Bewegung reduzieren“ steht sie still und reagiert nur auf die Maus.

## 0.116.0
- Neu: Menüpunkt „Custom Code“ (nur Admins): eigenes CSS, JavaScript, Kopf- und Fuß-HTML und Backend-CSS pro Website, in Reitern. Jedes Speichern muss bestätigt werden, die letzten 10 Stände bleiben als Revisionen (wiederherstellbar), Export und Import als Datei. Notschalter ?mc_codes=aus. Kein PHP.
- Neu: Hero-Animation wählbar (Custom Code > Eingebaute Effekte): Netz wie bisher, „Neuronales Netz mit Datenstrom“ oder keine.

## 0.115.1
- Farben: übersehene Pinktöne folgen jetzt auch der Hauptfarbe (Lasche „Ticket kaufen“, Netz-Animation im Hintergrund, leere Profilseite, SharePic). Ohne eigene Farben unverändert.

## 0.115.0
- Neu: Reiter „Aktiv / aus“ unter E-Mails: alle Mails in einer Liste, Suche, Filter nach Bereich und Status, Schalter an/aus je Mail, Knopf „Bearbeiten“ führt direkt zu Betreff und Text.

## 0.114.1
- Fehler aus 0.110 behoben: Dunkler Hintergrund im Kopf der Backend-Seiten (und dunkle Flächen, die --mc-dark nutzen) fehlte, weil die Farbvariable auf sich selbst verwies.

## 0.114.0
- Neu: Haken „Aktiv“ bei jeder Mail (E-Mails > Texte), für Plugin-Mails und Shop-Mails. Haken weg = Mail wird nicht gesendet, Testmails gehen weiter. Standard: alle aktiv.
- Mail-Fuß dezenter: Schrift kleiner, Links und Text blasser, weniger Abstand.

## 0.113.0
- Neu: Test-Tickets zum Scanner-Testen (Check-in > „Test-Ticket für den Scanner“): ohne Bestellung, ohne Rechnung, ohne Mail, Nummer TEST-001 usw., QR am Bildschirm oder als PDF, Check-in zurücksetzen, löschen. Zähler (Check-in, Übersicht) zählen Test-Tickets nicht mit.

## 0.112.0
- Neue Schalter in den Einstellungen: „Tickets nur an Unternehmer“ (B2B-Pflicht in der Kasse), „Leerer Warenkorb führt zur Ticket-Seite“, „Website-Anpassungen laden“ (Divi-Feinschliff, Animationen, Lasche, Cookie-Optik, Barrierefreiheits-Hilfen, Rabatt statt Gutschein, HSTS). MGD Messe: Standard an (wie bisher), MGD Event Tickets: Standard aus.
- Fehler aus 0.110 behoben: An Stellen, wo eine Farbe ein Wert ist (Mail-Editor-Farbliste, Diagrammbalken, Farbwähler Bühne, Bühnenfarben im Agenda-Bild, theme-color beim Scanner), stand eine CSS-Variable. Dort jetzt wieder echte Farbwerte. Die Mail-Farbliste ist wieder wie in 0.108.
- Sprachen-CSV: Zellen mit = + - @ werden beim Export entschärft (Excel-Formel-Schutz), beim Import wieder normal.
- Ticket-PDF ohne festes Logo (zeigt den Veranstaltungsnamen), Profilseiten ohne festes Hintergrundbild.

## 0.111.0
- Neu: Seite „Sprachen“ (wie Shopware-Textbausteine): alle rund 1.450 Texte des Plugins in einer durchsuchbaren Liste, Filter (Alle / übersetzt / fehlt) und Bereich (Webseite / Backend / Mails), Seiten zu 50. Sprachen hinzufügen, umbenennen, an/aus, löschen. Deutsch (Original) lässt sich umformulieren. Platzhalter wie %s oder {event} werden geprüft. CSV herunterladen und hochladen. Die Sprache folgt der WordPress-Sprache (Website bzw. Profil).

## 0.110.0
- Farben einstellbar (Einstellungen > Farben und im Einrichtungs-Assistenten): Hauptfarbe und dunkle Farbe, Abstufungen werden berechnet. Technisch CSS-Variablen (--mc-primary, --mc-primary-dark, --mc-primary-light, --mc-dark, --mc-dark-2, dazu -rgb). Diagramme, Ticket-PDF, Agenda- und SharePic-Bild und Mail-Standardfarben nehmen die Farben mit.
- Standardfarben: Blau (#2271b1) und Dunkelgrau (#1d2327).

## 0.109.0
- Erste öffentliche Version von MGD Event Tickets: Tickets mit QR-Code, Teilnehmer, Check-in-Scanner, Badges, Programm, Sponsoren, Rabatt-Codes, Warteliste, Statistik, Datenschutz, Einrichtungs-Assistent.
