<!-- MGD-HEADER -->
<p align="center"><a href="https://Michael-Gahn.de"><img src=".github/readme/mgd-logo.png" alt="Michael Gahn DESIGN" width="48"></a></p>

<p align="center"><img src=".github/readme/banner.svg" alt="MGD Event Tickets" width="100%"></p>

<p align="center">
  <img alt="Lizenz" src="https://img.shields.io/github/license/MichaelGahnDESIGN/MGD-Event-Tickets?label=Lizenz">
  <img alt="Sprache" src="https://img.shields.io/badge/Sprache-PHP-2f6fed">
  <a href="https://Michael-Gahn.de"><img alt="by Michael Gahn DESIGN" src="https://img.shields.io/badge/by-Michael%20Gahn%20DESIGN-cd1616"></a>
</p>
<!-- /MGD-HEADER -->

# MGD Event Tickets

Copyright (c) 2026 Michael Gahn DESIGN - https://Michael-Gahn.de

[![License: GPL-2.0-or-later](https://img.shields.io/badge/License-GPL--2.0--or--later-blue.svg)](LICENSE)
[![WordPress: ab 6.5](https://img.shields.io/badge/WordPress-ab%206.5-21759B.svg)](#was-brauche-ich)
[![PHP: ab 8.0](https://img.shields.io/badge/PHP-ab%208.0-777BB4.svg)](#was-brauche-ich)
[![WooCommerce: Pflicht](https://img.shields.io/badge/WooCommerce-Pflicht-96588A.svg)](#was-brauche-ich)

Ein **WooCommerce-Plugin** von Michael Gahn DESIGN für **Messen, Konferenzen und Events**: Tickets mit QR-Code, Teilnehmer, Check-in am Einlass, Namensschilder, Programm, Speaker, Sponsoren, Rabatt-Codes, Warteliste und Datenschutz. Alles in deinem eigenen WordPress, ohne fremden Ticket-Dienst.

> [!NOTE]
> **Stand: Pre-Alpha.** Das Plugin läuft produktiv auf einer großen Fachmesse. Diese öffentliche Fassung ist neu. Bitte erst auf einer Testseite ausprobieren.

## Das Problem

Wer eine Veranstaltung mit WooCommerce verkauft, braucht schnell viele Bausteine: ein Ticket mit QR-Code statt nur einer Rechnung, Namen der Teilnehmer, einen Scanner am Einlass, Namensschilder, ein Programm mit Bühnen und Speakern, Sponsoren-Logos und eine saubere Löschung der Daten nach der Messe. Meist sind das fünf verschiedene Plugins oder ein teurer externer Ticket-Dienst, der die Daten deiner Besucher bekommt.

**MGD Event Tickets** bringt das in einem Plugin zusammen. Verkauft wird weiter ganz normal mit WooCommerce. Ein Ticket ist ein WooCommerce-Produkt vom Typ „Ticket".

## Die wichtigsten Funktionen

| Funktion | Was du davon hast |
| --- | --- |
| **Tickets mit QR-Code** | Jedes gekaufte Ticket bekommt einen geheimen Code, einen QR-Code und eine Ticket-Nummer (z. B. `2027-0001`, Präfix und Stellen einstellbar). Bei Storno wird das Ticket ungültig. |
| **Teilnehmer eintragen** | Käufer tragen nach dem Kauf Name, Firma und E-Mail jeder Person ein, auch ohne Kundenkonto. Erinnerung per Mail, wenn Namen fehlen. |
| **Ticket als PDF** | Mit QR-Code, Ticket-Nummer und Veranstalter. Download im Kundenkonto und per Link in der Mail. |
| **Check-in-Scanner** | Einlass mit der Handy-Kamera unter `/scanner/`. Doppelte Scans werden gemeldet, stornierte Tickets abgelehnt. Läuft auch ohne Internet in der Halle. |
| **Check-in-Übersicht** | Wer ist schon da? Zahlen pro Ticketart und pro Stunde. |
| **Namensschilder (Badges)** | Etiketten-Vorlagen und Direktdruck mit QR-Code, Farben je Ticketart. |
| **Programm** | Bühnen, Zeiten, Vorträge, Speaker. Import und Export als CSV. Besucher stellen sich „Mein Programm" zusammen (Kalender-Datei und Bild). |
| **Speaker und Aussteller** | Einladen per Link, eigene Profilseiten (`/speaker/name`, `/aussteller/name`), Freigabe durch das Team. |
| **Sponsoren und Partner** | Logo-Raster nach Art (Aussteller, Sponsoren, Medienpartner …), Pakete, Logo-Größe anpassbar. |
| **Rabatt-Codes und Warteliste** | Codes mit Zeitraum, Rabatt-Link, Versand per Mail. Warteliste für ausverkaufte Tickets mit automatischer Benachrichtigung. |
| **E-Mails** | Eigenes Mail-Design mit Live-Vorschau, alle Texte bearbeitbar, Testmail. Auch die WooCommerce-Mails bekommen das Design. |
| **Statistik** | Verkäufe, Umsatz, Ticketarten, Rabatte und Check-ins auf einen Blick. |
| **Datenschutz** | Auskunft und Löschung, Löschfristen, Zugriffsprotokoll, Hilfe für das Verarbeitungsverzeichnis. |
| **Rollen und Rechte** | Eigene Rollen (z. B. Verwalter, Rabatt-Codes) und Rechte pro Bereich. |
| **Farben** | Hauptfarbe und dunkle Farbe einstellen, alle Abstufungen werden berechnet. |
| **Sprachen** | Alle Texte durchsuchen, umformulieren und in weitere Sprachen übersetzen (wie Textbausteine in Shopware). |
| **Einrichtungs-Assistent** | Drei Schritte nach dem Aktivieren: Veranstaltung, Adresse und Ticket-Nummern, Mails. |
| **Updates** | Neue Versionen erscheinen in WordPress wie gewohnt unter „Plugins". Kein Schlüssel nötig. |

## Was brauche ich?

| Anforderung | Wert |
| --- | --- |
| WordPress | ab Version 6.5 |
| PHP | ab Version 8.0 |
| WooCommerce | installiert und aktiv |
| Lizenz | GPL-2.0-or-later |
| Empfohlen | Ein Plugin für Rechnungen (z. B. Germanized) und eines für die Zahlung (PayPal, Kreditkarte …). Das macht MGD Event Tickets nicht selbst. |

## Installation

1. Lade die neueste ZIP-Datei herunter: [Releases](https://github.com/MichaelGahnDESIGN/MGD-Event-Tickets/releases). Die Datei heißt `mgd-event-tickets-0.112.0.zip` (die Zahl ändert sich). **Nicht** „Source code" nehmen.
2. Öffne in WordPress: **Plugins → Installieren → Plugin hochladen**.
3. Wähle die ZIP-Datei aus und klicke auf **Jetzt installieren**.
4. Klicke auf **Plugin aktivieren**.
5. Es öffnet sich der **Einrichtungs-Assistent**. Fülle die drei Schritte aus oder klicke auf „Speichern und später weitermachen".

> [!NOTE]
> **👤 FÜR ENTWICKLER** — Ordnername im Plugin-Verzeichnis: `mgd-event-tickets`. Interne Namen (Tabellen `wp_mc_…`, Optionen `mc_…`, Textdomain `multichannel`, REST-Namespace `multichannel/v1`) sind bewusst kurz und bleiben bei Updates gleich.

## Erste Schritte (Schritt für Schritt)

### 1. Veranstaltung einrichten
Im Menü links findest du jetzt den Punkt mit dem Namen deiner Veranstaltung (am Anfang „Meine Veranstaltung"). Unter **Einstellungen** trägst du ein:
- Name, Datum, Ort, Adresse und Veranstalter (steht auf dem Ticket-PDF)
- Kurzname für Hashtags, Slogan, Beschreibung
- Farben (Hauptfarbe und dunkle Farbe)

### 2. Ticket anlegen
1. **Produkte → Neues Produkt**.
2. Bei „Produktdaten" den Typ **Ticket** wählen.
3. Name (z. B. „Besucher-Ticket"), Preis und Lagerbestand eintragen, **Veröffentlichen**.
4. Optional: Verkaufszeitraum (ab wann, bis wann) einstellen.

Jedes gekaufte Ticket bekommt jetzt automatisch Code, QR-Code und Ticket-Nummer.

### 3. Programm, Speaker und Partner (optional)
- **Programm**: Bühnen und Vorträge anlegen.
- **Speaker** und **Aussteller-Profile**: Personen einladen. Sie bekommen einen Link und pflegen ihr Profil selbst.
- **Sponsoren & Aussteller**: Logos hochladen und Pakete zuordnen.

### 4. Seiten bauen mit Shortcodes

> **Was ist ein Shortcode?** Ein kurzer Text in eckigen Klammern, zum Beispiel `[mc_programm]`. Du fügst ihn in eine Seite ein (Text-Modul, Code-Modul oder Shortcode-Block). WordPress zeigt dort dann den Inhalt an.

| Du schreibst | Das erscheint |
| --- | --- |
| `[mc_ticketkarten ids="12,13"]` | Ticket-Karten mit Preis und Kauf-Knopf (IDs der Ticket-Produkte) |
| `[mc_programm]` | Das Programm mit Reitern je Bühne |
| `[mc_mein_programm]` | „Mein Programm" der Besucherin oder des Besuchers |
| `[mc_agenda]` | Eigene Agenda zusammenstellen und als Bild speichern |
| `[mc_partner kind="exhibitor" columns="4"]` | Logo-Raster (Arten: `exhibitor`, `sponsor`, `media`, `powered`, `afterwork`) |
| `[mc_partner_inline kind="powered" label="Powered by:"]` | Kleine Logo-Zeile, z. B. im Kopfbereich |
| `[mc_profile_liste]` | Übersicht der Speaker bzw. Aussteller |
| `[mc_kontakt]` | Kontaktformular an das Team |
| `[mc_sharepic]` | Bild-Generator zum Teilen in Social Media (Rahmen in den Einstellungen) |

### 5. Einlass am Veranstaltungstag
1. Öffne auf dem Handy `https://deine-seite.de/scanner/`.
2. Melde dich mit einem Konto an, das das Recht „Check-in" hat.
3. Erlaube den Zugriff auf die Kamera und halte das Handy über den QR-Code.
   - Grün: eingecheckt.
   - Gelb: Dieses Ticket war schon da.
   - Rot: unbekannt oder storniert.
4. Kein Internet in der Halle? Der Scanner arbeitet weiter und gleicht später ab.

## Logos hochladen

| Wer | Erlaubt |
| --- | --- |
| Aussteller und Partner | SVG (bis 1 MB). EPS (bis 5 MB), wenn der Schalter an ist |
| Speaker | SVG oder PNG. EPS, wenn der Schalter an ist |

EPS-Schalter: in den Einstellungen „Logos auch als EPS annehmen“ (ab Werk aus). Der Server braucht dafür Ghostscript. Das Ergebnis wird als SVG gespeichert.

So klappt es:

1. Text im Logo vorher in **Pfade** umwandeln (Illustrator: „Schrift > In Pfade umwandeln“). Sonst wird die Datei abgelehnt.
2. Keine Fotos oder Pixelbilder in die SVG einbetten. Auch das wird abgelehnt.
3. CMYK oder Pantone wird angenommen, die Farben können am Bildschirm leicht abweichen.
4. Nach dem Hochladen das Logo einmal auf der Website ansehen.

Admins: Divi 5 entfernt beim Hochladen Farbangaben aus SVGs. Ab Version 1.6.1 fängt das Plugin das bei einfachen Dateien ab.

## Einstellungen im Überblick

| Einstellung | Wofür |
| --- | --- |
| Name im Backend-Menü | So heißt der Menüpunkt (leer = Name der Veranstaltung) |
| Erlaubte Adressen | Auf welchen Domains das Plugin aktiviert werden darf. Die eigene Adresse wird automatisch eingetragen. Dev-Seiten beginnen mit `dev.` |
| Ticket-Nummer | Präfix (z. B. `KID-`) und Anzahl der Stellen. Gilt nur für neue Tickets. |
| Update-Kanal | „Stabil" (empfohlen) oder „Vorab" (Testversionen, nur für Testseiten) |
| Farben | Hauptfarbe und dunkle Farbe, oder Standardfarben |
| Nur an Unternehmer verkaufen | Firma und Haken „Ich bestelle als Unternehmer" werden Pflicht (B2B) |
| Leerer Warenkorb → Ticket-Seite | Statt eines leeren Warenkorbs kommt die Ticket-Seite |
| Website-Anpassungen | Feinschliff für Divi-Seiten (Kopf- und Fußzeile, Animationen, Lasche „Ticket kaufen" …). Standard: aus. Nur einschalten, wenn deine Seite dafür gebaut ist. |
| Bestellstatus für Tickets | Ab welchem Status Tickets entstehen (z. B. „In Bearbeitung") |
| Aufbewahrung | Wie lange Bestell- und Teilnehmerdaten bleiben |

## Sprachen und eigene Texte

Unter **Sprachen** stehen alle rund 1.500 Texte des Plugins.

1. **Deutsch (Original)** kannst du direkt umformulieren. Leeres Feld heißt: Original.
2. **+ Sprache hinzufügen**, z. B. English (`en_US`), dann die Texte übersetzen.
3. Suche, Filter („Fehlt noch", „Übersetzt") und Bereiche (Webseite, Backend, Mails) helfen beim Finden.
4. **CSV herunterladen** und **hochladen**, z. B. für ein Übersetzungsbüro.

Welche Sprache angezeigt wird, entscheidet WordPress: auf der Webseite die Sprache der Website, im Backend die Sprache in deinem Profil.

> [!WARNING]
> **⚠️ FALLSTRICK** — Platzhalter wie `%s`, `%1$s` oder `{event}` müssen in der Übersetzung genauso vorkommen. Sonst wird die Zeile nicht gespeichert, damit nichts kaputtgeht.

## Updates

Neue Versionen erscheinen in WordPress unter **Plugins** mit „Jetzt aktualisieren". Das Plugin fragt dafür bei GitHub und bei theme.michael-gahn.de nach der neuesten Version. Mit „Nach Updates suchen" geht es sofort.

**Meldung der Installation (ab Werk eingeschaltet):** Das Plugin meldet höchstens einmal am Tag an theme.michael-gahn.de, dass es installiert ist. Gesendet werden unter anderem die **Domain deiner Website**, die Plugin-Version und eine zufällige Installations-ID. Abschalten: unter **MGD Tools** den Schalter „Installation bei Michael Gahn DESIGN melden" ausschalten. Schalte ihn **vor** dem Löschen des Plugins aus, sonst wird die Installation nicht abgemeldet. Die Verbindungen des Plugins stehen im Abschnitt „Datenschutz“ dieser README; für deine Datenschutzerklärung bitte die Angaben dort prüfen.

## Datenschutz und Sicherheit

- Alle Daten (Bestellungen, Teilnehmer, Check-ins) bleiben in **deiner** WordPress-Datenbank. Es gibt keinen fremden Ticket-Dienst.
- Keine Besucher-Tracker und keine externen Schriften im eigenen Code gefunden. In der Verwaltung gibt es eine Liste „Weitere Plugins" und die Meldung der Installation (siehe oben).
- Der QR-Code enthält nur einen zufälligen 32-stelligen Code, keine Namen.
- Auskunft und Löschung über die WordPress-Datenschutz-Werkzeuge, Löschfristen nach der Messe einstellbar.
- ⚠️ Anonymisiert wird **nur, wenn du klickst**. Nichts läuft von selbst. Der Textvorschlag im Plugin verspricht „spätestens 12 Monate": Das stimmt nur, wenn du wirklich rechtzeitig klickst. Passe den Satz sonst an.
- Alle Aktionen im Backend prüfen Rechte und Sicherheits-Token. Formulare haben Spam-Bremsen.
- CSV-Exporte sind gegen Formel-Tricks in Excel geschützt.

> [!WARNING]
> **⚠️ FALLSTRICK** — Teilnehmerdaten sind personenbezogene Daten. Ergänze deine Datenschutzerklärung (ein Textvorschlag steht unter **Werkzeuge → Datenschutz → Leitfaden**) und prüfe die Löschfristen in den Einstellungen.

## Grenzen

- Rechnungen, Steuern und Zahlungsarten kommen von WooCommerce und deinen Zahlungs-Plugins.
- Das Plugin ist für die **klassische WooCommerce-Kasse** gebaut. Mit der neuen Block-Kasse fehlen einzelne Felder (z. B. der Unternehmer-Haken).
- Bilder für Standplan und SharePic-Rahmen lädst du selbst hoch. Ohne sie bleiben diese Bereiche leer.
- Die Mail-Texte (Bestellbestätigung usw.) stellst du unter **E-Mails → Texte** ein, nicht unter Sprachen.

## Version

Aktuelle Version: siehe [Releases](https://github.com/MichaelGahnDESIGN/MGD-Event-Tickets/releases) und [CHANGELOG.md](CHANGELOG.md).

---

## Verwandte MGD Projekte

| Projekt | Beschreibung |
|---------|-------------|
| [MGD eBook](https://github.com/MichaelGahnDESIGN/MGD-eBook-WordPress) | EPUB-Dateien in WordPress hochladen und mit Cover anzeigen |
| [MGD Giveaway](https://github.com/MichaelGahnDESIGN/MGD_Giveaway_WP-Plugin) | Formulare mit Download-Link für Gratis-eBooks und PDFs |
| [MGD WP SEO Tool](https://github.com/MichaelGahnDESIGN/MGD-WP-SEO-Tool) | Meta-Titel und Beschreibung prüfen, mit Vorschau |
| [MGD Divi5-Dev](https://github.com/MichaelGahnDESIGN/MGD_Divi5-Dev_SKILL) | Divi 5 Entwicklungs-Workflow für WordPress |

→ Alle öffentlichen Projekte: [github.com/MichaelGahnDESIGN](https://github.com/MichaelGahnDESIGN)

---

<!-- MGD-USAGE-SUPPORT:START -->
> [!CAUTION]
> **Nutzung auf eigene Gefahr**
>
> Die Nutzung dieses Projekts erfolgt auf eigene Verantwortung. Prüfe Funktionen, Anleitungen und Ergebnisse für deinen konkreten Einsatzzweck und sichere betroffene Daten vor Änderungen. Tests und Beispiele können nicht alle Systemumgebungen und Anwendungsfälle abdecken.

> [!TIP]
> **Support durch Michael Gahn DESIGN**
>
> Unterstützung bei Einrichtung, individuellen Anpassungen und Fehleranalyse erhältst du bei [Michael Gahn DESIGN](https://michael-gahn.de/kontakt/) oder per E-Mail an [Anfrage@Michael-Gahn.de](mailto:Anfrage@Michael-Gahn.de). Der Support kann kostenpflichtig sein; Umfang und Kosten werden vorab abgestimmt.
<!-- MGD-USAGE-SUPPORT:END -->

## Lizenz

Dieses Projekt steht unter der [GNU GPL v2 oder neuer](https://www.gnu.org/licenses/old-licenses/gpl-2.0.html). Den vollständigen Text enthält die Datei [LICENSE](LICENSE).

Enthaltene fremde Bausteine: [jsQR](https://github.com/cozmo/jsQR) (Apache-2.0) für den Kamera-Scanner, siehe `assets/vendor/LICENSE-jsQR.txt`.

## Impressum

**Angaben gemäß § 5 DDG (Digitale-Dienste-Gesetz)**

Michael Gahn DESIGN  
Michael Gahn  
Dr.-Theodor-Brugsch Str. 12  
08529 Plauen  
Sachsen  
Deutschland

Tel.: +49 (0) 151 59156639  
E-Mail: Anfrage@Michael-Gahn.de

Umsatzsteuer-Identifikationsnummer gemäß § 27 a Umsatzsteuergesetz:  
Ust-ID: DE288143343


## Lizenzvertrag und Dienste

Lizenz: GPL-2.0-or-later, siehe `LICENSE`. Hinweise zu Marke, Namensnennung und dem offiziellen Update-Service: `MGD-HINWEISE.md`. Updates und Support gibt es optional über ein Konto auf https://theme.michael-gahn.de (Bedingungen: /nutzungsbedingungen). Ohne Konto läuft das Produkt weiter.

_Keine Rechtsberatung._
