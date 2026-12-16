<?php
// Deinstallieren: Daten bleiben absichtlich liegen (Bestelldaten!). Erst mit Schalter in den Einstellungen (kommt später).
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

// Token und Cache wegräumen
delete_option( 'mc_updater_token' );
delete_site_option( 'mc_updater_token' );
delete_site_transient( 'mgd_messe_github_release' );
