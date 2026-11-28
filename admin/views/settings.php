<?php
// Einstellungen
defined( 'ABSPATH' ) || exit;

$statuses = function_exists( 'wc_get_order_statuses' ) ? wc_get_order_statuses() : array();
$active   = MC_Tickets::active_statuses();
?>
<div class="wrap mc-wrap">
	<header class="mc-head"><h1><?php echo esc_html( $title ); ?></h1><span class="mc-pill"><?php echo esc_html( 'v' . MC_VERSION ); ?></span></header>
	<?php MC_Actions::show_flash(); ?>
	<?php MC_Settings_Search::box(); ?>
	<section class="mc-card">
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="mc-form">
			<input type="hidden" name="action" value="mc_save_settings">
			<?php wp_nonce_field( 'mc_save_settings' ); ?>
			<label><?php esc_html_e( 'Name der Veranstaltung', 'multichannel' ); ?>
				<input type="text" name="event_name" value="<?php echo esc_attr( MC_Event::name() ); ?>"></label>
			<p class="mc-wide"><a class="button" href="<?php echo esc_url( MC_Wizard::url() ); ?>"><?php esc_html_e( 'Einrichtungs-Assistent öffnen', 'multichannel' ); ?></a></p>
			<label><?php esc_html_e( 'Name im Backend-Menü', 'multichannel' ); ?>
				<input type="text" name="brand_name" value="<?php echo esc_attr( mc_brand() ); ?>" <?php disabled( defined( 'MC_BRAND' ) ); ?>>
				<span class="mc-muted"><?php echo esc_html( defined( 'MC_BRAND' ) ? __( 'Kommt gerade aus der wp-config.php (MC_BRAND).', 'multichannel' ) : __( 'Leer lassen = Name der Veranstaltung.', 'multichannel' ) ); ?></span></label>
			<label><?php esc_html_e( 'Erlaubte Adressen (Hosts), eine pro Zeile', 'multichannel' ); ?>
				<textarea name="allowed_hosts" rows="3" <?php disabled( defined( 'MC_ALLOWED_HOSTS' ) ); ?>><?php echo esc_textarea( implode( "\n", MC_Hosts::allowed() ) ); ?></textarea>
				<span class="mc-muted"><?php esc_html_e( 'Nur dort darf das Plugin aktiviert werden. Dev-Seiten beginnen mit dev.', 'multichannel' ); ?></span></label>
			<label><?php esc_html_e( 'Ticket-Nummer: Präfix (optional, z. B. KID-)', 'multichannel' ); ?>
				<input type="text" name="ticket_prefix" maxlength="6" value="<?php echo esc_attr( (string) MC_DB::setting( 'ticket_prefix', '' ) ); ?>">
				<span class="mc-muted"><?php echo esc_html( 'Vorschau: ' . MC_Ticket_No::format( (string) MC_DB::setting( 'ticket_prefix', '' ), MC_Event::year(), 1, (int) MC_DB::setting( 'ticket_digits', 4 ) ) . ' (gilt nur für neue Tickets, vergebene Nummern bleiben)' ); ?></span></label>
			<label><?php esc_html_e( 'Ticket-Nummer: Stellen (3 bis 6)', 'multichannel' ); ?>
				<input type="number" name="ticket_digits" min="3" max="6" value="<?php echo esc_attr( (string) (int) MC_DB::setting( 'ticket_digits', 4 ) ); ?>"></label>
			<label><?php esc_html_e( 'Update-Kanal', 'multichannel' ); ?>
				<select name="update_channel">
					<option value="stable" <?php selected( MC_Updater::channel(), 'stable' ); ?>><?php esc_html_e( 'Stabil (nur freigegebene Versionen)', 'multichannel' ); ?></option>
					<option value="vorab" <?php selected( MC_Updater::channel(), 'vorab' ); ?>><?php esc_html_e( 'Vorab (auch Testversionen, nur für Testseiten)', 'multichannel' ); ?></option>
				</select></label>
			<input type="hidden" name="b2b_only" value="0"><label style="display:flex;gap:8px;align-items:center"><input type="checkbox" name="b2b_only" value="1" <?php checked( (bool) MC_DB::setting( 'b2b_only', 0 ) ); ?>> <?php esc_html_e( 'Tickets nur an Unternehmer verkaufen (Firma und Haken „Ich bestelle als Unternehmer" sind Pflicht)', 'multichannel' ); ?></label>
			<input type="hidden" name="empty_cart_redirect" value="0"><label style="display:flex;gap:8px;align-items:center"><input type="checkbox" name="empty_cart_redirect" value="1" <?php checked( (bool) MC_DB::setting( 'empty_cart_redirect', 0 ) ); ?>> <?php esc_html_e( 'Leerer Warenkorb führt zur Ticket-Seite (Adresse wie beim Rabatt-Link)', 'multichannel' ); ?></label>
			<input type="hidden" name="site_tweaks" value="0"><label style="display:flex;gap:8px;align-items:center"><input type="checkbox" name="site_tweaks" value="1" <?php checked( mc_site_tweaks() ); ?>> <?php esc_html_e( 'Website-Anpassungen laden (für Divi: Feinschliff von Kopf- und Fußzeile, Animationen, Lasche „Ticket kaufen", Cookie-Banner-Optik, Barrierefreiheits-Hilfen, „Rabatt" statt „Gutschein", HSTS). Nur einschalten, wenn die Seite dafür gebaut ist.', 'multichannel' ); ?></label>
			<?php $mc_pal = MC_Colors::palette(); ?>
			<div class="mc-wide mc-colors" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:10px 24px;align-items:start;padding:14px 16px;border:1px solid #e3e3ea;border-radius:10px">
				<strong style="grid-column:1/-1"><?php esc_html_e( 'Farben', 'multichannel' ); ?></strong>
				<label style="display:flex;gap:8px;align-items:center"><input type="checkbox" name="color_default" value="1" <?php checked( ! MC_Colors::custom() ); ?>> <?php esc_html_e( 'Standardfarben verwenden', 'multichannel' ); ?></label>
				<label><?php esc_html_e( 'Hauptfarbe (Knöpfe, Links, Akzente)', 'multichannel' ); ?><br><input type="color" name="color_primary" value="<?php echo esc_attr( $mc_pal['primary'] ?? '#d9076d' ); ?>" style="width:90px;height:38px;padding:2px"></label>
				<label><?php esc_html_e( 'Dunkle Farbe (Kopfzeilen, dunkle Flächen)', 'multichannel' ); ?><br><input type="color" name="color_dark" value="<?php echo esc_attr( $mc_pal['dark'] ?? '#12111d' ); ?>" style="width:90px;height:38px;padding:2px"></label>
				<span class="mc-muted" style="grid-column:1/-1"><?php esc_html_e( 'Wer eine Farbe ändert, nimmt den Haken bei „Standardfarben" raus. Hellere und dunklere Abstufungen werden automatisch berechnet. Die Mails haben eigene Farben unter E-Mails > Design.', 'multichannel' ); ?></span>
			</div>
			<label><?php esc_html_e( 'Datum der Veranstaltung', 'multichannel' ); ?>
				<input type="date" name="event_date" value="<?php echo esc_attr( MC_Event::date_iso() ); ?>"></label>
			<label><?php esc_html_e( 'Kurzname / Hashtag (z. B. EVT27)', 'multichannel' ); ?>
				<input type="text" name="event_short" value="<?php echo esc_attr( MC_Event::short() ); ?>"></label>
			<label><?php esc_html_e( 'Veranstaltungsort (Name, z. B. Stadion oder Halle)', 'multichannel' ); ?>
				<input type="text" name="event_venue" value="<?php echo esc_attr( MC_Event::venue() ); ?>"></label>
			<label><?php esc_html_e( 'Stadt', 'multichannel' ); ?>
				<input type="text" name="event_city" value="<?php echo esc_attr( MC_Event::city() ); ?>"></label>
			<label><?php esc_html_e( 'Straße und Hausnummer (für Google)', 'multichannel' ); ?>
				<input type="text" name="event_street" value="<?php echo esc_attr( MC_Event::street() ); ?>"></label>
			<label><?php esc_html_e( 'Postleitzahl', 'multichannel' ); ?>
				<input type="text" name="event_zip" value="<?php echo esc_attr( MC_Event::zip() ); ?>"></label>
			<label><?php esc_html_e( 'Einlass ab (Uhr, z. B. 9)', 'multichannel' ); ?>
				<input type="text" name="event_doors" value="<?php echo esc_attr( MC_Event::doors() ); ?>"></label>
			<label class="mc-wide"><?php esc_html_e( 'Veranstalter (Name und Adresse, steht auf dem Ticket-PDF)', 'multichannel' ); ?>
				<input type="text" name="event_organizer" value="<?php echo esc_attr( MC_Event::organizer() ); ?>"></label>
			<label class="mc-wide"><?php esc_html_e( 'Kurzer Slogan (Mail-Fußzeile)', 'multichannel' ); ?>
				<input type="text" name="event_tagline" value="<?php echo esc_attr( MC_Event::tagline() ); ?>"></label>
			<label class="mc-wide"><?php esc_html_e( 'Beschreibung der Veranstaltung (für Google)', 'multichannel' ); ?>
				<textarea name="event_description" rows="2"><?php echo esc_textarea( MC_Event::description() ); ?></textarea></label>
			<label><?php esc_html_e( 'Seite „Mein Programm" (Adresse)', 'multichannel' ); ?>
				<input type="text" name="myprog_url" value="<?php echo esc_attr( MC_DB::setting( 'myprog_url', '/eigene-agenda-erstellen/' ) ); ?>"></label>
			<label><?php esc_html_e( 'Wohin führt der Rabatt-Link? (Adresse, z. B. /tickets/)', 'multichannel' ); ?>
				<input type="text" name="code_link_target" value="<?php echo esc_attr( MC_DB::setting( 'code_link_target', '/tickets/' ) ); ?>"></label>
			<label class="mc-check"><input type="checkbox" name="waitlist_auto" value="1" <?php checked( (int) MC_DB::setting( 'waitlist_auto', 1 ), 1 ); ?>> <?php esc_html_e( 'Warteliste: Wartende automatisch benachrichtigen, wenn Tickets frei werden', 'multichannel' ); ?></label>
			<label class="mc-check"><input type="checkbox" name="entry_online" value="1" <?php checked( (int) MC_DB::setting( 'entry_online', 0 ), 1 ); ?>> <?php esc_html_e( 'Einlass-Code (QR-Code, Code und „Ticket als PDF") auf der Seite „Bestellung eingegangen" nach dem Kauf anzeigen. Im Kundenkonto bleibt er immer sichtbar.', 'multichannel' ); ?></label>
			<label><?php esc_html_e( 'Bestelldaten aufbewahren (Jahre)', 'multichannel' ); ?>
				<input type="number" min="1" name="retention_orders_y" value="<?php echo esc_attr( (int) MC_DB::setting( 'retention_orders_y', 10 ) ); ?>"></label>
			<label><?php esc_html_e( 'Teilnehmerdaten aufbewahren (Monate nach der Messe)', 'multichannel' ); ?>
				<input type="number" min="1" name="retention_attendees_m" value="<?php echo esc_attr( (int) MC_DB::setting( 'retention_attendees_m', 12 ) ); ?>"></label>
			<label class="mc-wide"><?php esc_html_e( 'Messeplan: Bild (Adresse, leer = Standard)', 'multichannel' ); ?>
				<input type="url" name="standplan_img" value="<?php echo esc_attr( MC_Standplan::img() ); ?>"></label>
			<label class="mc-wide"><?php esc_html_e( 'Messeplan: PDF (Adresse, leer = Standard)', 'multichannel' ); ?>
				<input type="url" name="standplan_pdf" value="<?php echo esc_attr( MC_Standplan::pdf() ); ?>"></label>
			<label class="mc-wide"><?php esc_html_e( 'Messeplan: Text unter dem PDF-Knopf (eine Zeile = ein Absatz, erste Zeile fett, letzte klein)', 'multichannel' ); ?>
				<textarea name="standplan_text" rows="4"><?php echo esc_textarea( MC_Standplan::info() ); ?></textarea></label>
			<div class="mc-wide">
				<strong><?php esc_html_e( 'Ab welchem Bestellstatus entstehen Tickets?', 'multichannel' ); ?></strong>
				<div class="mc-checklist">
					<?php foreach ( $statuses as $key => $label ) : ?>
						<?php $k = substr( $key, 3 ); ?>
						<label class="mc-check"><input type="checkbox" name="ticket_statuses[]" value="<?php echo esc_attr( $k ); ?>" <?php checked( in_array( $k, $active, true ) ); ?>> <?php echo esc_html( $label ); ?></label>
					<?php endforeach; ?>
				</div>
				<span class="mc-muted"><?php esc_html_e( 'Tipp: „In Bearbeitung" und „Abgeschlossen" = bezahlt. „In Wartestellung" nur, wenn Tickets schon bei wartender Zahlung (z. B. Überweisung) entstehen sollen.', 'multichannel' ); ?></span>
			</div>
			<p class="mc-wide"><button class="button button-primary"><?php esc_html_e( 'Speichern', 'multichannel' ); ?></button></p>
		</form>
	</section>
	<?php include MC_DIR . 'admin/views/settings-sharepic.php'; ?>
	<?php include MC_DIR . 'admin/views/settings-update.php'; ?>
	<section class="mc-card">
		<h2><?php esc_html_e( 'Selbsttest: Bestellung bis Check-in', 'multichannel' ); ?></h2>
		<?php MC_Selftest::show(); ?>
	</section>
	<section class="mc-card">
		<h2><?php esc_html_e( 'Mails sind umgezogen', 'multichannel' ); ?></h2>
		<p class="mc-muted"><?php esc_html_e( 'Alles rund um E-Mails (Design, Texte, Warteliste, Empfänger fürs Team, WLAN und Social-Links in der Bestätigung) findest du jetzt an einem Ort.', 'multichannel' ); ?></p>
		<p><a class="button button-primary" href="<?php echo esc_url( admin_url( 'admin.php?page=mc-emails' ) ); ?>"><?php esc_html_e( 'Zu E-Mails', 'multichannel' ); ?></a></p>
	</section>
	<section class="mc-card">
		<h2><?php esc_html_e( 'Was liegt wo?', 'multichannel' ); ?></h2>
		<p class="mc-muted"><?php esc_html_e( 'Firmendaten, Rechnungen, Zahlungsarten, AGB- und Datenschutz-Links, E-Mail-Texte und Steuern stellst du in WooCommerce und Germanized ein, nicht hier.', 'multichannel' ); ?></p>
		<p><a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=wc-settings' ) ); ?>"><?php esc_html_e( 'WooCommerce-Einstellungen', 'multichannel' ); ?></a>
		<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=wc-settings&tab=germanized-storeabill' ) ); ?>"><?php esc_html_e( 'Rechnungen (Germanized)', 'multichannel' ); ?></a></p>
	</section>
	<section class="mc-card">
		<h2><?php esc_html_e( 'Rechte im Überblick', 'multichannel' ); ?></h2>
		<ul class="mc-checks">
			<?php foreach ( MC_Caps::all() as $cap => $label ) : ?>
				<li><code><?php echo esc_html( $cap ); ?></code> <?php echo esc_html( $label ); ?></li>
			<?php endforeach; ?>
		</ul>
		<p class="mc-muted"><?php echo esc_html( str_replace( 'Multichannel', mc_brand(), __( 'Rollen: Multichannel-Verwalter (alles ausser Datenschutz/Einstellungen), Multichannel-Einlass (nur Scanner), Multichannel-Rabatt-Codes (nur Rabatte in WooCommerce). Einzelne Rechte pro Konto: Plugin „Members".', 'multichannel' ) ) ); ?></p>
	</section>
</div>
