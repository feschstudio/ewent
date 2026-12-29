<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Absender: statt wordpress@… die Adresse der eigenen Domain verwenden. */
add_filter( 'wp_mail_from', function ( $from ) {
	return 0 === strpos( (string) $from, 'wordpress@' ) ? 'info@ewent.at' : $from;
} );
add_filter( 'wp_mail_from_name', function ( $name ) {
	return 'WordPress' === $name ? 'ewent.' : $name;
} );

/** Test-Mail aus den Einstellungen senden und Ergebnis anzeigen. */
add_action( 'admin_post_ewent_test_mail', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Keine Berechtigung.' );
	}
	check_admin_referer( 'ewent_test_mail' );
	$to  = isset( $_POST['to'] ) ? sanitize_email( wp_unslash( $_POST['to'] ) ) : '';
	$err = '';
	$cb  = function ( $e ) use ( &$err ) {
		$err = $e->get_error_message();
	};
	add_action( 'wp_mail_failed', $cb );
	$ok = is_email( $to ) ? wp_mail( $to, 'ewent. Test-Mail', "Wenn du das liest, funktioniert der Mailversand.\n\nGesendet am " . wp_date( 'd.m.Y H:i' ) . ' Uhr von ' . home_url( '/' ) ) : false;
	remove_action( 'wp_mail_failed', $cb );
	set_transient( 'ewent_mail_test_' . get_current_user_id(), array(
		'to'   => $to,
		'ok'   => (bool) $ok,
		'err'  => $err,
		'from' => apply_filters( 'wp_mail_from', 'wordpress@' . wp_parse_url( home_url(), PHP_URL_HOST ) ),
	), 300 );
	wp_safe_redirect( add_query_arg( array( 'page' => 'ewent-settings', 'mailtest' => 1 ), admin_url( 'edit.php?post_type=ewent_event' ) ) );
	exit;
} );

/** Einmal aufräumen: Reste der entfernten Grundbefüllung und der Code-Importe (die Codes sollen nicht in der Datenbank liegen bleiben). */
add_action( 'init', function () {
	if ( get_option( 'ewent_cleanup_v1' ) ) {
		return;
	}
	foreach ( array( 'ewent_seeded', 'ewent_seed_ver', 'ewent_occ_ms', 'ewent_heu_code', 'ewent_lok_code' ) as $o ) {
		delete_option( $o );
	}
	delete_transient( 'ewent_seed_notice' );
	update_option( 'ewent_cleanup_v1', 1, false );
}, 30 );
