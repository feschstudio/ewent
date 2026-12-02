<?php
/**
 * Suchmaschinen: Vergangene Events bekommen noindex und fliegen aus der Sitemap.
 * Ein Event gilt als vorbei, wenn sein letzter Termin vor heute liegt. Die Seite selbst bleibt erreichbar.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Ist das Event vorbei (letzter Termin liegt vor heute)? Events ohne Termin gelten nie als vorbei. */
function ewent_event_is_over( $post_id ) {
	$dates = function_exists( 'ewent_get_dates' ) ? ewent_get_dates( $post_id ) : array();
	if ( ! $dates ) {
		return false;
	}
	$last = end( $dates );
	return $last[0] < wp_date( 'Y-m-d' );
}

add_filter( 'wp_robots', function ( $r ) {
	if ( is_singular( 'ewent_event' ) && ewent_event_is_over( get_queried_object_id() ) ) {
		$r['noindex'] = true;
		$r['follow']  = true;
		unset( $r['max-image-preview'] );
	}
	return $r;
} );

/** IDs aller vergangenen Events, eine Stunde zwischengespeichert. */
function ewent_over_ids() {
	$cached = get_transient( 'ewent_over_ids' );
	if ( is_array( $cached ) ) {
		return $cached;
	}
	$ids  = get_posts( array(
		'post_type'      => 'ewent_event',
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'fields'         => 'ids',
		'no_found_rows'  => true,
	) );
	$over = array();
	foreach ( $ids as $id ) {
		if ( ewent_event_is_over( $id ) ) {
			$over[] = (int) $id;
		}
	}
	set_transient( 'ewent_over_ids', $over, HOUR_IN_SECONDS );
	return $over;
}

add_action( 'save_post_ewent_event', function () {
	delete_transient( 'ewent_over_ids' );
}, 99 );

add_filter( 'wp_sitemaps_posts_query_args', function ( $args, $post_type ) {
	if ( 'ewent_event' === $post_type ) {
		$over = ewent_over_ids();
		if ( $over ) {
			$args['post__not_in'] = array_merge( isset( $args['post__not_in'] ) ? (array) $args['post__not_in'] : array(), $over );
		}
	}
	return $args;
}, 10, 2 );
