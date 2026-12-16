<?php
defined( 'ABSPATH' ) || exit;

// Suche in Einstellungen: Feld auf Übersicht + Einstellungen, findet Seiten + Einstellungen
class MC_Settings_Search {

	// Einstellung => [Titel, Stichworte, Seite]
	private static function items(): array {
		return array(
			array( 'Farben der Website', 'design hauptfarbe standardfarben', 'mc-einstellungen', 'mc-tab-web' ),
			array( 'Logos als EPS annehmen', 'eps svg ghostscript upload schalter wächter', 'mc-einstellungen', 'mc-tab-web' ),
			array( 'Messeplan: Bild, PDF und Text', 'standplan halle plan', 'mc-einstellungen', 'mc-tab-plan' ),
			array( 'Ticket-Nummer: Präfix und Stellen', 'nummer format', 'mc-einstellungen', 'mc-tab-tickets' ),
			array( 'Name der Veranstaltung', 'event name titel messe', 'mc-einstellungen', 'mc-tab-event' ),
			array( 'Datum der Veranstaltung', 'event datum termin tag', 'mc-einstellungen', 'mc-tab-event' ),
			array( 'Ort der Veranstaltung', 'location stadion kalender pdf', 'mc-einstellungen', 'mc-tab-event' ),
			array( 'Seite „Mein Programm"', 'agenda favoriten adresse url', 'mc-einstellungen', 'mc-tab-web' ),
			array( 'Rabatt-Link Ziel', 'gutschein code link tickets seite', 'mc-einstellungen', 'mc-tab-tickets' ),
			array( 'Warteliste automatisch benachrichtigen', 'waitlist mail auto', 'mc-einstellungen', 'mc-tab-tickets' ),
			array( 'Aufbewahrung Bestelldaten und Teilnehmerdaten', 'löschfrist speicherdauer jahre monate dsgvo', 'mc-einstellungen', 'mc-tab-system' ),
			array( 'Ab welchem Bestellstatus entstehen Tickets', 'status bezahlt in bearbeitung abgeschlossen wartestellung', 'mc-einstellungen', 'mc-tab-tickets' ),
			array( 'WLAN Zugangsdaten für die Bestätigungs-Mail', 'wifi passwort benutzer', 'mc-emails' ),
			array( 'LinkedIn und Facebook Event-Links', 'social media links mail', 'mc-emails' ),
			array( 'Welche Produkte sind Tickets / Badge-Farbe', 'produkte ticketart silber gold standard', 'mc-tickets' ),
			array( 'Badge-Vorlage: Größe, Spalten, Felder', 'etikett format druck mm vorlage', 'mc-badges' ),
			array( 'Sprecher, Stages und Programmpunkte', 'agenda zeiten bühne vortrag', 'mc-programm' ),
			array( 'Sponsoren-Pakete und Logo-Größen', 'partner aussteller raster logos', 'mc-partner' ),
			array( 'Rabatt-Code anlegen oder versenden', 'gutschein prozent betrag ablauf', 'mc-rabatt' ),
			array( 'Verarbeitungsverzeichnis und Löschfristen', 'dsgvo datenschutz vvt auskunft', 'mc-datenschutz' ),
			array( 'Check-in und Scanner-Zugang', 'einlass qr scan', 'mc-checkin' ),
			array( 'Mail-Texte der Warteliste (Betreff, Text)', 'wartelistemail bestätigung tickets wieder frei platzhalter', 'mc-emails' ),
			array( 'Selbsttest: Bestellung bis Check-in', 'test prüfen testbestellung qr', 'mc-einstellungen', 'mc-tab-help' ),
			array( 'Verkaufszeit der Tickets (von / bis)', 'sale zeitraum shop sichtbar produkt datum uhrzeit', 'multichannel' ),
			array( 'E-Mail-Empfänger fürs Team (Kontakt, Anfragen)', 'team adresse empfänger regel livegang mail', 'mc-emails' ),
			array( 'Rechte und Rollen', 'verwalter einlass team zugriff', 'mc-einstellungen', 'mc-tab-help' ),
			array( 'Updates (GitHub-Token) und Nach Updates suchen', 'update updates github token version aktualisieren release neu', 'mc-einstellungen', 'mc-updates' ),
		);
	}

	// Index fürs JS: Seiten (mit Beschreibung) + Einstellungen, nur was der Nutzer darf
	public static function index(): array {
		$out   = array();
		$pages = MC_Admin::pages();
		foreach ( $pages as $slug => $p ) {
			if ( current_user_can( $p[1] ) ) {
				$out[] = array( 't' => $p[0], 'k' => $p[3], 'u' => admin_url( 'admin.php?page=' . $slug ), 'g' => 'Seite' );
			}
		}
		foreach ( self::items() as $i ) {
			if ( isset( $pages[ $i[2] ] ) && current_user_can( $pages[ $i[2] ][1] ) ) {
				$out[] = array( 't' => $i[0], 'k' => $i[1], 'u' => admin_url( 'admin.php?page=' . $i[2] ) . ( isset( $i[3] ) ? '#' . $i[3] : '' ), 'g' => 'Einstellung · ' . $pages[ $i[2] ][0] );
			}
		}
		return $out;
	}

	// Suchfeld ausgeben
	public static function box(): void {
		echo '<div class="mc-ssearch"><input type="search" id="mc-ssearch" placeholder="' . esc_attr__( 'Einstellungen und Seiten suchen …', 'multichannel' ) . '" aria-label="' . esc_attr__( 'Einstellungen suchen', 'multichannel' ) . '" autocomplete="off"><ul id="mc-ssearch-res" hidden></ul></div>';
	}
}
