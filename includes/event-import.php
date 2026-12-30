<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Events per JSON anlegen (Einstellungen > "Events anlegen") und als Nachtragsliste nach einem Update.
 *
 * Format: { "e": [ { "t": "Titel", "d": ["2027-01-16 20:00"], "o": "Location", "s": "Ort",
 *                    "k": "Kategorie", "p": "Eintritt (leer = Frei)", "v": "Veranstalter",
 *                    "l": "Link", "b": "Beschreibung" } ] }
 * Auch eine einfache Liste ohne "e" geht. Termine ohne Uhrzeit sind ganztägig.
 * Gleicher Titel mit gleichem ersten Termin wird übersprungen. Neue Events sind sofort live
 * und als "von uns eingetragen" markiert.
 */
function ewent_event_import( $json ) {
	$out  = array( 'neu' => 0, 'skip' => 0, 'err' => '', 'warn' => array() );
	$data = json_decode( (string) $json, true );
	if ( is_array( $data ) && isset( $data['e'] ) && is_array( $data['e'] ) ) {
		$data = $data['e'];
	} elseif ( is_array( $data ) && isset( $data['t'] ) ) {
		$data = array( $data );
	}
	if ( ! is_array( $data ) || ! $data ) {
		$out['err'] = 'Das ist keine gültige Liste. Bitte das JSON-Format von oben verwenden.';
		return $out;
	}
	$author = get_current_user_id();
	if ( ! $author ) {
		$admins = get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) );
		$author = $admins ? (int) $admins[0] : 0;
	}
	foreach ( $data as $i => $row ) {
		$nr    = '#' . ( (int) $i + 1 );
		$title = is_array( $row ) ? trim( sanitize_text_field( (string) ( $row['t'] ?? '' ) ) ) : '';
		$dates = array();
		if ( is_array( $row ) ) {
			$dates = ewent_parse_dates_text( implode( "\n", array_map( 'strval', (array) ( $row['d'] ?? array() ) ) ) );
			usort( $dates, function ( $a, $b ) {
				return strcmp( $a[0] . $a[1], $b[0] . $b[1] );
			} );
		}
		if ( '' === $title || ! $dates ) {
			$out['warn'][] = $nr . ( '' !== $title ? ' ' . $title : '' ) . ': Titel oder Termine fehlen, übersprungen.';
			$out['skip']++;
			continue;
		}
		$dup = false;
		foreach ( get_posts( array(
			'post_type'      => 'ewent_event',
			'post_status'    => 'any',
			'title'          => $title,
			'posts_per_page' => 20,
			'fields'         => 'ids',
		) ) as $pid ) {
			$have = ewent_get_dates( $pid );
			if ( $have && $have[0][0] === $dates[0][0] ) {
				$dup = true;
				break;
			}
		}
		if ( $dup ) {
			$out['warn'][] = $nr . ' ' . $title . ': gibt es schon, übersprungen.';
			$out['skip']++;
			continue;
		}
		$cat = sanitize_text_field( (string) ( $row['k'] ?? '' ) );
		if ( ! in_array( $cat, EWENT_CATS, true ) ) {
			$out['warn'][] = $nr . ' ' . $title . ': Kategorie „' . $cat . '“ unbekannt, „Sonstiges“ gesetzt.';
			$cat           = 'Sonstiges';
		}
		$id = wp_insert_post( array(
			'post_type'    => 'ewent_event',
			'post_status'  => 'publish',
			'post_title'   => $title,
			'post_content' => sanitize_textarea_field( (string) ( $row['b'] ?? '' ) ),
			'post_author'  => $author,
		), true );
		if ( is_wp_error( $id ) ) {
			$out['warn'][] = $nr . ' ' . $title . ': Anlegen hat nicht geklappt.';
			$out['skip']++;
			continue;
		}
		$price = trim( sanitize_text_field( (string) ( $row['p'] ?? '' ) ) );
		ewent_set_dates( $id, $dates );
		update_post_meta( $id, '_ew_place', sanitize_text_field( (string) ( $row['o'] ?? '' ) ) );
		update_post_meta( $id, '_ew_town', sanitize_text_field( (string) ( $row['s'] ?? '' ) ) );
		update_post_meta( $id, '_ew_cat', $cat );
		update_post_meta( $id, '_ew_price', '' === $price ? 'Frei' : $price );
		update_post_meta( $id, '_ew_org', sanitize_text_field( (string) ( $row['v'] ?? '' ) ) );
		update_post_meta( $id, '_ew_link', esc_url_raw( (string) ( $row['l'] ?? '' ) ) );
		update_post_meta( $id, '_ew_tier', 'free' );
		update_post_meta( $id, '_ew_manual', '1' );
		$out['neu']++;
	}
	if ( $out['neu'] ) {
		delete_transient( 'ewent_over_ids' );
		if ( function_exists( 'wp_cache_clear_cache' ) ) {
			wp_cache_clear_cache();
		}
	}
	return $out;
}

/** Nachträge: kleine Eventlisten, die nach einem Update einmal eingelesen werden (Nummer = Option). */
function ewent_ev_nachtrag_start() {
	foreach ( array( 1 ) as $n ) {
		if ( get_option( 'ewent_ev_nachtrag_' . $n ) ) {
			continue;
		}
		$f = EWENT_DIR . 'data/events-nachtrag-' . $n . '.json';
		if ( ! is_readable( $f ) ) {
			continue;
		}
		$r = ewent_event_import( (string) file_get_contents( $f ) );
		if ( ! $r['err'] ) {
			update_option( 'ewent_ev_nachtrag_' . $n, 1, false );
		}
	}
}
add_action( 'init', 'ewent_ev_nachtrag_start', 23 );

add_action( 'admin_post_ewent_events_import', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Keine Berechtigung.' );
	}
	check_admin_referer( 'ewent_events_import' );
	$r = ewent_event_import( isset( $_POST['json'] ) ? wp_unslash( $_POST['json'] ) : '' );
	set_transient( 'ewent_ev_import_' . get_current_user_id(), $r, 5 * MINUTE_IN_SECONDS );
	wp_safe_redirect( admin_url( 'edit.php?post_type=ewent_event&page=ewent-settings&evimp=1#ewent-events-import' ) );
	exit;
} );

/** Block in den Einstellungen. */
function ewent_events_settings_tools() {
	$r = isset( $_GET['evimp'] ) ? get_transient( 'ewent_ev_import_' . get_current_user_id() ) : false;
	?>
	<hr>
	<h2 id="ewent-events-import">Events anlegen</h2>
	<?php
	if ( $r ) {
		if ( $r['err'] ) {
			echo '<div class="notice notice-error inline"><p>' . esc_html( $r['err'] ) . '</p></div>';
		} else {
			echo '<div class="notice notice-' . ( $r['neu'] ? 'success' : 'warning' ) . ' inline"><p>' . (int) $r['neu'] . ' Event(s) angelegt und live, ' . (int) $r['skip'] . ' übersprungen.</p>';
			foreach ( $r['warn'] as $w ) {
				echo '<p>' . esc_html( $w ) . '</p>';
			}
			echo '</div>';
		}
	}
	?>
	<p>Legt Events aus einer JSON-Liste an. Sie sind sofort live und als „von uns eingetragen“ markiert. Gleicher Titel mit gleichem ersten Termin wird übersprungen.</p>
	<p class="description">Felder: <code>t</code> Titel, <code>d</code> Termine (<code>"2027-01-16 20:00"</code>, ohne Uhrzeit = ganztägig), <code>o</code> Location, <code>s</code> Ort, <code>k</code> Kategorie (<?php echo esc_html( implode( ', ', EWENT_CATS ) ); ?>), <code>p</code> Eintritt (leer = Frei), <code>v</code> Veranstalter, <code>l</code> Link, <code>b</code> Beschreibung.</p>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="ewent_events_import">
		<?php wp_nonce_field( 'ewent_events_import' ); ?>
		<textarea name="json" rows="10" class="large-text code" placeholder='{"e":[{"t":"Titel","d":["2027-01-16 20:00"],"o":"Location","s":"Ort","k":"Musik","v":"Veranstalter"}]}' required></textarea>
		<?php submit_button( 'Events anlegen', 'secondary', 'submit', false ); ?>
	</form>
	<?php
}
