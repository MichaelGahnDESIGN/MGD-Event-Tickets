# Datenschutz: MGD Event Tickets für WordPress und WooCommerce

**Entwurf, bitte anwaltlich prüfen lassen.**

Stand: Code vom 13.12.2026 (eingebauter MGD-Baukasten 1.23.0).
Hier steht nur, was im Programmcode zu sehen ist. Was die Server der Gegenseite mit den Daten machen, ist nicht geprüft.
Einen Textvorschlag liefert auch das Plugin selbst (WordPress-Datenschutz-Leitfaden). Bitte die Hinweise unter Punkt 2 beachten, bevor du ihn übernimmst.

## 1. Kurz gesagt

- Das Plugin verarbeitet **viele personenbezogene Daten**: Ticketkäufer, Teilnehmer, Einlass, Warteliste, Profile von Referenten und Ausstellern, Formulare und E-Mails.
- Diese Daten liegen in deiner eigenen WordPress-Datenbank. Ein fremder Ticket-Dienst wird nicht benutzt.
- Nach außen gehen Anfragen für Updates, die Meldung der Installation und eine Liste weiterer Plugins (Punkt 5).
- Im eigenen Code wurden keine eigenen Cookies, keine Tracker und keine fremden Schriften gefunden.
- Löschfristen laufen **nicht von selbst**. Du musst den Knopf zum Anonymisieren drücken.

## 2. Wichtig vor dem Livegang

- Das Plugin zählt täglich, welche Tickets über der Frist sind (eingestellt: 12 Monate nach der Veranstaltung). Anonymisiert wird erst, wenn du klickst. Der Textvorschlag im Plugin sagt "spätestens 12 Monate". Das stimmt nur, wenn du wirklich klickst.
- Beim Anonymisieren werden in der Ticket-Tabelle Name, Firma, E-Mail, Telefon und QR-Link geleert.
- Die Angaben aus der Kasse stehen zusätzlich **an der WooCommerce-Bestellung** (Feld `_mc_attendees`). Im Code wurde nichts gefunden, das dieses Feld leert. Lösche es bei Bedarf selbst.
- Beim Löschen auf Antrag bleiben Tickets anderer Personen aus derselben Bestellung erhalten.

## 3. Was Besucher und Teilnehmer eingeben

| Wo | Daten |
|---|---|
| Kasse | Rechnungsdaten über WooCommerce, je Ticket Name, Firma, E-Mail, ggf. Telefon, Essenswahl, Wunsch für den QR-Code, Bestätigung als Unternehmer mit Zeitpunkt |
| Mein Konto | Teilnehmer nachtragen oder ändern, gemerkte Programmpunkte |
| Einlass | Zeitpunkt des Check-ins, wer gescannt hat, Ergebnis |
| Warteliste | Name, E-Mail, Ticket, Anzahl, Zeitpunkt der Einwilligung. Unbestätigte Einträge werden nach 2 Tagen gelöscht |
| Profil (Referent, Aussteller) | Benutzerkonto, Name, Firma, Text, Website, soziale Netzwerke, Foto, Logo. Diese Angaben können öffentlich auf der Website erscheinen |
| Formulare (Kontakt, Aussteller-Anfrage, Support) | Name, E-Mail, Nachricht. Sie werden per E-Mail verschickt, eine Speicherung in der Datenbank wurde nicht gefunden |

**QR-Code und Kontaktkarte:** Der Einlass-Code ist eine zufällige Zeichenfolge. Wählt ein Teilnehmer "Kontaktkarte", kann **jeder, der den Link oder QR-Code kennt**, die Kontaktkarte (vCard mit Kontaktdaten) ohne Anmeldung abrufen. Suchmaschinen wird mitgeteilt, sie nicht aufzunehmen. Stornierte oder abgewählte Karten sind nicht mehr abrufbar.

**Schutz vor Spam und zu vielen Versuchen:** Bei Formularen, Warteliste, Registrierung und Scanner-Anmeldung wird eine Prüfsumme (md5) der IP-Adresse kurz zwischengespeichert (meist 1 Stunde, Scanner-Anmeldung 15 Minuten). Eine Prüfsumme ist keine sichere Anonymisierung.

**E-Mails:** Das Plugin verschickt E-Mails über WordPress, zum Beispiel Ticketbestätigung, Erinnerung an fehlende Teilnehmernamen (höchstens wöchentlich), Gutscheine, Einladungen, Warteliste und eigene Rundmails. Welcher Mail-Dienst dahinter steckt, hängt von deiner Website ab.

**Teilen-Knöpfe:** Links zu Facebook, LinkedIn, WhatsApp und Threads öffnen die fremde Seite erst beim Klick.

## 4. Was gespeichert wird

| Ort | Inhalt | Beim Löschen des Plugins |
|---|---|---|
| Eigene Tabelle Tickets | Bestellnummer, Codes, Teilnehmerdaten, QR-Wunsch, Essenswahl, Check-in | bleibt |
| Eigene Tabelle Check-ins | Ticket, Ergebnis, scannendes Konto, Zeit | bleibt |
| Eigene Tabellen Warteliste, Einwilligungen, Einladungen | siehe oben. Einwilligungen mit verschlüsselter Prüfsumme statt E-Mail-Adresse | bleibt |
| Eigene Tabellen Profile, Referenten, Partner, Programm | Namen, Texte, Bilder, Links | bleibt |
| Eigene Tabelle `mc_speaker_contacts` | Optionale interne Speaker-Kontakt-E-Mail mit Profil-ID, getrennt von öffentlichen Profilen und Benutzerkonten | bleibt |
| Eigene Tabelle Zugriffsprotokoll | Konto, Aktion, Objekt, Zeit. Löschen älter als 365 Tage nur per Klick | bleibt |
| WooCommerce-Bestellung | Teilnehmerangaben aus der Kasse, Essenswahl, Unternehmer-Bestätigung | bleibt |
| Benutzerkonto | gemerkte Programmpunkte, Profil-Einstellungen, Zeitpunkte von Einwilligung und Hinweis-Mails | bleibt |
| Ordner `uploads` | hochgeladene Bilder | bleibt |

Beim Löschen entfernt das Plugin nur ein gespeichertes GitHub-Token und den Update-Zwischenspeicher. **Alle Teilnehmer- und Bestelldaten bleiben absichtlich erhalten.** Wer sie loswerden will, muss sie selbst löschen.

**Auskunft und Löschung:** Unter WordPress "Werkzeuge" (Personenbezogene Daten exportieren oder löschen) sind Tickets, Teilnehmer, Einwilligungen und gemerkte Programmpunkte angebunden. Prüfe selbst, ob Profile und weitere Angaben vollständig erfasst sind.

Die interne Speaker-Kontaktadresse dient der organisatorischen Kontaktpflege. Nur berechtigte Team-Konten können sie im Backend sehen und ändern. Sie wird beim Leeren des Feldes, beim Löschen des Profils oder einer bestätigten WordPress-Löschanfrage zur Adresse entfernt; der WordPress-Datenschutzexport berücksichtigt sie auch ohne Benutzerkonto. Der Verantwortliche prüft die erforderliche Aufbewahrungsdauer. Die Adresse löst weder Versand noch Anmeldung aus.

**CSV- und PDF-Dateien:** Was du herunterlädst (Listen, Namensschilder, Protokoll), liegt danach auf deinem Gerät. Dort musst du selbst löschen.

**Offline-Scanner:** Das Handy am Einlass kann die Teilnehmerliste speichern (Name, Firma, Ticketart, Bestellnummer, Zahlstatus, Check-in). Sie wird 7 Tage nach der Veranstaltung ungültig (ohne Datum 14 Tage nach dem Laden) und dann beim nächsten Öffnen des Scanners gelöscht. Es gibt auch einen Knopf zum Löschen.

## 5. Verbindungen nach außen

Bei jeder Verbindung sieht die Gegenseite technisch die IP-Adresse deines Webservers.

### 5.1 Update-Prüfung über GitHub

Zusätzlich zum Baukasten fragt das Plugin bei `https://api.github.com/repos/MichaelGahnDESIGN/MGD-Event-Tickets` nach der neuesten Version (Ergebnis wird 12 Stunden gemerkt). Gesendet wird die Kennung `MGD-Messe/` mit der Plugin-Version. Ein GitHub-Token wird nur mitgeschickt, wenn du eines eingetragen hast (nicht nötig).

### 5.1a EPS-Wächter

Nur wenn der EPS-Upload eingeschaltet ist, fragt das Plugin einmal täglich `https://ubuntu.com/security/notices.json` nach Sicherheitsmeldungen zu Ghostscript. Gesendet werden der Ubuntu-Codename des Servers und die Kennung `MGD-EPS-Check`, nicht die Adresse der Website. Wie bei jedem Abruf sieht die Gegenseite die IP-Adresse des Servers.

### 5.2 Eingebauter MGD-Baukasten (gilt für die Verwaltung)

| Wann | Ziel | Was wird gesendet |
|---|---|---|
| Meldung der Installation und Update-Prüfung (eingeschaltet, solange du sie nicht abschaltest. Höchstens einmal am Tag im Verwaltungsbereich, außerdem bei der Update-Suche) | `https://theme.michael-gahn.de/api/v1/updates/mgd-event-tickets.json` | zufällige Installations-ID, Plattform (`woocommerce`), Domain der Website, Plugin-Version, nach der ersten Meldung ein Installations-Schlüssel, Kennung `MGDInstallClient` |
| Update-Prüfung bei abgeschalteter Meldung oder bei Ausfall | `https://theme.michael-gahn.de/plugin-updates/mgd-event-tickets.json` | keine Angaben zur Website, nur die Kennung des Programms |
| Meldung abschalten | `https://theme.michael-gahn.de/api/v1/installs` | Löschauftrag mit Produktname, Installations-ID und Schlüssel |
| Update installieren | `github.com` (Release-Datei, ggf. Weiterleitung) | Standard-Kennung von WordPress (enthält üblicherweise WordPress-Version und Adresse der Website) |
| Liste "Weitere Plugins" (Zwischenspeicher 15 Minuten) | `https://theme.michael-gahn.de/api/v1/recommendations/woocommerce.json` | keine Angaben zur Website, nur Kennung `MGDKit` mit Plattform |
| Bilder zur Liste | `https://theme.michael-gahn.de/uploads/catalog/` | dein Server holt die Bilder, der Browser lädt nur die Kopien |
| Klick auf "Installieren" | `https://theme.michael-gahn.de/api/v1/updates/<produkt>.json`, danach `github.com` | wie bei Update-Prüfung und Installation |
| Konto-Status (nur mit Installations-Schlüssel, beim Öffnen von MGD Tools oder der Update-Seite) | `https://theme.michael-gahn.de/api/connect/status` | Produktname, Installations-ID, Schlüssel |
| Konto verbinden oder trennen (nur auf Klick) | `https://theme.michael-gahn.de/api/connect/`, im Browser `theme.michael-gahn.de/app/verbinden` | Produktname, Installations-ID, Schlüssel, Einmal-Code. Die Gegenseite ruft deine Website auf, um die Domain zu prüfen |

Die Meldung schaltest du unter MGD Tools mit dem Schalter "Installation bei Michael Gahn DESIGN melden" ab.

**Achtung:** Beim Löschen dieses Plugins wird die Meldung **nicht** automatisch abgemeldet (in `uninstall.php` wurde keine Abmeldung gefunden). Schalte die Meldung deshalb vorher ab.
Laut Kommentar im Code werden Einträge auf dem Server nach 12 Monaten ohne Meldung gelöscht (nicht geprüft).

Die Lizenzprüfung ist für dieses Plugin ausgeschaltet.

Der Baukasten speichert unter anderem `mgd_install_mgd_event_tickets`, Einträge mit `mgd_kit_` und `mgd_tools_` sowie den Ordner `uploads/mgd-kit-catalog`. Diese werden beim Löschen dieses Plugins nach dem Code nicht entfernt.

## 6. Cookies und Browser-Speicher

Eigene Cookies wurden im Code nicht gefunden. WordPress und WooCommerce setzen ihre üblichen Cookies (Anmeldung, Warenkorb). Die Scanner-Anmeldung kann "angemeldet bleiben" nutzen.

| Speicher im Browser | Wofür | Wer |
|---|---|---|
| `localStorage` `mc_myprog` (und ein Merker je Benutzerkonto) | gemerkte Programmpunkte | Besucher |
| `localStorage` `mc_ag_name` | Name für den eigenen Programmplan | Besucher |
| `localStorage` / `sessionStorage` `mc_auto`, `mc_manual`, `mc_ar`, `mc_ma` | Einstellungen von Scanner und Verwaltung | Personal |
| `IndexedDB` und Service-Worker-Zwischenspeicher | Offline-Scanner (Teilnehmerliste, offene Check-ins) | Personal |
| `localStorage` `mgd-mode` bzw. `mgd-color` | Darstellung im Verwaltungsbereich | Verwaltung |

Für angemeldete Besucher werden gemerkte Programmpunkte zusätzlich im Benutzerkonto gespeichert.

## 7. Nicht geprüft

- Was die Gegenseiten (theme.michael-gahn.de, GitHub, Mail-Dienst) speichern und wie lange.
- Eigener Code, den du im Plugin einträgst, sowie andere Plugins (zum Beispiel Cookie-Banner oder Zahlungsarten).
- Fremde Adressen, die du selbst einträgst (zum Beispiel Bilder oder Dateien für den Standplan).
- Ob Auskunft und Löschung wirklich alle Angaben erfassen.

## 8. Textbaustein für deine Datenschutzerklärung

> **Tickets und Veranstaltung**
>
> Verantwortlich: [Name und Anschrift]
>
> Beim Ticketkauf verarbeiten wir Ihre Bestelldaten und je Ticket die Angaben zum Teilnehmer (Name, Firma, E-Mail, ggf. Telefon und Essenswahl), um den Vertrag zu erfüllen, Namensschilder zu erstellen und den Einlass durchzuführen. Am Eingang wird Ihr Ticket-Code gescannt und der Zeitpunkt des Einlasses gespeichert.
>
> Nur auf Ihren Wunsch drucken wir einen QR-Code auf Ihr Namensschild. Er führt zu Ihrer Website oder zu Ihrer Kontaktkarte. Wer den Code scannt, kann diese Angaben abrufen. Sie können den Wunsch jederzeit ändern.
>
> Für die Warteliste, Profile und Anfragen über unsere Formulare verarbeiten wir die Angaben, die Sie dort machen. Profile von Referenten und Ausstellern können wir öffentlich zeigen. Zum Schutz vor Missbrauch speichern wir kurzzeitig eine Prüfsumme Ihrer IP-Adresse.
>
> Teilnehmerdaten anonymisieren oder löschen wir nach [Frist eintragen]. Bestell- und Rechnungsdaten bewahren wir nach den gesetzlichen Fristen auf. Sie haben das Recht auf Auskunft, Berichtigung, Löschung, Einschränkung, Widerspruch und Datenübertragbarkeit sowie das Recht, sich bei einer Aufsichtsbehörde zu beschweren.
>
> Rechtsgrundlage: [bitte prüfen lassen, z. B. Vertrag (Art. 6 Abs. 1 lit. b DSGVO), Einwilligung (lit. a) und berechtigtes Interesse (lit. f)]
