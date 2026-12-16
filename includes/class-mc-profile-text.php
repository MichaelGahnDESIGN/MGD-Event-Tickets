<?php
defined( 'ABSPATH' ) || exit;

// Profiltext mit Editor (fett, Listen, Links, feste Farben). Alte Texte ohne Formatierung bleiben ok.
class MC_Profile_Text {

	const MAX = 6000; // Zeichen ohne Formatierung

	public static function is_html( string $t ): bool {
		return (bool) preg_match( '/<(p|br|strong|b|em|i|u|ul|ol|li|a|span)\b/i', $t );
	}

	// nur Editor Tags (kein img, keine Tabellen)
	const ALLOWED = array( 'p' => array(), 'br' => array(), 'strong' => array(), 'b' => array(), 'em' => array(), 'i' => array(), 'u' => array(), 'ul' => array(), 'ol' => array(), 'li' => array(), 'span' => array( 'style' => true ), 'a' => array( 'href' => true, 'target' => true, 'rel' => true ) );

	// Speichern: Formatierung erlaubt, Farben nur die festen 4
	public static function clean( string $raw ): string {
		$p = new WP_HTML_Tag_Processor( MC_Mail_Rich::colors( $raw ) );
		while ( $p->next_tag( 'a' ) ) {
			$p->set_attribute( 'rel', 'nofollow ugc noopener' ); // Links ohne Empfehlung
		}
		return trim( wp_kses( $p->get_updated_html(), self::ALLOWED ) ); // kses zuletzt!
	}

	// reiner Text (für Zähler, Speaker-Liste, Beschreibung)
	public static function plain( string $t ): string {
		if ( ! self::is_html( $t ) ) {
			return $t;
		}
		$t = (string) preg_replace( '#</(p|li|h[1-6])>|<br\s*/?>#i', "\n", $t );
		$t = html_entity_decode( wp_strip_all_tags( $t ), ENT_QUOTES, 'UTF-8' );
		return trim( (string) preg_replace( "/\n{3,}/", "\n\n", $t ) );
	}

	public static function too_long( string $t ): bool {
		return mb_strlen( self::plain( $t ) ) > self::MAX;
	}

	// Ausgabe auf der Webseite
	public static function html( string $t ): string {
		return self::is_html( $t ) ? wp_kses( wpautop( self::clean( $t ) ), self::ALLOWED ) : wp_kses_post( wpautop( esc_html( $t ) ) );
	}

	// Editor wie bei den E-Mails (im Backend zusätzlich </>)
	public static function editor( string $id, string $content, bool $html_btn, int $rows = 9, string $name = 'text' ): void {
		$tb = 'bold,italic,underline,forecolor,|,bullist,numlist,|,link,unlink,|,removeformat,undo,redo' . ( $html_btn ? ',|,mchtml' : '' );
		if ( $html_btn ) {
			add_filter( 'mce_external_plugins', static function ( $pl ) { $pl['mchtml'] = MC_URL . 'assets/mail-html-btn.js?ver=' . MC_VERSION; return $pl; } ); // Knopf </>
		}
		wp_editor(
			self::is_html( $content ) ? self::clean( $content ) : wpautop( esc_html( $content ) ),
			$id,
			array( 'textarea_name' => $name, 'textarea_rows' => $rows, 'media_buttons' => false, 'quicktags' => false, 'wpautop' => false, 'tinymce' => MC_Mail_Rich::mce_colors() + array( 'toolbar1' => $tb, 'toolbar2' => '', 'menubar' => false, 'block_formats' => 'Absatz=p' ) )
		);
		echo '<p class="description mc-pt-count" style="margin:4px 0 0"><span id="' . esc_attr( $id ) . '-n">0</span> / ' . (int) self::MAX . ' ' . esc_html__( 'Zeichen', 'multichannel' ) . '</p>';
		echo '<script>(function(){var id=' . wp_json_encode( $id ) . ',n=document.getElementById(id+"-n");function c(){var e=window.tinymce&&tinymce.get(id),t=e?e.getContent({format:"text"}):document.getElementById(id).value;t=t.replace(/\s+$/,"");n.textContent=t.length;n.parentNode.style.color=t.length>' . (int) self::MAX . '?"#d0021b":"";}var k=setInterval(function(){var e=window.tinymce&&tinymce.get(id);if(e){clearInterval(k);e.on("keyup change SetContent",c);c();}},400);var f=document.getElementById(id).form;if(f){f.addEventListener("submit",function(ev){var e=window.tinymce&&tinymce.get(id),t=e?e.getContent({format:"text"}):document.getElementById(id).value;t=t.replace(/\s+$/,"");if(t.length>' . (int) self::MAX . '){ev.preventDefault();alert("Der Text ist zu lang: "+t.length+" von ' . (int) self::MAX . ' Zeichen. Bitte kürzen, dann nochmal speichern. Nichts geht verloren.");}});}})();</script>';
	}
}
