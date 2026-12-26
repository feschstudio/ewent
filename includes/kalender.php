<?php
/**
 * Event in den Kalender eintragen: /event/name/?kalender=1 (nächster Termin) oder ?kalender=2026-12-31-1700.
 * Echte Adresse statt einer im Browser gebauten Datei, weil iPhones sonst nur einen Download anlegen und viele Apps gar nichts tun.
 * Mit &g=1 (Android) geht es stattdessen direkt zu Google Kalender.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function ewent_kal_url( $id, $d = null ) {
	return add_query_arg( 'kalender', $d ? $d[0] . '-' . str_replace( ':', '', $d[1] ) : '1', get_permalink( $id ) );
}

/** Daten für einen Termin. Ohne Uhrzeit ganztägig, ohne Ende zwei Stunden. */
function ewent_kal_data( $id, $wahl ) {
	$dates = ewent_get_dates( $id );
	if ( ! $dates ) {
		return null;
	}
	$hit = null;
	foreach ( $dates as $d ) {
		if ( $wahl === $d[0] . '-' . str_replace( ':', '', $d[1] ) ) {
			$hit = $d;
			break;
		}
	}
	foreach ( $dates as $d ) {
		if ( ! $hit && $d[0] . ' ' . ( '00:00' === $d[1] ? '23:59' : $d[1] ) >= wp_date( 'Y-m-d H:i' ) ) {
			$hit = $d;
		}
	}
	$hit = $hit ?: end( $dates );
	$m   = function ( $k ) use ( $id ) { return trim( (string) get_post_meta( $id, $k, true ) ); };
	$tz  = new DateTimeZone( 'Europe/Vienna' );
	$ute = new DateTimeZone( 'UTC' );
	$tag = '00:00' === $hit[1];
	$a   = new DateTimeImmutable( $hit[0] . ' ' . $hit[1], $tz );
	if ( $tag ) {
		$von = $a->format( 'Ymd' );
		$bis = $a->modify( '+1 day' )->format( 'Ymd' );
	} else {
		$e = $m( '_ew_time_end' );
		$b = preg_match( '/^\d\d:\d\d$/', $e ) ? new DateTimeImmutable( $hit[0] . ' ' . $e, $tz ) : $a->modify( '+2 hours' );
		$b = $b <= $a ? $b->modify( '+1 day' ) : $b;
		$von = $a->setTimezone( $ute )->format( 'Ymd\THis\Z' );
		$bis = $b->setTimezone( $ute )->format( 'Ymd\THis\Z' );
	}
	$ort = array();
	foreach ( array( $m( '_ew_place' ), $m( '_ew_town' ) ) as $o ) {
		if ( '' !== $o && ! in_array( $o, $ort, true ) ) {
			$ort[] = $o;
		}
	}
	return array( 'uid' => 'ewent-' . $id . '-' . $hit[0] . '-' . str_replace( ':', '', $hit[1] ) . '@ewent.at', 'tag' => $tag, 'von' => $von, 'bis' => $bis, 'titel' => html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' ), 'ort' => html_entity_decode( implode( ', ', $ort ), ENT_QUOTES, 'UTF-8' ), 'url' => get_permalink( $id ) );
}

function ewent_kal_ics( $k ) {
	$t = function ( $s ) { return str_replace( array( '\\', ';', ',', "\r\n", "\n" ), array( '\\\\', '\;', '\,', '\n', '\n' ), $s ); };
	$l = array( 'BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//ewent//DE', 'CALSCALE:GREGORIAN', 'METHOD:PUBLISH', 'BEGIN:VEVENT', 'UID:' . $k['uid'], 'DTSTAMP:' . gmdate( 'Ymd\THis\Z' ), 'DTSTART' . ( $k['tag'] ? ';VALUE=DATE:' : ':' ) . $k['von'], 'DTEND' . ( $k['tag'] ? ';VALUE=DATE:' : ':' ) . $k['bis'], 'SUMMARY:' . $t( $k['titel'] ), 'LOCATION:' . $t( $k['ort'] ), 'DESCRIPTION:' . $t( $k['url'] ), 'URL:' . $k['url'], 'END:VEVENT', 'END:VCALENDAR' );
	$o = '';
	foreach ( $l as $z ) { // höchstens 75 Bytes pro Zeile, Umlaute nicht zerschneiden
		$n = '';
		foreach ( preg_split( '//u', $z, -1, PREG_SPLIT_NO_EMPTY ) as $c ) {
			if ( strlen( $n . $c ) > 74 ) {
				$o .= $n . "\r\n";
				$n  = ' ';
			}
			$n .= $c;
		}
		$o .= $n . "\r\n";
	}
	return $o;
}

add_action( 'template_redirect', function () {
	if ( ! isset( $_GET['kalender'] ) || ! is_singular( 'ewent_event' ) ) {
		return;
	}
	$id = get_queried_object_id();
	$k  = post_password_required( $id ) ? null : ewent_kal_data( $id, sanitize_text_field( wp_unslash( (string) $_GET['kalender'] ) ) );
	if ( ! $k ) {
		return;
	}
	if ( ! defined( 'DONOTCACHEPAGE' ) ) {
		define( 'DONOTCACHEPAGE', true );
	}
	nocache_headers();
	header( 'X-Robots-Tag: noindex' );
	if ( isset( $_GET['g'] ) ) {
		wp_redirect( 'https://calendar.google.com/calendar/render?' . http_build_query( array( 'action' => 'TEMPLATE', 'text' => $k['titel'], 'dates' => $k['von'] . '/' . $k['bis'], 'location' => $k['ort'], 'details' => $k['url'] ), '', '&', PHP_QUERY_RFC3986 ) );
		exit;
	}
	header( 'Content-Type: text/calendar; charset=utf-8' );
	header( 'Content-Disposition: inline; filename="' . ( sanitize_file_name( get_post_field( 'post_name', $id ) ) ?: 'event' ) . '.ics"' );
	echo ewent_kal_ics( $k ); // phpcs:ignore WordPress.Security.EscapeOutput
	exit;
}, 5 );
