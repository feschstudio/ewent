<?php
/**
 * Ladegeschwindigkeit: WooCommerce-Dateien nur auf Shop-Seiten, keine Emoji-Skripte,
 * Komprimierung und langes Caching für statische Dateien (.htaccess-Block).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Braucht diese Seite WooCommerce (Warenkorb, Kasse, Konto, Shop)? */
function ewent_is_shop_page() {
	if ( ! function_exists( 'is_woocommerce' ) ) {
		return false;
	}
	return is_woocommerce() || is_cart() || is_checkout() || is_account_page() || ( function_exists( 'is_wc_endpoint_url' ) && is_wc_endpoint_url() );
}

add_action( 'wp_enqueue_scripts', function () {
	if ( is_admin() || ewent_is_shop_page() ) {
		return;
	}
	foreach ( array( 'woocommerce-general', 'woocommerce-layout', 'woocommerce-smallscreen', 'woocommerce-coming-soon', 'wc-blocks-style', 'wc-blocks-vendors-style' ) as $h ) {
		wp_dequeue_style( $h );
	}
	foreach ( array( 'woocommerce', 'wc-add-to-cart', 'jquery-blockui', 'wc-jquery-blockui', 'js-cookie', 'wc-js-cookie', 'wc-cart-fragments', 'sourcebuster-js', 'wc-order-attribution' ) as $h ) {
		wp_dequeue_script( $h );
	}
}, 100 );

add_action( 'init', function () {
	remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
	remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
	remove_action( 'admin_print_styles', 'print_emoji_styles' );
} );

/** Regeln für Komprimierung und Browser-Cache (nur wirksam, wenn der Server die Module hat). */
function ewent_htaccess_rules() {
	return array(
		'<IfModule mod_deflate.c>',
		'AddOutputFilterByType DEFLATE text/css text/javascript application/javascript application/json application/manifest+json image/svg+xml text/xml application/xml',
		'</IfModule>',
		'<IfModule mod_expires.c>',
		'ExpiresActive On',
		'ExpiresByType text/css "access plus 1 year"',
		'ExpiresByType text/javascript "access plus 1 year"',
		'ExpiresByType application/javascript "access plus 1 year"',
		'ExpiresByType font/woff2 "access plus 1 year"',
		'ExpiresByType image/png "access plus 1 month"',
		'ExpiresByType image/jpeg "access plus 1 month"',
		'ExpiresByType image/webp "access plus 1 month"',
		'ExpiresByType image/svg+xml "access plus 1 month"',
		'ExpiresByType image/x-icon "access plus 1 month"',
		'</IfModule>',
	);
}

add_action( 'admin_init', function () {
	$rules = ewent_htaccess_rules();
	$hash  = md5( implode( "\n", $rules ) );
	if ( get_option( 'ewent_htaccess_hash' ) === $hash || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	update_option( 'ewent_htaccess_hash', $hash, false );
	if ( ! function_exists( 'got_mod_rewrite' ) || ! function_exists( 'insert_with_markers' ) ) {
		require_once ABSPATH . 'wp-admin/includes/misc.php';
		require_once ABSPATH . 'wp-admin/includes/file.php';
	}
	$file = get_home_path() . '.htaccess';
	if ( got_mod_rewrite() && file_exists( $file ) && wp_is_writable( $file ) ) {
		insert_with_markers( $file, 'ewent speed', $rules );
	}
} );

/* ------------------------------------------------------------------
 * Seiten-Cache (z. B. WP Super Cache): Konto nie cachen, Cache leeren
 * wenn sich Events aendern.
 * ------------------------------------------------------------------ */

/** Konto-Seiten enthalten Sicherheits-Tokens und persoenliche Daten: nie cachen. */
add_action( 'template_redirect', function () {
	if ( get_query_var( 'ewent_konto' ) && ! defined( 'DONOTCACHEPAGE' ) ) {
		define( 'DONOTCACHEPAGE', true );
	}
}, 1 );

/** Leert den Seiten-Cache (WP Super Cache / Cache Enabler), falls aktiv. */
function ewent_purge_page_cache() {
	if ( function_exists( 'wp_cache_clear_cache' ) ) {
		wp_cache_clear_cache();
	}
	if ( class_exists( 'Cache_Enabler' ) && method_exists( 'Cache_Enabler', 'clear_complete_cache' ) ) {
		Cache_Enabler::clear_complete_cache();
	}
}

/** Event neu, geaendert, freigegeben oder geloescht -> Cache leeren. */
add_action( 'transition_post_status', function ( $new, $old, $post ) {
	if ( $post && 'ewent_event' === $post->post_type && ( 'publish' === $new || 'publish' === $old ) ) {
		ewent_purge_page_cache();
	}
}, 10, 3 );
add_action( 'before_delete_post', function ( $id ) {
	if ( 'ewent_event' === get_post_type( $id ) ) {
		ewent_purge_page_cache();
	}
} );
/** Startseiten-Einstellungen (Banner, Top-Events, Wochentipps, GA-ID) -> Cache leeren. */
foreach ( array( 'ewent_banner_text', 'ewent_banner_link', 'ewent_top', 'ewent_picks', 'ewent_ga_id' ) as $ewent_opt ) {
	add_action( 'update_option_' . $ewent_opt, 'ewent_purge_page_cache' );
}
unset( $ewent_opt );

/* ------------------------------------------------------------------
 * Event-Liste vorwaermen: Der Aufbau der Liste ist der teuerste Teil der
 * Startseite. Damit ihn kein Besucher abwarten muss, baut ihn WordPress
 * stuendlich und kurz nach jeder Aenderung im Hintergrund neu auf.
 * ------------------------------------------------------------------ */

add_action( 'ewent_warm', function () {
	if ( function_exists( 'ewent_occurrences' ) ) {
		ewent_occurrences();
	}
} );

add_action( 'init', function () {
	if ( ! wp_next_scheduled( 'ewent_warm' ) ) {
		wp_schedule_event( time() + 60, 'hourly', 'ewent_warm' );
	}
} );

add_action( 'update_option_ewent_occ_ver', function () {
	if ( ! wp_next_scheduled( 'ewent_warm' ) || wp_next_scheduled( 'ewent_warm' ) > time() + 20 ) {
		wp_schedule_single_event( time() + 10, 'ewent_warm' );
	}
} );
