<?php
defined( 'ABSPATH' ) || exit;

// Ausgabe MGD Event Tickets (öffentlich, neutral)
return array(
	'name'      => 'MGD Event Tickets',
	'repo'      => 'MichaelGahnDESIGN/MGD-Event-Tickets',
	'slug'      => 'mgd-event-tickets',
	'product'   => 'mgd-event-tickets', // Produktname auf theme.michael-gahn.de
	'icon'      => 'assets/icon-event-tickets.svg',
	'token'     => false, // öffentliches Repo > Updates ohne Token
	'brand'     => 'Event Tickets',
	'dev_host'  => '',
	'hosts'     => '',
	'host'      => '',
	'sharepic'  => array( '', '' ),
	'standplan' => '',
	'standplan_pdf' => '',
	'b2b_hint'  => false,
	'mail_logo_id' => 0, // Bilder wählt jede Seite selbst
	'mail_bg_id'   => 0,
	'profile_bg'   => '',
	'colors'    => array( 'primary' => '#2271b1', 'dark' => '#1d2327' ),
	'i18n'      => true,
	'colors_always' => true,
	'defaults'  => array(
		'event_name'        => 'Meine Veranstaltung',
		'event_date'        => '',
		'event_location'    => '',
		'event_short'       => '',
		'event_venue'       => '',
		'event_city'        => '',
		'event_street'      => '',
		'event_zip'         => '',
		'event_organizer'   => '',
		'event_doors'       => '9',
		'b2b_only'          => 0,
		'empty_cart_redirect' => 0,
		'site_tweaks'       => 0,
		'event_tagline'     => '',
		'event_description' => '',
	),
);
