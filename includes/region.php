<?php
/**
 * Regionen: Jedes Event und jeder Heurige trägt im Hintergrund eine Region. Aktuell gibt es nur Krems.
 * ewent.at/krems führt bis zur zweiten Region auf die Startseite (302, also jederzeit änderbar).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Alle Regionen: Kürzel (zugleich Adresse) => Name und Mittelpunkt für „In meiner Nähe“. */
function ewent_regions() {
	return array(
		'krems' => array( 'name' => 'Region Krems', 'lat' => 48.4102, 'lng' => 15.6003 ),
	);
}

/** Nächste Regionen: Adresse => Name und Teilbereiche. Stehen als „Demnächst“ in der Auswahl, die Adresse öffnet sie dort. */
function ewent_regions_bald() {
	return array(
		'st-poelten' => array( 'St. Pölten', 'Traisental, Pielachtal, Dunkelsteinerwald, Wienerwald' ),
		'tulln'      => array( 'Tulln', 'Wagram, Tullnerfeld, Wienerwald' ),
		'melk'       => array( 'Melk', 'Wachau, Nibelungengau, Melktal, Yspertal' ),
		'zwettl'     => array( 'Zwettl', 'Hochland, Kernland, Allentsteig' ),
	);
}

function ewent_region_of( $post_id ) {
	$r = (string) get_post_meta( $post_id, '_ew_region', true );
	return isset( ewent_regions()[ $r ] ) ? $r : 'krems';
}

function ewent_region_default( $post_id ) {
	if ( ! wp_is_post_revision( $post_id ) && ! get_post_meta( $post_id, '_ew_region', true ) ) {
		update_post_meta( $post_id, '_ew_region', 'krems' );
	}
}
add_action( 'save_post_ewent_event', 'ewent_region_default' );
add_action( 'save_post_ewent_heuriger', 'ewent_region_default' );

/** Einmalig: bestehenden Events die Region eintragen. */
add_action( 'admin_init', function () {
	if ( get_option( 'ewent_region_ver' ) === '1' || wp_doing_ajax() ) {
		return;
	}
	update_option( 'ewent_region_ver', '1', false );
	$ids = get_posts( array(
		'post_type'      => 'ewent_event',
		'post_status'    => 'any',
		'posts_per_page' => -1,
		'fields'         => 'ids',
		'meta_query'     => array( array( 'key' => '_ew_region', 'compare' => 'NOT EXISTS' ) ),
	) );
	array_map( 'ewent_region_default', $ids );
} );

/** /krems -> Startseite. Muss vor der WordPress-Adresssuche laufen, die sonst ein ähnlich benanntes Event errät. */
add_action( 'template_redirect', function () {
	$path = trim( (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '', PHP_URL_PATH ), '/' );
	$base = trim( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ), '/' );
	$path = strtolower( ltrim( '' !== $base ? preg_replace( '#^' . preg_quote( $base, '#' ) . '(/|$)#', '', $path ) : $path, '/' ) );
	$path = in_array( rawurldecode( $path ), array( 'st-pölten', 'st-polten', 'stpoelten', 'sankt-poelten' ), true ) ? 'st-poelten' : $path;
	$bald = isset( ewent_regions_bald()[ $path ] );
	if ( ( ! $bald && ! isset( ewent_regions()[ $path ] ) ) || get_page_by_path( $path ) ) {
		return;
	}
	$q = isset( $_SERVER['QUERY_STRING'] ) ? wp_unslash( $_SERVER['QUERY_STRING'] ) : '';
	nocache_headers();
	wp_safe_redirect( home_url( '/' ) . ( '' !== $q ? '?' . $q : '' ) . ( $bald ? '#region' : '' ), 302 );
	exit;
}, 0 );
