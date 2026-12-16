<?php
// Mail Kopf - gleiches Design wie alle Plugin Mails (aus MC_Mail_Woo)
defined( 'ABSPATH' ) || exit;
echo MC_Mail_Woo::part( 'head', isset( $email_heading ) ? (string) $email_heading : '' ); // phpcs:ignore WordPress.Security.EscapeOutput
