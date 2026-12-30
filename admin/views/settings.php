<?php
// Einstellungen: oben Reiter, pro Thema eine Karte. Ohne JS steht einfach alles untereinander
defined( 'ABSPATH' ) || exit;

$statuses = function_exists( 'wc_get_order_statuses' ) ? wc_get_order_statuses() : array();
$active   = MC_Tickets::active_statuses();
$mc_pal   = MC_Colors::palette();
$mc_tabs  = array(
	'event'   => __( 'Veranstaltung', 'multichannel' ),
	'tickets' => __( 'Tickets & Verkauf', 'multichannel' ),
	'web'     => __( 'Website & Design', 'multichannel' ),
	'plan'    => __( 'Messeplan', 'multichannel' ),
	'system'  => __( 'Datenschutz & System', 'multichannel' ),
	'help'    => __( 'Hilfe & Test', 'multichannel' ),
);
// An/Aus Zeile: Schalter, Titel, kurze Erklärung
$mc_schalter = static function ( string $name, bool $an, string $titel, string $hilfe = '' ): void {
	?>
	<input type="hidden" name="<?php echo esc_attr( $name ); ?>" value="0">
	<label class="mc-setrow mc-wide">
		<input type="checkbox" class="mc-switch" name="<?php echo esc_attr( $name ); ?>" value="1" <?php checked( $an ); ?>>
		<span><?php echo esc_html( $titel ); ?><?php if ( '' !== $hilfe ) : ?><small><?php echo esc_html( $hilfe ); ?></small><?php endif; ?></span>
	</label>
	<?php
};
?>
<div class="wrap mc-wrap mc-settings">
	<header class="mc-head"><h1><?php echo esc_html( $title ); ?></h1><span class="mc-pill"><?php echo esc_html( 'v' . MC_VERSION ); ?></span></header>
	<?php MC_Actions::show_flash(); ?>
	<?php MC_Settings_Search::box(); ?>

	<nav class="mc-tabs" aria-label="<?php esc_attr_e( 'Bereiche der Einstellungen', 'multichannel' ); ?>">
		<?php foreach ( $mc_tabs as $k => $label ) : ?>
			<button type="button" data-tab="<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $label ); ?></button>
		<?php endforeach; ?>
	</nav>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="mc-form mc-set-form">
		<input type="hidden" name="action" value="mc_save_settings">
		<?php wp_nonce_field( 'mc_save_settings' ); ?>

		<section class="mc-card" data-mc-tab="event">
			<h2><?php esc_html_e( 'Die Veranstaltung', 'multichannel' ); ?></h2>
			<p class="mc-muted"><?php esc_html_e( 'Diese Angaben erscheinen auf Website, Ticket und in den Mails.', 'multichannel' ); ?>
				<a href="<?php echo esc_url( MC_Wizard::url() ); ?>"><?php esc_html_e( 'Einrichtungs-Assistent öffnen', 'multichannel' ); ?></a></p>
			<div class="mc-form">
				<label><?php esc_html_e( 'Name der Veranstaltung', 'multichannel' ); ?>
					<input type="text" name="event_name" value="<?php echo esc_attr( MC_Event::name() ); ?>"></label>
				<label><?php esc_html_e( 'Kurzname / Hashtag (z. B. EVT27)', 'multichannel' ); ?>
					<input type="text" name="event_short" value="<?php echo esc_attr( MC_Event::short() ); ?>"></label>
				<label><?php esc_html_e( 'Datum der Veranstaltung', 'multichannel' ); ?>
					<input type="date" name="event_date" value="<?php echo esc_attr( MC_Event::date_iso() ); ?>"></label>
				<label><?php esc_html_e( 'Einlass ab (Uhr, z. B. 9)', 'multichannel' ); ?>
					<input type="text" name="event_doors" value="<?php echo esc_attr( MC_Event::doors() ); ?>"></label>
				<h3 class="mc-wide"><?php esc_html_e( 'Ort', 'multichannel' ); ?></h3>
				<label><?php esc_html_e( 'Veranstaltungsort (Name, z. B. Stadion oder Halle)', 'multichannel' ); ?>
					<input type="text" name="event_venue" value="<?php echo esc_attr( MC_Event::venue() ); ?>"></label>
				<label><?php esc_html_e( 'Straße und Hausnummer (für Google)', 'multichannel' ); ?>
					<input type="text" name="event_street" value="<?php echo esc_attr( MC_Event::street() ); ?>"></label>
				<label><?php esc_html_e( 'Postleitzahl', 'multichannel' ); ?>
					<input type="text" name="event_zip" value="<?php echo esc_attr( MC_Event::zip() ); ?>"></label>
				<label><?php esc_html_e( 'Stadt', 'multichannel' ); ?>
					<input type="text" name="event_city" value="<?php echo esc_attr( MC_Event::city() ); ?>"></label>
				<h3 class="mc-wide"><?php esc_html_e( 'Texte', 'multichannel' ); ?></h3>
				<label class="mc-wide"><?php esc_html_e( 'Veranstalter (Name und Adresse, steht auf dem Ticket-PDF)', 'multichannel' ); ?>
					<input type="text" name="event_organizer" value="<?php echo esc_attr( MC_Event::organizer() ); ?>"></label>
				<label class="mc-wide"><?php esc_html_e( 'Kurzer Slogan (Mail-Fußzeile)', 'multichannel' ); ?>
					<input type="text" name="event_tagline" value="<?php echo esc_attr( MC_Event::tagline() ); ?>"></label>
				<label class="mc-wide"><?php esc_html_e( 'Beschreibung der Veranstaltung (für Google)', 'multichannel' ); ?>
					<textarea name="event_description" rows="3"><?php echo esc_textarea( MC_Event::description() ); ?></textarea></label>
			</div>
		</section>

		<section class="mc-card" data-mc-tab="tickets">
			<h2><?php esc_html_e( 'Verkauf', 'multichannel' ); ?></h2>
			<div class="mc-form">
				<?php
				$mc_schalter( 'b2b_only', (bool) MC_DB::setting( 'b2b_only', 0 ), __( 'Nur an Unternehmer verkaufen', 'multichannel' ), __( 'Firma und Haken „Ich bestelle als Unternehmer" sind dann Pflicht.', 'multichannel' ) );
				$mc_schalter( 'empty_cart_redirect', (bool) MC_DB::setting( 'empty_cart_redirect', 0 ), __( 'Leerer Warenkorb führt zur Ticket-Seite', 'multichannel' ), __( 'Gleiche Adresse wie beim Rabatt-Link.', 'multichannel' ) );
				$mc_schalter( 'waitlist_auto', 1 === (int) MC_DB::setting( 'waitlist_auto', 1 ), __( 'Warteliste automatisch benachrichtigen', 'multichannel' ), __( 'Sobald Tickets frei werden.', 'multichannel' ) );
				$mc_schalter( 'entry_online', 1 === (int) MC_DB::setting( 'entry_online', 0 ), __( 'Einlass-Code gleich nach dem Kauf anzeigen', 'multichannel' ), __( 'QR-Code und PDF auf „Bestellung eingegangen". Im Kundenkonto bleibt er immer sichtbar.', 'multichannel' ) );
				?>
				<label class="mc-wide"><?php esc_html_e( 'Wohin führt der Rabatt-Link? (Adresse, z. B. /tickets/)', 'multichannel' ); ?>
					<input type="text" name="code_link_target" value="<?php echo esc_attr( MC_DB::setting( 'code_link_target', '/tickets/' ) ); ?>"></label>
			</div>
		</section>

		<section class="mc-card" data-mc-tab="tickets">
			<h2><?php esc_html_e( 'Ticket-Nummer und Entstehung', 'multichannel' ); ?></h2>
			<div class="mc-form">
				<label><?php esc_html_e( 'Präfix (optional, z. B. KID-)', 'multichannel' ); ?>
					<input type="text" name="ticket_prefix" maxlength="6" value="<?php echo esc_attr( (string) MC_DB::setting( 'ticket_prefix', '' ) ); ?>">
					<span class="mc-muted"><?php echo esc_html( 'Vorschau: ' . MC_Ticket_No::format( (string) MC_DB::setting( 'ticket_prefix', '' ), MC_Event::year(), 1, (int) MC_DB::setting( 'ticket_digits', 4 ) ) . ' (gilt nur für neue Tickets, vergebene Nummern bleiben)' ); ?></span></label>
				<label><?php esc_html_e( 'Stellen (3 bis 6)', 'multichannel' ); ?>
					<input type="number" name="ticket_digits" min="3" max="6" value="<?php echo esc_attr( (string) (int) MC_DB::setting( 'ticket_digits', 4 ) ); ?>"></label>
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
			</div>
		</section>

		<section class="mc-card" data-mc-tab="web">
			<h2><?php esc_html_e( 'Website', 'multichannel' ); ?></h2>
			<div class="mc-form">
				<?php
				$mc_schalter( 'site_tweaks', mc_site_tweaks(), __( 'Website-Anpassungen für Divi laden', 'multichannel' ), __( 'Kopf- und Fußzeile, Animationen, Lasche „Ticket kaufen", Cookie-Banner, Barrierefreiheit, Rabatt-Wortwahl, HSTS. Nur wenn die Seite dafür gebaut ist.', 'multichannel' ) );
				$mc_schalter( 'eps_upload', MC_EPS::enabled(), __( 'Logos auch als EPS annehmen', 'multichannel' ), __( 'Im Profil, wird mit Ghostscript in SVG gewandelt.', 'multichannel' ) . ' ' . MC_EPS_Guard::status() );
				?>
				<label><?php esc_html_e( 'Seite „Mein Programm" (Adresse)', 'multichannel' ); ?>
					<input type="text" name="myprog_url" value="<?php echo esc_attr( MC_DB::setting( 'myprog_url', '/eigene-agenda-erstellen/' ) ); ?>"></label>
				<label><?php esc_html_e( 'Name im Backend-Menü', 'multichannel' ); ?>
					<input type="text" name="brand_name" value="<?php echo esc_attr( mc_brand() ); ?>" <?php disabled( defined( 'MC_BRAND' ) ); ?>>
					<span class="mc-muted"><?php echo esc_html( defined( 'MC_BRAND' ) ? __( 'Kommt gerade aus der wp-config.php (MC_BRAND).', 'multichannel' ) : __( 'Leer lassen = Name der Veranstaltung.', 'multichannel' ) ); ?></span></label>
			</div>
		</section>

		<section class="mc-card" data-mc-tab="web">
			<h2><?php esc_html_e( 'Farben', 'multichannel' ); ?></h2>
			<div class="mc-form mc-colors">
				<label class="mc-setrow mc-wide">
					<input type="checkbox" class="mc-switch" name="color_default" value="1" <?php checked( ! MC_Colors::custom() ); ?>>
					<span><?php esc_html_e( 'Standardfarben verwenden', 'multichannel' ); ?><small><?php esc_html_e( 'Für eigene Farben ausschalten.', 'multichannel' ); ?></small></span>
				</label>
				<label><?php esc_html_e( 'Hauptfarbe (Knöpfe, Links, Akzente)', 'multichannel' ); ?>
					<input type="color" name="color_primary" value="<?php echo esc_attr( $mc_pal['primary'] ?? '#d9076d' ); ?>"></label>
				<label><?php esc_html_e( 'Dunkle Farbe (Kopfzeilen, dunkle Flächen)', 'multichannel' ); ?>
					<input type="color" name="color_dark" value="<?php echo esc_attr( $mc_pal['dark'] ?? '#12111d' ); ?>"></label>
				<label class="mc-wide"><?php esc_html_e( 'Hintergrundbild der Profilseiten (Bild-Adresse, leer = Standard)', 'multichannel' ); ?>
					<input type="text" name="profile_bg" value="<?php echo esc_attr( (string) MC_DB::setting( 'profile_bg', '' ) ); ?>" placeholder="https://"></label>
				<span class="mc-muted mc-wide"><?php esc_html_e( 'Hellere und dunklere Abstufungen werden automatisch berechnet. Die Mails haben eigene Farben unter E-Mails > Design.', 'multichannel' ); ?></span>
			</div>
		</section>

		<section class="mc-card" data-mc-tab="plan">
			<h2><?php esc_html_e( 'Messeplan', 'multichannel' ); ?></h2>
			<div class="mc-form">
				<label class="mc-wide"><?php esc_html_e( 'Bild (Adresse, leer = Standard)', 'multichannel' ); ?>
					<input type="url" name="standplan_img" value="<?php echo esc_attr( MC_Standplan::img() ); ?>"></label>
				<label class="mc-wide"><?php esc_html_e( 'PDF (Adresse, leer = Standard)', 'multichannel' ); ?>
					<input type="url" name="standplan_pdf" value="<?php echo esc_attr( MC_Standplan::pdf() ); ?>"></label>
				<label class="mc-wide"><?php esc_html_e( 'Text unter dem PDF-Knopf (eine Zeile = ein Absatz, erste Zeile fett, letzte klein)', 'multichannel' ); ?>
					<textarea name="standplan_text" rows="6"><?php echo esc_textarea( MC_Standplan::info() ); ?></textarea></label>
			</div>
		</section>

		<section class="mc-card" data-mc-tab="system">
			<h2><?php esc_html_e( 'Aufbewahrung (Datenschutz)', 'multichannel' ); ?></h2>
			<div class="mc-form">
				<label><?php esc_html_e( 'Bestelldaten aufbewahren (Jahre)', 'multichannel' ); ?>
					<input type="number" min="1" name="retention_orders_y" value="<?php echo esc_attr( (int) MC_DB::setting( 'retention_orders_y', 10 ) ); ?>"></label>
				<label><?php esc_html_e( 'Teilnehmerdaten aufbewahren (Monate nach der Messe)', 'multichannel' ); ?>
					<input type="number" min="1" name="retention_attendees_m" value="<?php echo esc_attr( (int) MC_DB::setting( 'retention_attendees_m', 12 ) ); ?>"></label>
			</div>
		</section>

		<section class="mc-card" data-mc-tab="system">
			<h2><?php esc_html_e( 'System', 'multichannel' ); ?></h2>
			<div class="mc-form">
				<label><?php esc_html_e( 'Erlaubte Adressen (Hosts), eine pro Zeile', 'multichannel' ); ?>
					<textarea name="allowed_hosts" rows="3" <?php disabled( defined( 'MC_ALLOWED_HOSTS' ) ); ?>><?php echo esc_textarea( implode( "\n", MC_Hosts::allowed() ) ); ?></textarea>
					<span class="mc-muted"><?php esc_html_e( 'Nur dort darf das Plugin aktiviert werden. Dev-Seiten beginnen mit dev.', 'multichannel' ); ?></span></label>
				<?php if ( mc_edition( 'token' ) ) : // Kanal gibt es nur bei Updates über GitHub ?>
				<label><?php esc_html_e( 'Update-Kanal', 'multichannel' ); ?>
					<select name="update_channel">
						<option value="stable" <?php selected( MC_Updater::channel(), 'stable' ); ?>><?php esc_html_e( 'Stabil (nur freigegebene Versionen)', 'multichannel' ); ?></option>
						<option value="vorab" <?php selected( MC_Updater::channel(), 'vorab' ); ?>><?php esc_html_e( 'Vorab (auch Testversionen, nur für Testseiten)', 'multichannel' ); ?></option>
					</select></label>
				<?php endif; ?>
			</div>
		</section>

		<div class="mc-savebar"><button class="button button-primary button-hero"><?php esc_html_e( 'Speichern', 'multichannel' ); ?></button></div>
	</form>

	<div data-mc-tab="web"><?php include MC_DIR . 'admin/views/settings-sharepic.php'; ?></div>
	<div data-mc-tab="system"><?php include MC_DIR . 'admin/views/settings-update.php'; ?></div>

	<section class="mc-card" data-mc-tab="help">
		<h2><?php esc_html_e( 'Selbsttest: Bestellung bis Check-in', 'multichannel' ); ?></h2>
		<?php MC_Selftest::show(); ?>
	</section>
	<section class="mc-card" data-mc-tab="help">
		<h2><?php esc_html_e( 'Was liegt wo?', 'multichannel' ); ?></h2>
		<p class="mc-muted"><?php esc_html_e( 'Alles rund um E-Mails (Design, Texte, Warteliste, Empfänger fürs Team, WLAN, Social-Links) steht unter „E-Mails".', 'multichannel' ); ?></p>
		<p class="mc-muted"><?php esc_html_e( 'Firmendaten, Rechnungen, Zahlungsarten, AGB- und Datenschutz-Links und Steuern stellst du in WooCommerce und Germanized ein, nicht hier.', 'multichannel' ); ?></p>
		<p><a class="button button-primary" href="<?php echo esc_url( admin_url( 'admin.php?page=mc-emails' ) ); ?>"><?php esc_html_e( 'Zu E-Mails', 'multichannel' ); ?></a>
		<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=wc-settings' ) ); ?>"><?php esc_html_e( 'WooCommerce-Einstellungen', 'multichannel' ); ?></a>
		<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=wc-settings&tab=germanized-storeabill' ) ); ?>"><?php esc_html_e( 'Rechnungen (Germanized)', 'multichannel' ); ?></a></p>
	</section>
	<section class="mc-card" data-mc-tab="help">
		<h2><?php esc_html_e( 'Rechte im Überblick', 'multichannel' ); ?></h2>
		<ul class="mc-checks">
			<?php foreach ( MC_Caps::all() as $cap => $label ) : ?>
				<li><code><?php echo esc_html( $cap ); ?></code> <?php echo esc_html( $label ); ?></li>
			<?php endforeach; ?>
		</ul>
		<p class="mc-muted"><?php echo esc_html( str_replace( 'Multichannel', mc_brand(), __( 'Rollen: Multichannel-Verwalter (alles ausser Datenschutz/Einstellungen), Multichannel-Einlass (nur Scanner), Multichannel-Rabatt-Codes (nur Rabatte in WooCommerce). Einzelne Rechte pro Konto: Plugin „Members".', 'multichannel' ) ) ); ?></p>
	</section>
</div>
