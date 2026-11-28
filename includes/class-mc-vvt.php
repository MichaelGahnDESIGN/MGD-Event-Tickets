<?php
defined( 'ABSPATH' ) || exit;

// VVT (Art. 30 DSGVO) - nur Vorschlag, im Backend pflegbar
class MC_VVT {

	// Felder je Eintrag
	public static function fields(): array {
		return array(
			'name'      => __( 'Tätigkeit', 'multichannel' ),
			'purpose'   => __( 'Zweck', 'multichannel' ),
			'basis'     => __( 'Rechtsgrundlage', 'multichannel' ),
			'subjects'  => __( 'Betroffene Personen', 'multichannel' ),
			'data'      => __( 'Daten', 'multichannel' ),
			'receivers' => __( 'Empfänger', 'multichannel' ),
			'third'     => __( 'Drittland', 'multichannel' ),
			'retention' => __( 'Löschfrist', 'multichannel' ),
			'security'  => __( 'Schutzmaßnahmen', 'multichannel' ),
		);
	}

	// Standard-Einträge
	public static function defaults(): array {
		$sec = 'Zugriff nur mit Rechten (Rollen), https, Zugriffsprotokoll, Sicherungen, Passwortschutz';
		return array(
			array( 'name' => 'Ticketverkauf und Bestellabwicklung', 'purpose' => 'Verträge abwickeln, Rechnungen stellen, Zahlungen verbuchen', 'basis' => 'Art. 6 Abs. 1 lit. b und c DSGVO', 'subjects' => 'Käufer (Kunden)', 'data' => 'Name, Firma, Rechnungsadresse, E-Mail, Telefon, USt-IdNr., Bestell-, Rechnungs- und Zahlungsdaten', 'receivers' => 'Zahlungsdienstleister (Nets Easy), Hoster, Steuerberatung', 'third' => 'Je nach Dienstleister prüfen (Auftragsverarbeitung, Standardvertragsklauseln)', 'retention' => '10 Jahre (§ 147 AO, § 257 HGB), danach löschen', 'security' => $sec ),
			array( 'name' => 'Teilnehmerverwaltung und Namensschilder', 'purpose' => 'Veranstaltung durchführen, Namensschilder drucken', 'basis' => 'Art. 6 Abs. 1 lit. b und f DSGVO (Organisation der Veranstaltung)', 'subjects' => 'Teilnehmer (auch Personen, die ein Kollege angemeldet hat)', 'data' => 'Name, Firma, optional E-Mail, Telefon', 'receivers' => 'Intern; Druck der Badges', 'third' => 'Keine', 'retention' => '12 Monate nach der Veranstaltung, dann anonymisieren', 'security' => $sec ),
			array( 'name' => 'Einlass und Check-in (QR-Code)', 'purpose' => 'Zutritt prüfen, doppelte Nutzung von Tickets verhindern', 'basis' => 'Art. 6 Abs. 1 lit. f DSGVO', 'subjects' => 'Teilnehmer, Einlass-Mitarbeiter (Konto)', 'data' => 'Ticket-Code, Name, Firma, Zeitpunkt des Einlasses, scannendes Konto', 'receivers' => 'Intern', 'third' => 'Keine (Kamera-Bild bleibt auf dem Gerät)', 'retention' => 'Wie Teilnehmerdaten; Scan-Protokoll 12 Monate', 'security' => $sec ),
			array( 'name' => 'QR-Code mit Link oder Kontaktkarte auf dem Namensschild', 'purpose' => 'Kontaktaustausch zwischen Teilnehmern', 'basis' => 'Einwilligung, Art. 6 Abs. 1 lit. a DSGVO (aktive Auswahl beim Bestellen oder im Ticketformular)', 'subjects' => 'Teilnehmer, die das wünschen', 'data' => 'Name, Firma, E-Mail, Telefon, Website (bei vCard öffentlich abrufbar über geheime Adresse)', 'receivers' => 'Alle, die den QR-Code scannen', 'third' => 'Keine', 'retention' => 'Bis Widerruf, spätestens 12 Monate nach der Veranstaltung', 'security' => 'Widerruf jederzeit im Ticketformular; geheime, nicht erratbare Adresse' ),
			array( 'name' => 'Warteliste für ausverkaufte Tickets', 'purpose' => 'Interessenten benachrichtigen, wenn Tickets frei werden', 'basis' => 'Einwilligung, Art. 6 Abs. 1 lit. a DSGVO (Häkchen im Formular)', 'subjects' => 'Interessenten', 'data' => 'Name, E-Mail, gewünschte Anzahl, Zeitpunkte', 'receivers' => 'Intern; E-Mail-Versand über den Mail-Dienst der Seite', 'third' => 'Je nach E-Mail-Dienst prüfen', 'retention' => 'Bis zur Benachrichtigung bzw. spätestens nach der Veranstaltung', 'security' => $sec ),
			array( 'name' => 'Programm und Sprecher', 'purpose' => 'Veranstaltungsprogramm veröffentlichen', 'basis' => 'Art. 6 Abs. 1 lit. b und f DSGVO; Foto: Einwilligung (lit. a)', 'subjects' => 'Sprecher, Moderatoren', 'data' => 'Name, Firma/Rolle, Kurzvita, Foto, Website', 'receivers' => 'Besucher der Website', 'third' => 'Keine', 'retention' => 'Bis Widerruf oder Ende der Veranstaltungsreihe', 'security' => $sec ),
			array( 'name' => 'Sponsoren, Aussteller und Medienpartner', 'purpose' => 'Partner präsentieren (Logo-Raster)', 'basis' => 'Art. 6 Abs. 1 lit. b und f DSGVO', 'subjects' => 'Partner (überwiegend Firmen)', 'data' => 'Firmenname, Logo, Website', 'receivers' => 'Besucher der Website', 'third' => 'Keine', 'retention' => 'Vertragsdauer plus Verjährungsfrist', 'security' => $sec ),
			array( 'name' => 'Zugriffsprotokoll und Sicherheit', 'purpose' => 'Nachweis, wer wann auf Daten zugegriffen hat; Missbrauch erkennen', 'basis' => 'Art. 6 Abs. 1 lit. f DSGVO', 'subjects' => 'Mitarbeiter mit Zugang', 'data' => 'Konto, Aktion, Zeitpunkt (keine Inhalte)', 'receivers' => 'Intern', 'third' => 'Keine', 'retention' => '12 Monate, dann löschen', 'security' => $sec ),
		);
	}

	public static function get(): array {
		$v = get_option( 'mc_vvt' );
		return ( is_array( $v ) && ! empty( $v ) ) ? $v : self::defaults();
	}

	public static function save( array $rows ): void {
		$clean = array();
		foreach ( $rows as $r ) {
			if ( ! is_array( $r ) || '' === trim( (string) ( $r['name'] ?? '' ) ) ) {
				continue;
			}
			$row = array();
			foreach ( array_keys( self::fields() ) as $k ) {
				$row[ $k ] = sanitize_textarea_field( (string) ( $r[ $k ] ?? '' ) );
			}
			$clean[] = $row;
		}
		update_option( 'mc_vvt', $clean, false );
	}

	// Verantwortlicher (aus Firmendaten, sonst Seitenname)
	public static function controller(): string {
		$n = (string) MC_DB::setting( 'seller_name', '' );
		return '' !== $n ? $n . ', ' . MC_DB::setting( 'seller_street', '' ) . ', ' . MC_DB::setting( 'seller_zip', '' ) . ' ' . MC_DB::setting( 'seller_city', '' ) : get_bloginfo( 'name' );
	}
}
