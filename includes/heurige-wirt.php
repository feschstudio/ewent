<?php
/**
 * Angaben der Heurigenwirte: Auf der Seite eines Heurigen schickt der Betrieb Uhrzeit, Ruhetage,
 * Termine oder eine Nachricht. Nichts geht von selbst online, ewent. gibt jede Änderung frei.
 * Vom Betrieb geänderte Jahre überschreibt der CSV-Import nicht mehr (_eh_wirt).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const EWENT_WD = array( 1 => 'Mo', 2 => 'Di', 3 => 'Mi', 4 => 'Do', 5 => 'Fr', 6 => 'Sa', 7 => 'So' );

add_action( 'init', function () {
	register_post_type( 'ewent_heu_angabe', array(
		'labels'          => array( 'name' => 'Angaben der Wirte' ),
		'public'          => false,
		'show_ui'         => false,
		'supports'        => array( 'title' ),
		'capability_type' => 'post',
	) );
} );

/* ------------------------------------------------------------------
 * Zeiträume rechnen
 * ------------------------------------------------------------------ */

function ewent_hw_ts( $d ) {
	return (int) strtotime( $d . ' 12:00 UTC' );
}
function ewent_hw_diff( $a, $b ) {
	return (int) round( ( ewent_hw_ts( $b ) - ewent_hw_ts( $a ) ) / DAY_IN_SECONDS );
}

/** Offene Wochentage (1 = Mo), wenn die Zeiträume zusammen fixe Ruhetage ergeben, sonst null. Wie same() in heurige.js. */
function ewent_hw_week( $runs ) {
	$a = $runs[0][0];
	$b = end( $runs )[1];
	if ( ewent_hw_diff( $a, $b ) < 7 ) {
		return null;
	}
	$on  = array();
	$off = array();
	for ( $t = ewent_hw_ts( $a ); $t <= ewent_hw_ts( $b ); $t += DAY_IN_SECONDS ) {
		$d = gmdate( 'Y-m-d', $t );
		$o = false;
		foreach ( $runs as $r ) {
			$o = $o || ( $r[0] <= $d && $d <= $r[1] );
		}
		if ( $o ) {
			$on[ (int) gmdate( 'N', $t ) ] = 1;
		} else {
			$off[ (int) gmdate( 'N', $t ) ] = 1;
		}
	}
	return array_intersect_key( $on, $off ) ? null : array_keys( $on );
}

/** Wochen mit fixen Ruhetagen gehören zusammen, wie in heurige.js: [a, b, runs, w (offene Wochentage oder null), z, i]. */
function ewent_hw_blocks( $runs ) {
	$out = array();
	$cur = array();
	$add = function ( $c ) use ( &$out ) {
		$out[] = array( 'a' => $c[0][0], 'b' => end( $c )[1], 'runs' => $c, 'w' => count( $c ) > 1 ? ewent_hw_week( $c ) : null, 'z' => $c[0][2], 'i' => $c[0][3], 'neu' => false );
	};
	foreach ( $runs as $r ) {
		$t = array_merge( $cur, array( $r ) );
		if ( $cur && $r[2] === $cur[0][2] && $r[3] === $cur[0][3] && ewent_hw_diff( end( $cur )[1], $r[0] ) <= 7 && null !== ewent_hw_week( $t ) ) {
			$cur = $t;
			continue;
		}
		if ( $cur ) {
			$add( $cur );
		}
		$cur = array( $r );
	}
	if ( $cur ) {
		$add( $cur );
	}
	return $out;
}

/** Zeitraum mit offenen Wochentagen in einzelne Zeiträume zerlegen. */
function ewent_hw_cut( $b ) {
	if ( ! $b['w'] ) {
		return array( array( $b['a'], $b['b'], $b['z'], $b['i'] ) );
	}
	$out = array();
	$c   = -1;
	for ( $t = ewent_hw_ts( $b['a'] ); $t <= ewent_hw_ts( $b['b'] ); $t += DAY_IN_SECONDS ) {
		$d = gmdate( 'Y-m-d', $t );
		if ( ! in_array( (int) gmdate( 'N', $t ), $b['w'], true ) ) {
			$c = -1;
		} elseif ( $c < 0 ) {
			$out[] = array( $d, $d, $b['z'], $b['i'] );
			$c     = count( $out ) - 1;
		} else {
			$out[ $c ][1] = $d;
		}
	}
	return $out;
}

/** Angaben auf die gespeicherten Zeiträume anwenden. Vergangenes bleibt unverändert. Text = Fehler. */
function ewent_hw_apply( $runs, $p, $today ) {
	$old   = array();
	$bl    = array();
	foreach ( ewent_hw_blocks( $runs ) as $b ) {
		if ( $b['b'] < $today ) {
			$old = array_merge( $old, $b['runs'] );
		} else {
			$bl[ $b['a'] . $b['b'] ] = $b;
		}
	}
	$z = '';
	foreach ( $bl as $b ) {
		$z = $z ?: $b['z'];
	}
	foreach ( $p['term'] ?? array() as $t ) {
		$b = array( 'w' => null, 'z' => $z, 'i' => '', 'runs' => array() );
		if ( $t['o'] ) {
			$k = $t['o'][0] . $t['o'][1];
			if ( ! isset( $bl[ $k ] ) ) {
				return 'Der Termin ' . ewent_hw_span( $t['o'] ) . ' ist nicht mehr so eingetragen.';
			}
			$b = $bl[ $k ];
			unset( $bl[ $k ] );
		}
		if ( ! $t['zu'] ) {
			$bl[ 'neu' . count( $bl ) . $t['a'] ] = array_merge( $b, array( 'a' => $t['a'], 'b' => $t['b'], 'neu' => true ) );
		}
	}
	$new = array();
	foreach ( $bl as $b ) {
		if ( isset( $p['ruhe'] ) ) {
			$b['w']   = array_values( array_diff( array_keys( EWENT_WD ), $p['ruhe'] ) );
			$b['neu'] = true;
		}
		if ( isset( $p['zeit'] ) ) {
			$b['z']   = $p['zeit'];
			if ( ! $b['neu'] ) {
				foreach ( $b['runs'] as $k => $r ) {
					$b['runs'][ $k ][2] = $p['zeit'];
				}
			}
		}
		$new = array_merge( $new, $b['neu'] ? ewent_hw_cut( $b ) : $b['runs'] );
	}
	$new = ewent_heu_sort( array_merge( $old, $new ) );
	if ( ! empty( $p['term'] ) ) {
		foreach ( $new as $k => $r ) {
			if ( $k && $r[0] <= $new[ $k - 1 ][1] ) {
				return 'Zwei Termine überschneiden sich. Bitte prüf Von und Bis.';
			}
		}
	}
	return $new;
}

/* ------------------------------------------------------------------
 * Eingang
 * ------------------------------------------------------------------ */

/** Angaben prüfen. Rückgabe: bereinigte Angaben oder Fehlertext. */
function ewent_hw_clean( $p ) {
	$was = array_map( 'strval', (array) ( $p['was'] ?? array() ) );
	$out = array();
	if ( in_array( 'zeit', $was, true ) ) {
		$t = function ( $h, $m ) {
			$h = (int) $h;
			return $h < 9 || $h > 20 ? '' : 'ab ' . $h . ( '30' === (string) $m ? ':30' : '' ) . ' Uhr';
		};
		$a = $t( $p['h'] ?? 0, $p['m'] ?? '' );
		$w = empty( $p['we'] ) ? '' : $t( $p['wh'] ?? 0, $p['wm'] ?? '' );
		if ( ! $a || ( ! empty( $p['we'] ) && ! $w ) ) {
			return 'Bitte gib an, ab wann du offen hast.';
		}
		$out['zeit'] = $a . ( $w && $w !== $a ? ', Sa/So/Feiertag ' . $w : '' );
	}
	if ( in_array( 'ruhe', $was, true ) ) {
		$out['ruhe'] = array_keys( array_intersect( EWENT_WD, array_map( 'strval', (array) ( $p['ruhe'] ?? array() ) ) ) );
		if ( count( $out['ruhe'] ) > 6 ) {
			return 'So hättest du nie offen.';
		}
	}
	if ( in_array( 'term', $was, true ) ) {
		$min  = wp_date( 'Y' ) - 1 . '-01-01';
		$max  = wp_date( 'Y' ) + 2 . '-12-31';
		$date = function ( $s ) use ( $min, $max ) {
			$d = is_string( $s ) ? ewent_heu_date( $s ) : '';
			return $d >= $min && $d <= $max ? $d : '';
		};
		$out['term'] = array();
		foreach ( array_slice( (array) ( $p['term'] ?? array() ), 0, 40 ) as $t ) {
			$t = (array) $t;
			$o = isset( $t['o'] ) && is_array( $t['o'] ) ? array( $date( $t['o'][0] ?? '' ), $date( $t['o'][1] ?? '' ) ) : null;
			$x = array( 'o' => $o, 'a' => $date( $t['a'] ?? '' ), 'b' => $date( $t['b'] ?? '' ), 'zu' => empty( $t['zu'] ) ? 0 : 1 );
			if ( ( $o && ( ! $o[0] || ! $o[1] ) ) || ( ! $o && $x['zu'] ) || ( ! $x['zu'] && ( ! $x['a'] || ! $x['b'] || $x['b'] < $x['a'] ) ) ) {
				return 'Bei einem Termin passen Von und Bis nicht.';
			}
			$out['term'][] = $x;
		}
		if ( ! $out['term'] ) {
			return 'Bitte gib an, welcher Termin sich ändert.';
		}
	}
	if ( in_array( 'text', $was, true ) ) {
		$out['text'] = mb_substr( sanitize_textarea_field( (string) ( $p['text'] ?? '' ) ), 0, 1000 );
		if ( '' === $out['text'] ) {
			return 'Schreib uns kurz, was nicht stimmt.';
		}
	}
	return $out ?: 'Bitte wähl aus, was du ändern möchtest.';
}

add_action( 'rest_api_init', function () {
	register_rest_route( 'ewent/v1', '/heuriger', array(
		'methods'             => 'POST',
		'permission_callback' => '__return_true',
		'callback'            => 'ewent_rest_heuriger',
	) );
} );

function ewent_rest_heuriger( WP_REST_Request $r ) {
	$p   = $r->get_json_params();
	$bad = function ( $t, $s = 400 ) { return new WP_Error( 'ewent_invalid', $t, array( 'status' => $s ) ); };
	if ( ! is_array( $p ) ) {
		return $bad( 'Das hat leider nicht geklappt. Bitte versuch es nochmal.' );
	}
	if ( ! empty( $p['website'] ) ) {
		return rest_ensure_response( array( 'ok' => true ) );
	}
	$id = (int) ( $p['id'] ?? 0 );
	if ( 'ewent_heuriger' !== get_post_type( $id ) || 'publish' !== get_post_status( $id ) || ! ewent_heu_public() || in_array( (string) get_post_meta( $id, '_eh_muni', true ), ewent_heu_hidden_towns(), true ) ) {
		return $bad( 'Diesen Heurigen gibt es nicht mehr.', 404 );
	}
	$name = mb_substr( sanitize_text_field( is_string( $p['name'] ?? null ) ? $p['name'] : '' ), 0, 100 );
	$kon  = mb_substr( sanitize_text_field( is_string( $p['kon'] ?? null ) ? $p['kon'] : '' ), 0, 120 );
	if ( '' === $name || ( ! is_email( $kon ) && strlen( preg_replace( '/\D/', '', $kon ) ) < 6 ) ) {
		return $bad( 'Bitte Name und Telefonnummer oder E-Mail prüfen.' );
	}
	$d = ewent_hw_clean( $p );
	if ( is_string( $d ) ) {
		return $bad( $d );
	}
	$runs = ewent_heu_runs( $id );
	$neu  = ewent_hw_apply( $runs, $d, wp_date( 'Y-m-d' ) );
	if ( is_string( $neu ) ) {
		return $bad( $neu );
	}
	if ( ewent_rate_limited( 'heuriger', 8 ) ) {
		return $bad( 'Zu viele Anfragen. Bitte versuch es später nochmal.', 429 );
	}
	if ( ewent_turnstile_on() && ! ewent_turnstile_ok( $p['cf'] ?? '' ) ) {
		return $bad( 'Die Sicherheitsprüfung hat nicht geklappt. Bitte versuch es nochmal.', 403 );
	}
	$title = html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' ) . ', ' . get_post_meta( $id, '_eh_town', true );
	$aid   = wp_insert_post( array( 'post_type' => 'ewent_heu_angabe', 'post_status' => 'pending', 'post_title' => wp_slash( $title ) ) );
	if ( ! $aid || is_wp_error( $aid ) ) {
		return $bad( 'Das hat leider nicht geklappt. Bitte versuch es nochmal.', 500 );
	}
	update_post_meta( $aid, '_ehw_heu', $id );
	update_post_meta( $aid, '_ehw_data', wp_slash( $d ) );
	update_post_meta( $aid, '_ehw_alt', wp_slash( ewent_hw_zeit( $runs ) ) );
	update_post_meta( $aid, '_ehw_name', wp_slash( $name ) );
	update_post_meta( $aid, '_ehw_kon', wp_slash( $kon ) );
	$txt = '';
	foreach ( ewent_hw_diff_rows( $d, ewent_hw_zeit( $runs ) ) as $x ) {
		$txt .= $x[0] . ': ' . $x[1] . ( $x[2] ? ' (bisher ' . $x[2] . ')' : '' ) . "\n";
	}
	wp_mail( ewent_notify_email(), 'Neue Angaben: ' . $title, "{$title}\n\n{$txt}\nGeschickt von: {$name}, {$kon}\n\nPrüfen und freigeben: " . admin_url( 'edit.php?post_type=ewent_event&page=ewent-wirte' ) );
	return rest_ensure_response( array( 'ok' => true ) );
}

/* ------------------------------------------------------------------
 * Freigabe
 * ------------------------------------------------------------------ */

function ewent_hw_span( $r ) {
	$f = function ( $d ) { return wp_date( 'j. n. Y', strtotime( $d . ' 12:00' ) ); };
	return $r[0] === $r[1] ? $f( $r[0] ) : $f( $r[0] ) . ' – ' . $f( $r[1] );
}

function ewent_hw_zeit( $runs ) {
	foreach ( $runs as $r ) {
		if ( $r[2] && $r[1] >= wp_date( 'Y-m-d' ) ) {
			return $r[2];
		}
	}
	return '';
}

/** Zeilen [Was, neu, bisher] für Mail und Freigabe. */
function ewent_hw_diff_rows( $d, $alt ) {
	$o = array();
	if ( isset( $d['zeit'] ) ) {
		$o[] = array( 'Uhrzeit', $d['zeit'], $alt );
	}
	if ( isset( $d['ruhe'] ) ) {
		$o[] = array( 'Ruhetage', $d['ruhe'] ? implode( ', ', array_intersect_key( EWENT_WD, array_flip( $d['ruhe'] ) ) ) : 'kein Ruhetag', '' );
	}
	foreach ( $d['term'] ?? array() as $t ) {
		$o[] = $t['o'] ? array( 'Termin', $t['zu'] ? 'gestrichen' : ewent_hw_span( array( $t['a'], $t['b'] ) ), ewent_hw_span( $t['o'] ) ) : array( 'Neuer Termin', ewent_hw_span( array( $t['a'], $t['b'] ) ), '' );
	}
	if ( isset( $d['text'] ) ) {
		$o[] = array( 'Nachricht', $d['text'], '' );
	}
	return $o;
}

function ewent_hw_open() {
	return get_posts( array( 'post_type' => 'ewent_heu_angabe', 'post_status' => 'pending', 'posts_per_page' => 100, 'order' => 'ASC' ) );
}

add_action( 'admin_menu', function () {
	$n = current_user_can( 'manage_options' ) ? count( ewent_hw_open() ) : 0;
	add_submenu_page( 'edit.php?post_type=ewent_event', 'Angaben der Wirte', 'Angaben der Wirte' . ( $n ? ' <span class="awaiting-mod">' . $n . '</span>' : '' ), 'manage_options', 'ewent-wirte', 'ewent_hw_page' );
}, 11 );

/** Freigeben. Rückgabe: leer oder Fehlertext. */
function ewent_hw_accept( $aid ) {
	$id = (int) get_post_meta( $aid, '_ehw_heu', true );
	$d  = (array) get_post_meta( $aid, '_ehw_data', true );
	if ( 'ewent_heuriger' !== get_post_type( $id ) ) {
		return 'Diesen Heurigen gibt es nicht mehr.';
	}
	if ( array_diff_key( $d, array( 'text' => 1 ) ) ) {
		$today = wp_date( 'Y-m-d' );
		$runs  = ewent_heu_runs( $id );
		$neu   = ewent_hw_apply( $runs, $d, $today );
		if ( is_string( $neu ) ) {
			return $neu;
		}
		$y = array_map( 'strval', array_filter( (array) get_post_meta( $id, '_eh_wirt', true ) ) );
		foreach ( array_merge( $runs, $neu ) as $r ) {
			if ( $r[1] >= $today ) {
				$y[] = substr( $r[0], 0, 4 );
			}
		}
		update_post_meta( $id, '_eh_wirt', array_values( array_unique( $y ) ) );
		update_post_meta( $id, '_eh_runs', wp_slash( $neu ) );
		ewent_heu_flush();
	}
	wp_update_post( array( 'ID' => $aid, 'post_status' => 'private' ) );
	return '';
}

function ewent_hw_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$note = '';
	if ( isset( $_POST['ewent_hw_nonce'], $_POST['aid'], $_POST['tun'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ewent_hw_nonce'] ) ), 'ewent_hw' ) ) {
		$aid = (int) $_POST['aid'];
		if ( 'ewent_heu_angabe' === get_post_type( $aid ) && 'pending' === get_post_status( $aid ) ) {
			if ( 'ja' === $_POST['tun'] ) {
				$e    = ewent_hw_accept( $aid );
				$link = get_permalink( (int) get_post_meta( $aid, '_ehw_heu', true ) );
				$note = $e ? '<div class="notice notice-error"><p>' . esc_html( $e . ' Bitte den Heurigen von Hand bearbeiten.' ) . '</p></div>' : '<div class="notice notice-success"><p>Erledigt. <a href="' . esc_url( $link ) . '" target="_blank">Seite ansehen</a></p></div>';
			} else {
				wp_delete_post( $aid, true );
				$note = '<div class="notice notice-success"><p>Abgelehnt und gelöscht. Auf der Seite bleibt alles, wie es war.</p></div>';
			}
		}
	}
	$list = ewent_hw_open();
	echo '<div class="wrap"><h1>Angaben der Wirte</h1>' . $note; // phpcs:ignore
	echo $list ? '<p>Prüf kurz, ob die Angaben wirklich vom Betrieb kommen. Nach „Übernehmen“ sind sie sofort online.</p>' : '<p>Derzeit ist nichts offen. Neue Angaben bekommst du auch per Mail.</p>';
	foreach ( $list as $a ) {
		$id = (int) get_post_meta( $a->ID, '_ehw_heu', true );
		$d  = (array) get_post_meta( $a->ID, '_ehw_data', true );
		$k  = (string) get_post_meta( $a->ID, '_ehw_kon', true );
		$t  = (string) get_post_meta( $id, '_eh_tel', true );
		$nur = ! array_diff_key( $d, array( 'text' => 1 ) );
		echo '<div style="max-width:620px;margin:16px 0;padding:20px 24px;background:#fff;border-radius:12px;font-size:15px"><h2 style="margin:0 0 2px;font-size:20px">' . esc_html( $a->post_title ) . '</h2><p style="margin:0 0 10px;color:#4A5280">' . esc_html( get_the_date( 'j. n. Y, H:i', $a ) ) . ' Uhr</p>';
		foreach ( ewent_hw_diff_rows( $d, (string) get_post_meta( $a->ID, '_ehw_alt', true ) ) as $x ) {
			echo '<div style="padding:10px 0;border-top:1px solid #dfe5f5"><small style="color:#4A5280">' . esc_html( $x[0] ) . '</small><br><b>' . nl2br( esc_html( $x[1] ) ) . '</b>' . ( $x[2] ? '<br><s style="color:#4A5280">' . esc_html( $x[2] ) . '</s>' : '' ) . '</div>';
		}
		echo '<div style="padding:10px 0;border-top:1px solid #dfe5f5"><small style="color:#4A5280">Geschickt von</small><br><b>' . esc_html( get_post_meta( $a->ID, '_ehw_name', true ) ) . '</b>, <a href="' . esc_url( is_email( $k ) ? 'mailto:' . $k : 'tel:' . preg_replace( '/[^\d+]/', '', $k ) ) . '">' . esc_html( $k ) . '</a>' . ( $t ? '<br><small style="color:#4A5280">Auf ewent. steht für den Betrieb: ' . esc_html( $t ) . '</small>' : '' ) . '</div>';
		if ( isset( $d['text'] ) ) {
			echo '<p>Die Nachricht trägst du selbst ein: <a href="' . esc_url( (string) get_edit_post_link( $id ) ) . '">Heurigen bearbeiten</a></p>';
		}
		echo '<form method="post" style="display:flex;gap:10px;margin-top:10px">' . wp_nonce_field( 'ewent_hw', 'ewent_hw_nonce', true, false ) . '<input type="hidden" name="aid" value="' . (int) $a->ID . '"><button class="button button-primary" name="tun" value="ja" style="min-height:44px;padding:0 22px">' . ( $nur ? 'Erledigt' : 'Übernehmen' ) . '</button><button class="button" name="tun" value="nein" style="min-height:44px;padding:0 22px">Ablehnen</button></form></div>';
	}
	echo '</div>';
}

/* ------------------------------------------------------------------
 * Aufbewahrung: Kontaktdaten der Wirte höchstens 12 Monate
 * ------------------------------------------------------------------ */

add_action( 'ewent_retention_daily', function () {
	foreach ( get_posts( array( 'post_type' => 'ewent_heu_angabe', 'post_status' => array( 'pending', 'private' ), 'posts_per_page' => 200, 'fields' => 'ids', 'date_query' => array( array( 'before' => '-12 months' ) ) ) ) as $id ) {
		wp_delete_post( $id, true );
	}
} );
add_action( 'before_delete_post', function ( $id ) {
	if ( 'ewent_heuriger' === get_post_type( $id ) ) {
		foreach ( get_posts( array( 'post_type' => 'ewent_heu_angabe', 'post_status' => array( 'pending', 'private' ), 'posts_per_page' => -1, 'fields' => 'ids', 'meta_key' => '_ehw_heu', 'meta_value' => $id ) ) as $a ) {
			wp_delete_post( $a, true );
		}
	}
} );
