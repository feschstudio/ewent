<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Bild aus data/images/ (vorbereitet mit tools/prep-image.py) in die Mediathek holen und als Beitragsbild setzen.
 * Sicherheitsnetz: ist die Datei groesser als 1200 px oder 200 KB, wird sie hier nochmal verkleinert.
 */
function ewent_seed_attach_image( $post_id, $rel, $title ) {
	$rel = ltrim( str_replace( array( '..', '\\' ), '', (string) $rel ), '/' );
	$src = EWENT_DIR . 'data/' . $rel;
	if ( 0 !== strpos( $rel, 'images/' ) || ! is_readable( $src ) || has_post_thumbnail( $post_id ) ) {
		return false;
	}
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	wp_raise_memory_limit( 'image' );
	$info = @getimagesize( $src );
	if ( ! $info || ! in_array( $info[2], array( IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP ), true ) ) {
		return false;
	}
	$bin  = (string) file_get_contents( $src );
	$mime = image_type_to_mime_type( $info[2] );
	$name = sanitize_file_name( basename( $rel ) );
	if ( ( max( $info[0], $info[1] ) > 1200 || strlen( $bin ) > 200 * 1024 ) && IMAGETYPE_JPEG === $info[2] ) {
		$tmp = wp_tempnam( 'ewent-img' );
		copy( $src, $tmp );
		$ed = wp_get_image_editor( $tmp );
		if ( ! is_wp_error( $ed ) ) {
			$ed->resize( 1200, 1200, false );
			$ed->set_quality( 80 );
			$saved = $ed->save( $tmp . '.jpg', 'image/jpeg' );
			if ( ! is_wp_error( $saved ) && is_readable( $saved['path'] ) ) {
				$bin  = (string) file_get_contents( $saved['path'] );
				$mime = ! empty( $saved['mime-type'] ) ? $saved['mime-type'] : $mime;
				$name = preg_replace( '/\.[a-z0-9]+$/i', '', $name ) . '.' . ( 'image/webp' === $mime ? 'webp' : 'jpg' );
				@unlink( $saved['path'] );
			}
		}
		@unlink( $tmp );
	}
	$up = wp_upload_bits( $name, null, $bin );
	if ( ! empty( $up['error'] ) ) {
		return false;
	}
	$att = wp_insert_attachment( array(
		'post_mime_type' => $mime,
		'post_title'     => sanitize_text_field( $title ),
		'post_status'    => 'inherit',
	), $up['file'], $post_id );
	if ( is_wp_error( $att ) || ! $att ) {
		return false;
	}
	wp_update_attachment_metadata( $att, wp_generate_attachment_metadata( $att, $up['file'] ) );
	set_post_thumbnail( $post_id, $att );
	return true;
}

/**
 * Grundbefüllung: legt die mitgelieferten Events an. Vorhandene (gleicher Titel) werden übersprungen,
 * außer der Eintrag hat "update": true, dann werden Daten und Felder aktualisiert.
 * Hat ein Eintrag "image" (z. B. "images/name.jpg") und das Event noch kein Bild, wird es mit eingespielt.
 * $auto = true (läuft nach jedem Plugin-Update): Titel, die schon einmal importiert wurden und danach
 * gelöscht wurden, werden NICHT neu angelegt.
 * Rückgabe: array( neu, schon vorhanden, Bilder )
 */
function ewent_run_seed( $auto = false ) {
	$file = EWENT_DIR . 'data/seed-events.json';
	if ( ! file_exists( $file ) ) {
		return array( 0, 0, 0 );
	}
	$rows = json_decode( (string) file_get_contents( $file ), true );
	if ( ! is_array( $rows ) ) {
		return array( 0, 0, 0 );
	}
	$known = get_option( 'ewent_seeded', null );
	$known = is_array( $known ) ? $known : array();
	$new   = 0;
	$old   = 0;
	$imgs  = 0;
	foreach ( $rows as $r ) {
		$hash   = md5( mb_strtolower( (string) $r['title'] ) );
		$exists = get_posts( array(
			'post_type'      => 'ewent_event',
			'post_status'    => 'any',
			'title'          => $r['title'],
			'posts_per_page' => 1,
			'fields'         => 'ids',
		) );
		if ( ! $exists && false !== strpos( $r['title'], '&' ) ) { // WordPress speichert & je nach Benutzer als &amp;
			$exists = get_posts( array( 'post_type' => 'ewent_event', 'post_status' => 'any', 'title' => str_replace( '&', '&amp;', $r['title'] ), 'posts_per_page' => 1, 'fields' => 'ids' ) );
		}
		if ( $auto && ! $exists && isset( $known[ $hash ] ) && empty( $r['update'] ) ) {
			continue; // wurde bewusst gelöscht
		}
		$known[ $hash ] = 1;
		if ( $exists && empty( $r['update'] ) ) {
			$old++;
			if ( ! empty( $r['image'] ) && ewent_seed_attach_image( (int) $exists[0], $r['image'], $r['title'] ) ) {
				$imgs++;
			}
			continue;
		}
		if ( $exists ) {
			$id = (int) $exists[0];
			// Jede Korrektur nur einmal einspielen, und nie über Einträge, die ein Veranstalter übernommen hat.
			$ver = md5( (string) wp_json_encode( $r ) );
			if ( '1' !== get_post_meta( $id, '_ew_manual', true ) || $ver === get_post_meta( $id, '_ew_seed_ver', true ) ) {
				$old++;
				continue;
			}
			update_post_meta( $id, '_ew_seed_ver', $ver );
			wp_update_post( array( 'ID' => $id, 'post_content' => $r['desc'] ) );
			$old++;
		} else {
			$id = wp_insert_post( array(
				'post_type'    => 'ewent_event',
				'post_status'  => 'publish',
				'post_title'   => $r['title'],
				'post_content' => $r['desc'],
			) );
			if ( ! $id || is_wp_error( $id ) ) {
				continue;
			}
			$new++;
		}
		ewent_set_dates( $id, $r['dates'] );
		update_post_meta( $id, '_ew_place', $r['place'] );
		update_post_meta( $id, '_ew_town', $r['town'] );
		update_post_meta( $id, '_ew_cat', $r['cat'] );
		update_post_meta( $id, '_ew_price', $r['price'] );
		update_post_meta( $id, '_ew_org', $r['org'] );
		if ( ! empty( $r['credit'] ) ) {
			update_post_meta( $id, '_ew_credit', $r['credit'] );
		}
		if ( ! empty( $r['image'] ) && ewent_seed_attach_image( $id, $r['image'], $r['title'] ) ) {
			$imgs++;
		}
		if ( ! get_post_meta( $id, '_ew_tier', true ) ) {
			update_post_meta( $id, '_ew_tier', 'free' );
		}
		update_post_meta( $id, '_ew_manual', '1' );
	}
	update_option( 'ewent_seeded', $known, false );
	return array( $new, $old, $imgs );
}

/** Nach jedem Plugin-Update einmal automatisch einspielen (kein Klick auf "Grundbefüllung importieren" mehr nötig). */
add_action( 'admin_init', function () {
	if ( wp_doing_ajax() || ! current_user_can( 'manage_options' ) || ! defined( 'EWENT_VERSION' ) ) {
		return;
	}
	if ( EWENT_VERSION === get_option( 'ewent_seed_ver' ) ) {
		return;
	}
	update_option( 'ewent_seed_ver', EWENT_VERSION, false ); // zuerst setzen, damit es nie doppelt läuft
	if ( function_exists( 'set_time_limit' ) ) {
		@set_time_limit( 180 );
	}
	list( $new, , $imgs ) = ewent_run_seed( true );
	if ( function_exists( 'ewent_purge_page_cache' ) ) {
		ewent_purge_page_cache();
	}
	set_transient( 'ewent_seed_notice', array( $new, $imgs ), 600 );
} );

add_action( 'admin_notices', function () {
	$n = get_transient( 'ewent_seed_notice' );
	if ( ! $n || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	delete_transient( 'ewent_seed_notice' );
	echo '<div class="notice notice-success is-dismissible"><p><strong>ewent.:</strong> ' . (int) $n[0] . ' neue Events automatisch eingespielt, ' . (int) $n[1] . ' Bilder dazu.</p></div>';
} );

add_action( 'admin_post_ewent_seed', function () {
	if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'ewent_seed' ) ) {
		wp_die( 'Nicht erlaubt.' );
	}
	list( $new, $old ) = ewent_run_seed();
	wp_safe_redirect( add_query_arg( array( 'page' => 'ewent-settings', 'seeded' => $new, 'skipped' => $old ), admin_url( 'edit.php?post_type=ewent_event' ) ) );
	exit;
} );

/** Ordnet Mediathek-Bildern (Titel = Event-Titel) das Beitragsbild zu. */
add_action( 'admin_post_ewent_match_images', function () {
	if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'ewent_match_images' ) ) {
		wp_die( 'Nicht erlaubt.' );
	}
	$set    = 0;
	$events = get_posts( array(
		'post_type'      => 'ewent_event',
		'post_status'    => 'any',
		'posts_per_page' => -1,
	) );
	foreach ( $events as $e ) {
		if ( has_post_thumbnail( $e->ID ) ) {
			continue;
		}
		$att = get_posts( array(
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'post_mime_type' => 'image',
			'title'          => $e->post_title,
			'posts_per_page' => 1,
			'fields'         => 'ids',
		) );
		if ( $att && set_post_thumbnail( $e->ID, $att[0] ) ) {
			$set++;
		}
	}
	wp_safe_redirect( add_query_arg( array( 'page' => 'ewent-settings', 'matched' => $set ), admin_url( 'edit.php?post_type=ewent_event' ) ) );
	exit;
} );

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
