<?php
/**
 * Koordinaten für die Reihung nach Entfernung. Sie liegen in data/koordinaten.json (Quelle: © OpenStreetMap-Mitwirkende).
 * Neue Betriebe, die dort fehlen, bekommen die Ortsmitte.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function ewent_koord_all() {
	static $d = null;
	if ( null === $d ) {
		$d = json_decode( (string) file_get_contents( EWENT_DIR . 'data/koordinaten.json' ), true ) ?: array( 'o' => array(), 'l' => array(), 'h' => array() );
	}
	return $d;
}

/** Ortsmitte oder null. Kennt auch „Furth bei Göttweig“. */
function ewent_koord_ort( $ort ) {
	$o = ewent_koord_all()['o'];
	$k = ewent_ort_kurz( trim( (string) $ort ) );
	return $o[ trim( (string) $ort ) ] ?? ( $o[ $k ] ?? null );
}

/** $art: 'l' Lokal, 'h' Heuriger */
function ewent_koord( $art, $name, $ort, $gem = '' ) {
	$d = ewent_koord_all();
	return $d[ $art ][ strtr( mb_strtolower( $name . '|' . $ort, 'UTF-8' ), array( '’' => "'", '‘' => "'", '–' => '-' ) ) ] ?? ( ewent_koord_ort( $ort ) ?? ewent_koord_ort( $gem ) );
}
