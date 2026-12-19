<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Liefert alle kommenden Termine veröffentlichter Events, ein Eintrag pro Tag.
 * Sortiert nach Datum/Uhrzeit. Mehrtägige Events erscheinen an jedem Tag.
 */
/**
 * Eintritt fuer die Anzeige: kein Eintrag, "Preis offen", "Gratis", "Eintritt frei" -> "Frei".
 * Alles andere (z. B. "€ 12", "ab € 9", "Spende") bleibt wie eingetragen.
 */
function ewent_price_label( $raw ) {
	$p = trim( (string) $raw );
	if ( '' === $p || preg_match( '/^(preis offen|gratis|frei|freier eintritt|eintritt frei|kostenlos)$/iu', $p ) ) {
		return 'Frei';
	}
	return $p;
}

function ewent_occurrences( $args = array() ) {
	static $mem = array();
	$args  = wp_parse_args( $args, array(
		'town'  => '',
		'cat'   => '',
		'free'  => false,
		'from'  => wp_date( 'Y-m-d' ),
		'limit' => 500,
	) );
	$limit = (int) $args['limit'];
	// Das Limit gehoert nicht in den Schluessel: Startseite (60) und Skript-Daten (500)
	// teilen sich so einen einzigen Aufbau statt zwei.
	$base        = $args;
	$base['limit'] = 500;
	$key  = 'ewent_occ_' . md5( wp_json_encode( $base ) . '|' . (int) get_option( 'ewent_occ_ver', 1 ) . '|' . ( defined( 'EWENT_VERSION' ) ? EWENT_VERSION : '' ) );
	if ( ! isset( $mem[ $key ] ) ) {
		$hit = get_transient( $key );
		if ( false === $hit ) {
			$t0  = microtime( true );
			$hit = ewent_occurrences_build( $base );
			// Aenderungen leeren den Cache ueber ewent_occ_ver, die Laufzeit ist nur das Sicherheitsnetz.
			set_transient( $key, $hit, 12 * HOUR_IN_SECONDS );
			update_option( 'ewent_occ_ms', (int) round( ( microtime( true ) - $t0 ) * 1000 ), false );
		}
		$mem[ $key ] = $hit;
	}
	return $limit < count( $mem[ $key ] ) ? array_slice( $mem[ $key ], 0, $limit ) : $mem[ $key ];
}

/** Cache ungültig machen, sobald sich ein Event ändert. */
function ewent_occ_flush() {
	update_option( 'ewent_occ_ver', (int) get_option( 'ewent_occ_ver', 1 ) + 1, false );
}
add_action( 'save_post_ewent_event', 'ewent_occ_flush' );
add_action( 'deleted_post', 'ewent_occ_flush' );
add_action( 'trashed_post', 'ewent_occ_flush' );
foreach ( array( 'added_post_meta', 'updated_post_meta', 'deleted_post_meta' ) as $h ) {
	add_action( $h, function ( $a, $b, $key ) {
		if ( 0 === strpos( (string) $key, '_ew_' ) || '_thumbnail_id' === $key ) {
			ewent_occ_flush();
		}
	}, 10, 3 );
}

function ewent_occurrences_build( $args ) {
	$posts = get_posts( array(
		'post_type'      => 'ewent_event',
		'post_status'    => 'publish',
		'posts_per_page' => 500,
		'no_found_rows'  => true,
	) );
	$thumbs = array();
	foreach ( $posts as $p ) {
		$t = (int) get_post_meta( $p->ID, '_thumbnail_id', true );
		if ( $t ) {
			$thumbs[] = $t;
		}
	}
	if ( $thumbs ) {
		_prime_post_caches( $thumbs, false, true );
	}
	$out = array();
	foreach ( $posts as $p ) {
		$town = (string) get_post_meta( $p->ID, '_ew_town', true );
		$cat  = (string) get_post_meta( $p->ID, '_ew_cat', true );
		$pr   = (string) get_post_meta( $p->ID, '_ew_price', true );
		if ( $args['town'] && $town !== $args['town'] ) {
			continue;
		}
		if ( $args['cat'] && $cat !== $args['cat'] ) {
			continue;
		}
		if ( $args['free'] && 'Frei' !== ewent_price_label( $pr ) ) {
			continue;
		}
		$dates = ewent_get_dates( $p->ID );
		if ( ! $dates ) {
			continue;
		}
		$last = $dates[ count( $dates ) - 1 ][0];
		$base = null;
		foreach ( $dates as $d ) {
			if ( $d[0] < $args['from'] ) {
				continue;
			}
			if ( null === $base ) {
				// Alles, was fuer alle Termine eines Events gleich ist, nur einmal holen.
				$base = array(
					'id'      => $p->ID,
					'title'   => html_entity_decode( get_the_title( $p ), ENT_QUOTES, 'UTF-8' ),
					'url'     => get_permalink( $p ),
					'tend'    => (string) get_post_meta( $p->ID, '_ew_time_end', true ),
					'last'    => $last,
					'multi'   => count( $dates ) > 1,
					'dates'   => $dates,
					'link'    => (string) get_post_meta( $p->ID, '_ew_link', true ),
					'place'   => (string) get_post_meta( $p->ID, '_ew_place', true ),
					'town'    => $town,
					'cat'     => $cat,
					'price'   => ewent_price_label( $pr ),
					'tier'    => (string) ( get_post_meta( $p->ID, '_ew_tier', true ) ?: 'free' ),
					'org'     => (string) get_post_meta( $p->ID, '_ew_org', true ),
					'credit'  => (string) get_post_meta( $p->ID, '_ew_credit', true ),
					'manual'  => '1' === get_post_meta( $p->ID, '_ew_manual', true ),
					'excerpt' => wp_strip_all_tags( $p->post_content ),
					'image'   => ewent_https_url( get_the_post_thumbnail_url( $p, 'large' ) ?: '' ),
					'thumb'   => ewent_https_url( get_the_post_thumbnail_url( $p, 'medium_large' ) ?: '' ),
				);
			}
			$out[] = array_merge( $base, array( 'date' => $d[0], 'time' => $d[1] ) );
		}
	}
	usort( $out, function ( $a, $b ) {
		return strcmp( $a['date'] . $a['time'], $b['date'] . $b['time'] );
	} );
	return array_slice( $out, 0, (int) $args['limit'] );
}
