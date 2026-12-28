<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Einfache Rate-Limit-Prüfung pro IP (Transient). */
function ewent_rate_limited( $bucket, $max, $window = HOUR_IN_SECONDS ) {
	$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'x';
	$key = 'ewent_rl_' . $bucket . '_' . md5( $ip );
	$n   = (int) get_transient( $key );
	if ( $n >= $max ) {
		return true;
	}
	set_transient( $key, $n + 1, $window );
	return false;
}

function ewent_notify_email() {
	$m = get_option( 'ewent_notify_email' );
	return is_email( $m ) ? $m : 'info@ewent.at';
}

/** Cloudflare Turnstile: nur aktiv, wenn EWENT_TURNSTILE_SITE und EWENT_TURNSTILE_SECRET in der wp-config.php stehen. */
function ewent_turnstile_on() {
	return defined( 'EWENT_TURNSTILE_SITE' ) && defined( 'EWENT_TURNSTILE_SECRET' ) && EWENT_TURNSTILE_SITE && EWENT_TURNSTILE_SECRET;
}

function ewent_turnstile_ok( $token ) {
	if ( ! $token || ! is_string( $token ) ) {
		return false;
	}
	$res = wp_remote_post( 'https://challenges.cloudflare.com/turnstile/v0/siteverify', array(
		'timeout' => 8,
		'body'    => array(
			'secret'   => EWENT_TURNSTILE_SECRET,
			'response' => $token,
			'remoteip' => isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '',
		),
	) );
	if ( is_wp_error( $res ) ) {
		return false;
	}
	$j = json_decode( wp_remote_retrieve_body( $res ), true );
	return ! empty( $j['success'] );
}

/** Wegwerf-Mailadressen werden abgelehnt. */
function ewent_disposable_mail( $mail ) {
	$d = strtolower( substr( strrchr( (string) $mail, '@' ), 1 ) );
	$bad = array( 'mailinator.com', 'guerrillamail.com', '10minutemail.com', 'tempmail.com', 'temp-mail.org', 'yopmail.com', 'trashmail.com', 'sharklasers.com', 'getnada.com', 'maildrop.cc', 'dispostable.com', 'fakeinbox.com', 'throwawaymail.com', 'mailnesia.com', 'mohmal.com' );
	return in_array( $d, $bad, true );
}

/** Hinweise an den Admin werden gesammelt und einmal täglich als ein Mail geschickt. */
function ewent_queue_notice( $line ) {
	$q   = get_option( 'ewent_notice_queue', array() );
	$q   = is_array( $q ) ? $q : array();
	$q[] = wp_date( 'd.m. H:i' ) . '  ' . $line;
	update_option( 'ewent_notice_queue', array_slice( $q, -200 ), false );
}

add_action( 'init', function () {
	if ( ! wp_next_scheduled( 'ewent_notice_digest' ) ) {
		wp_schedule_event( strtotime( 'tomorrow 06:30 ' . wp_timezone_string() ), 'daily', 'ewent_notice_digest' );
	}
} );

add_action( 'ewent_notice_digest', function () {
	$q = get_option( 'ewent_notice_queue', array() );
	if ( ! is_array( $q ) || ! $q ) {
		return;
	}
	update_option( 'ewent_notice_queue', array(), false );
	wp_mail( ewent_notify_email(), 'ewent.: ' . count( $q ) . ' neue Einreichung(en)', "Zusammenfassung der letzten 24 Stunden:\n\n" . implode( "\n", $q ) . "\n\nAlle Events: " . admin_url( 'edit.php?post_type=ewent_event' ) );
} );

add_action( 'rest_api_init', function () {
	register_rest_route( 'ewent/v1', '/events', array(
		'methods'             => 'GET',
		'permission_callback' => '__return_true',
		'callback'            => function ( WP_REST_Request $r ) {
			return rest_ensure_response( ewent_occurrences( array(
				'town' => sanitize_text_field( (string) $r->get_param( 'town' ) ),
				'cat'  => sanitize_text_field( (string) $r->get_param( 'cat' ) ),
				'free' => (bool) $r->get_param( 'free' ),
			) ) );
		},
	) );

	register_rest_route( 'ewent/v1', '/submit', array(
		'methods'             => 'POST',
		'permission_callback' => '__return_true',
		'callback'            => 'ewent_rest_submit',
	) );

	register_rest_route( 'ewent/v1', '/newsletter', array(
		'methods'             => 'POST',
		'permission_callback' => '__return_true',
		'callback'            => 'ewent_rest_newsletter',
	) );

	register_rest_route( 'ewent/v1', '/claim', array(
		'methods'             => 'POST',
		'permission_callback' => '__return_true',
		'callback'            => 'ewent_rest_claim',
	) );
} );

function ewent_rest_submit( WP_REST_Request $r ) {
	$p = $r->get_json_params();
	if ( ! is_array( $p ) ) {
		$p = $r->get_body_params();
	}
	// Honeypot: Bots füllen "website" aus.
	if ( ! empty( $p['website'] ) ) {
		return rest_ensure_response( array( 'ok' => true ) );
	}
	// Echte Menschen brauchen für das Formular länger als ein paar Sekunden.
	if ( (int) ( $p['el'] ?? 0 ) < 15 ) {
		return new WP_Error( 'ewent_fast', 'Bitte versuch es noch einmal.', array( 'status' => 400 ) );
	}
	$ts_ok = false;
	if ( ewent_turnstile_on() ) {
		$ts_ok = ewent_turnstile_ok( $p['cf'] ?? '' );
		if ( ! $ts_ok ) {
			return new WP_Error( 'ewent_bot', 'Die Sicherheitsprüfung hat nicht geklappt. Bitte lade die Seite neu und versuch es nochmal.', array( 'status' => 400 ) );
		}
	}
	$title = sanitize_text_field( $p['title'] ?? '' );
	$date  = sanitize_text_field( $p['date'] ?? '' );
	$time  = sanitize_text_field( $p['time'] ?? '' );
	$until = sanitize_text_field( $p['until'] ?? '' );
	$mail  = sanitize_email( $p['mail'] ?? '' );
	$tend = sanitize_text_field( $p['tend'] ?? '' );
	$tend = preg_match( '/^\d{2}:\d{2}$/', $tend ) ? $tend : '';
	$cat0 = sanitize_text_field( $p['cat'] ?? '' );
	foreach ( array( 'place', 'town', 'desc', 'org', 'tel', 'price' ) as $req ) {
		if ( '' === trim( (string) ( $p[ $req ] ?? '' ) ) ) {
			return new WP_Error( 'ewent_invalid', 'Bitte alle Pflichtfelder ausfüllen.', array( 'status' => 400 ) );
		}
	}
	if ( '' === $title || ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) || ! preg_match( '/^\d{2}:\d{2}$/', $time ) || ! in_array( $cat0, EWENT_CATS, true ) || ! is_email( $mail ) ) {
		return new WP_Error( 'ewent_invalid', 'Bitte alle Pflichtfelder ausfüllen und eine gültige E-Mail angeben.', array( 'status' => 400 ) );
	}
	if ( ewent_disposable_mail( $mail ) ) {
		return new WP_Error( 'ewent_mail', 'Bitte gib eine echte E-Mail-Adresse an.', array( 'status' => 400 ) );
	}
	$pack = sanitize_text_field( $p['pack'] ?? 'free' );
	$pack = in_array( $pack, array( 'free', 'plus', 'top', 'premium' ), true ) ? $pack : 'free';
	if ( 'premium' === $pack && ! in_array( 'premium', ewent_packs_on(), true ) ) {
		$pack = 'free'; // wird gerade nicht verkauft
	}
	$tier = 'free'; // das Paket kommt erst mit der Zahlung
	$paid = ewent_paid_on();
	if ( ! $paid ) {
		$pack = 'free';
	} elseif ( 'free' === $pack && ( ( '' !== $until && $until > $date ) || '' !== trim( (string) ( $p['link'] ?? '' ) ) ) ) {
		$pack = 'plus'; // Ticket-Button und mehrere Tage gibt es ab Plus
	}
	$need = $paid && ( ( '' !== $until && $until > $date ) || '' !== trim( (string) ( $p['link'] ?? '' ) ) );
	$time  = preg_match( '/^\d{2}:\d{2}$/', $time ) ? $time : '00:00';
	$dates = array( array( $date, $time ) );
	if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $until ) && $until > $date ) {
		$d = new DateTime( $date );
		$e = new DateTime( $until );
		$n = 0;
		while ( $d < $e && $n < 60 ) {
			$d->modify( '+1 day' );
			$dates[] = array( $d->format( 'Y-m-d' ), $time );
			$n++;
		}
	}
	// Das Bild ist freiwillig; ohne zeigt ewent. das Linienmotiv der Kategorie.
	if ( '' !== (string) ( $p['img'] ?? '' ) && ! ewent_valid_submitted_image( $p['img'] ) ) {
		return new WP_Error( 'ewent_img', 'Das Bild passt nicht (JPG, PNG oder WebP, max. 4 MB).', array( 'status' => 400 ) );
	}
	if ( ewent_rate_limited( 'submit', 10 ) ) {
		return new WP_Error( 'ewent_rate', 'Zu viele Einreichungen. Bitte versuch es später nochmal.', array( 'status' => 429 ) );
	}
	$id = wp_insert_post( array(
		'post_type'    => 'ewent_event',
		'post_status'  => 'pending',
		'post_title'   => $title,
		'post_content' => sanitize_textarea_field( $p['desc'] ?? '' ),
	), true );
	if ( is_wp_error( $id ) ) {
		return new WP_Error( 'ewent_fail', 'Das hat leider nicht geklappt.', array( 'status' => 500 ) );
	}
	ewent_set_dates( $id, $dates );
	$cat = sanitize_text_field( $p['cat'] ?? '' );
	update_post_meta( $id, '_ew_cat', in_array( $cat, EWENT_CATS, true ) ? $cat : 'Kultur' );
	update_post_meta( $id, '_ew_place', sanitize_text_field( $p['place'] ?? '' ) );
	update_post_meta( $id, '_ew_town', sanitize_text_field( $p['town'] ?? '' ) );
	update_post_meta( $id, '_ew_price', sanitize_text_field( $p['price'] ?? 'Frei' ) ?: 'Frei' );
	update_post_meta( $id, '_ew_org', sanitize_text_field( $p['org'] ?? '' ) );
	update_post_meta( $id, '_ew_credit', sanitize_text_field( $p['credit'] ?? '' ) );
	update_post_meta( $id, '_ew_tier', $tier );
	update_post_meta( $id, '_ew_link', esc_url_raw( $p['link'] ?? '' ) );
	update_post_meta( $id, '_ew_owner_tel', sanitize_text_field( $p['tel'] ?? '' ) );
	update_post_meta( $id, '_ew_pack_wish', $pack );
	update_post_meta( $id, '_ew_owner_email', $mail );
	update_post_meta( $id, '_ew_time_end', $tend );
	update_post_meta( $id, '_ew_manual', '0' );
	try {
		ewent_attach_submitted_image( $id, $p['img'] ?? '', $title );
		ewent_attach_submitted_image( $id, $p['flyer'] ?? '', $title . ' Flyer', true );
	} catch ( \Throwable $e ) {
		error_log( 'ewent image: ' . $e->getMessage() );
	}

	// Automatisch live: nur ohne Links im Text und wenn entweder die Sicherheitsprüfung
	// bestanden ist oder die Adresse schon früher einen veröffentlichten Eintrag hatte.
	$text  = $title . ' ' . ( $p['desc'] ?? '' ) . ' ' . ( $p['org'] ?? '' ) . ' ' . ( $p['place'] ?? '' );
	$links = (bool) preg_match( '#https?://|www\.|\.(com|net|ru|xyz|top|info)\b#i', $text );
	$known = (bool) get_posts( array(
		'post_type'      => 'ewent_event',
		'post_status'    => 'publish',
		'posts_per_page' => 1,
		'fields'         => 'ids',
		'post__not_in'   => array( $id ),
		'meta_query'     => array( array( 'key' => '_ew_owner_email', 'value' => $mail ) ),
	) );
	$live = false;
	$auto = apply_filters( 'ewent_autopublish', true ) && ! $links && ( $ts_ok || $known );
	update_post_meta( $id, '_ew_auto', $auto ? '1' : '' );
	if ( $need ) {
		update_post_meta( $id, '_ew_await', $pack );
	} elseif ( $auto ) {
		$live = ! is_wp_error( wp_update_post( array( 'ID' => $id, 'post_status' => 'publish' ), true ) );
	}
	$edit = admin_url( 'post.php?post=' . $id . '&action=edit' );
	if ( 'daily' === get_option( 'ewent_notify_mode', 'instant' ) ) {
		ewent_queue_notice( ( $live ? 'LIVE      ' : 'PRÜFEN    ' ) . $title . ' · ' . $mail . ' · ' . $edit );
	} else {
		wp_mail(
			ewent_notify_email(),
			( $live ? 'Neues Event ist live: ' : 'Neues Event zur Prüfung: ' ) . $title,
			"Es wurde ein neues Event eingereicht.\n\nTitel: {$title}\nVeranstalter: " . ( $p['org'] ?? '' ) . "\nE-Mail: {$mail}\nStatus: " . ( $live ? 'live' : ( $need ? 'wartet auf die Zahlung (' . ucfirst( $pack ) . ')' : 'ausstehend, wartet auf deine Freigabe' ) ) . "\n\n" . ( $live ? 'Ansehen: ' . get_permalink( $id ) . "\n" : '' ) . 'Bearbeiten: ' . $edit
		);
	}
	$pay = 'free' !== $pack ? ewent_pay_url( $id, $pack ) : '';
	if ( $pay ) {
		// Falls die Zahlung unterbrochen wird: Der Link führt 24 Stunden lang direkt zur Kasse.
		ewent_mail( $mail, 'Dein Event auf ewent.: ' . $title, 'Fast fertig', "Hallo,\n\n„{$title}“ ist bei uns eingegangen. " . ( $need ? 'Nach der Zahlung geht es online.' : 'Nach der Zahlung wird es hervorgehoben.' ) . "\n\nPaket: " . ucfirst( $pack ) . ', € ' . ewent_pack_prices()[ $pack ] . " inkl. 20 % USt\nHier geht es zur Kasse (24 Stunden gültig):\n" . ewent_pay_url( $id, $pack ) . "\n\nSchon bezahlt? Dann passt alles. Bearbeiten kannst du dein Event hier:\n" . home_url( '/konto/' ), 'Zur Kasse' );
	}
	return rest_ensure_response( array( 'ok' => true, 'live' => $live, 'pay' => $pay, 'id' => $live ? $id : 0 ) );
}

function ewent_rest_claim( WP_REST_Request $r ) {
	if ( ! apply_filters( 'ewent_allow_claims', true ) ) {
		return new WP_Error( 'ewent_claims_off', 'Bitte schick Änderungen per Mail an info@ewent.at.', array( 'status' => 403 ) );
	}
	$p = $r->get_json_params();
	if ( ! is_array( $p ) ) {
		$p = $r->get_body_params();
	}
	if ( ! empty( $p['website'] ) ) {
		return rest_ensure_response( array( 'ok' => true ) );
	}
	if ( ewent_rate_limited( 'claim', 5 ) ) {
		return new WP_Error( 'ewent_rate', 'Zu viele Anfragen. Bitte versuch es später nochmal.', array( 'status' => 429 ) );
	}
	$event_id = (int) ( $p['event'] ?? 0 );
	$mail     = sanitize_email( $p['mail'] ?? '' );
	$event    = $event_id ? get_post( $event_id ) : null;
	if ( ! $event || 'ewent_event' !== $event->post_type || 'publish' !== $event->post_status || ! is_email( $mail ) || '1' !== get_post_meta( $event_id, '_ew_manual', true ) ) {
		return new WP_Error( 'ewent_invalid', 'Bitte eine gültige E-Mail angeben.', array( 'status' => 400 ) );
	}
	$cid = wp_insert_post( array(
		'post_type'   => 'ewent_claim',
		'post_status' => 'pending',
		'post_title'  => $mail . ' → ' . $event->post_title,
	) );
	if ( $cid && ! is_wp_error( $cid ) ) {
		update_post_meta( $cid, '_ew_claim_event', $event_id );
		update_post_meta( $cid, '_ew_claim_mail', $mail );
		wp_mail(
			ewent_notify_email(),
			'Übernahme-Anfrage: ' . $event->post_title,
			"{$mail} möchte das Event „{$event->post_title}“ ergänzen.\n\nGehört die Adresse zum Veranstalter? Dann bestätigen, danach kann die Person das Event selbst bearbeiten.\n\nPrüfen: " . admin_url( 'edit.php?post_type=ewent_claim' )
		);
	}
	return rest_ensure_response( array( 'ok' => true ) );
}

/**
 * Newsletter-Anmeldung. Mit eingerichtetem Brevo: Double-Opt-in über Brevo
 * (siehe includes/newsletter.php). Ohne Brevo: Adresse wird lokal als "unbestätigt" gespeichert.
 */
function ewent_rest_newsletter( WP_REST_Request $r ) {
	$p = $r->get_json_params();
	if ( ! is_array( $p ) ) {
		$p = $r->get_body_params();
	}
	if ( ! empty( $p['website'] ) ) {
		return rest_ensure_response( array( 'ok' => true ) );
	}
	if ( ewent_rate_limited( 'newsletter', 5 ) ) {
		return new WP_Error( 'ewent_rate', 'Zu viele Anfragen. Bitte versuch es später nochmal.', array( 'status' => 429 ) );
	}
	$mail = sanitize_email( $p['mail'] ?? '' );
	if ( ! is_email( $mail ) ) {
		return new WP_Error( 'ewent_invalid', 'Bitte eine gültige E-Mail angeben.', array( 'status' => 400 ) );
	}
	if ( ewent_disposable_mail( $mail ) ) {
		return new WP_Error( 'ewent_invalid', 'Bitte verwende eine dauerhafte E-Mail-Adresse.', array( 'status' => 400 ) );
	}
	if ( function_exists( 'ewent_brevo_ready' ) && ewent_brevo_ready() ) {
		$interests = array();
		if ( isset( $p['interests'] ) && is_array( $p['interests'] ) ) {
			$allowed   = array_keys( ewent_nl_interests() );
			$interests = array_values( array_intersect( array_map( 'sanitize_key', $p['interests'] ), $allowed ) );
		}
		$source = isset( $p['source'] ) ? substr( sanitize_text_field( (string) $p['source'] ), 0, 60 ) : '';
		$ok     = ewent_brevo_subscribe( $mail, $interests, $source );
		return is_wp_error( $ok ) ? $ok : rest_ensure_response( array( 'ok' => true, 'doi' => true ) );
	}
	$list = get_option( 'ewent_newsletter', array() );
	if ( ! is_array( $list ) ) {
		$list = array();
	}
	if ( ! isset( $list[ $mail ] ) ) {
		$list[ $mail ] = array( 'at' => current_time( 'mysql' ), 'confirmed' => 0 );
		update_option( 'ewent_newsletter', $list, false );
		wp_mail( ewent_notify_email(), 'Newsletter-Anmeldung', "Neue Anmeldung: {$mail}" );
	}
	return rest_ensure_response( array( 'ok' => true ) );
}

/**
 * Titelbild aus der Einreichung (Data-URL, im Browser auf max. 1600 px verkleinert) speichern.
 * Fehler hier brechen die Einreichung nicht ab.
 */
function ewent_attach_submitted_image( $post_id, $data, $title, $flyer = false ) {
	if ( ! is_string( $data ) || ! preg_match( '#^data:image/(jpeg|png|webp);base64,#', $data, $m ) ) {
		return;
	}
	$bin = base64_decode( substr( $data, strpos( $data, ',' ) + 1 ), true );
	if ( false === $bin || strlen( $bin ) > 4 * 1024 * 1024 ) {
		return;
	}
	$info = @getimagesizefromstring( $bin );
	if ( ! $info || ! in_array( $info[2], array( IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP ), true ) || $info[0] > 4000 || $info[1] > 4000 ) {
		return;
	}
	$ext = IMAGETYPE_PNG === $info[2] ? 'png' : ( IMAGETYPE_WEBP === $info[2] ? 'webp' : 'jpg' );
	require_once ABSPATH . 'wp-admin/includes/image.php';
	wp_raise_memory_limit( 'image' );
	$up = wp_upload_bits( sanitize_file_name( sanitize_title( $title ) . '-' . $post_id . '.' . $ext ), null, $bin );
	if ( ! empty( $up['error'] ) ) {
		return;
	}
	$att = wp_insert_attachment( array(
		'post_mime_type' => image_type_to_mime_type( $info[2] ),
		'post_title'     => sanitize_text_field( $title ),
		'post_status'    => 'inherit',
	), $up['file'], $post_id );
	if ( is_wp_error( $att ) || ! $att ) {
		return;
	}
	wp_update_attachment_metadata( $att, wp_generate_attachment_metadata( $att, $up['file'] ) );
	if ( $flyer ) {
		update_post_meta( $post_id, '_ew_flyer', (int) $att );
	} else {
		set_post_thumbnail( $post_id, $att );
	}
}

function ewent_valid_submitted_image( $data ) {
	if ( ! is_string( $data ) || ! preg_match( '#^data:image/(jpeg|png|webp);base64,#', $data ) ) {
		return false;
	}
	$bin = base64_decode( substr( $data, strpos( $data, ',' ) + 1 ), true );
	if ( false === $bin || strlen( $bin ) > 4 * 1024 * 1024 ) {
		return false;
	}
	$info = @getimagesizefromstring( $bin );
	return $info && in_array( $info[2], array( IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP ), true ) && $info[0] <= 4000 && $info[1] <= 4000;
}
