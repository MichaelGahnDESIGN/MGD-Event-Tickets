<?php
defined( 'ABSPATH' ) || exit;

/* Mediathek nicht öffentlich auflisten - sonst findet man Speaker-Fotos schon vor der Freigabe
   Bilder auf der Seite bleiben normal sichtbar, nur die REST-Liste ist zu */
class MC_Media_Privacy {

	public static function init(): void {
		add_filter( 'rest_pre_dispatch', array( __CLASS__, 'guard' ), 10, 3 );
	}

	public static function guard( $result, $server, $request ) {
		if ( ! preg_match( '#^/wp/v2/media(/|$)#i', (string) $request->get_route() ) || current_user_can( 'upload_files' ) ) {
			return $result;
		}
		return new WP_Error( 'mc_media_private', __( 'Die Mediathek ist nicht öffentlich.', 'multichannel' ), array( 'status' => 401 ) );
	}
}
