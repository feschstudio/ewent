<?php
/**
 * Ladegeschwindigkeit: WooCommerce-Dateien nur auf Shop-Seiten, keine Emoji-Skripte,
 * Komprimierung und langes Caching für statische Dateien (.htaccess-Block).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Eigene http://-Links auf https:// umstellen. Der stündliche Hintergrund-Aufbau läuft ohne HTTPS und speichert sonst http://-Bildlinks, die jedes Bild umleiten. */
function ewent_https_url( $url ) {
	if ( ! is_string( $url ) || 0 !== strpos( $url, 'http://' ) ) {
		return $url;
	}
	$host = wp_parse_url( home_url(), PHP_URL_HOST );
	$uh   = wp_parse_url( $url, PHP_URL_HOST );
	$bare = function ( $h ) {
		return preg_replace( '/^www\./', '', strtolower( (string) $h ) );
	};
	return $bare( $host ) === $bare( $uh ) ? 'https://' . substr( $url, 7 ) : $url;
}

/*
 * Bilder als WebP: Neue Uploads bekommen ihre verkleinerten Versionen als WebP
 * (deutlich kleiner als PNG/JPG), sofern der Server WebP kann. Das Original bleibt.
 */
add_filter( 'image_editor_output_format', function ( $formats ) {
	if ( function_exists( 'wp_image_editor_supports' ) && wp_image_editor_supports( array( 'mime_type' => 'image/webp' ) ) ) {
		$formats['image/jpeg'] = 'image/webp';
		$formats['image/png']  = 'image/webp';
	}
	return $formats;
} );

/** Bestehende Event-Bilder neu verkleinern (in Portionen, damit nichts abbricht). */
function ewent_images_pending() {
	global $wpdb;
	$ids = $wpdb->get_col( "SELECT DISTINCT pm.meta_value FROM {$wpdb->postmeta} pm INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id WHERE pm.meta_key = '_thumbnail_id' AND p.post_type = 'ewent_event'" );
	$done = get_option( 'ewent_webp_done', array() );
	$done = is_array( $done ) ? $done : array();
	return array_values( array_diff( array_map( 'intval', $ids ), array_map( 'intval', $done ) ) );
}

add_action( 'admin_post_ewent_regen_images', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Keine Berechtigung.' );
	}
	check_admin_referer( 'ewent_regen_images' );
	require_once ABSPATH . 'wp-admin/includes/image.php';
	wp_raise_memory_limit( 'image' );
	$todo = array_slice( ewent_images_pending(), 0, 8 );
	$done = get_option( 'ewent_webp_done', array() );
	$done = is_array( $done ) ? $done : array();
	foreach ( $todo as $id ) {
		$file = get_attached_file( $id );
		if ( $file && file_exists( $file ) ) {
			$meta = wp_generate_attachment_metadata( $id, $file );
			if ( $meta && ! is_wp_error( $meta ) ) {
				wp_update_attachment_metadata( $id, $meta );
			}
		}
		$done[] = (int) $id;
	}
	update_option( 'ewent_webp_done', array_values( array_unique( $done ) ), false );
	update_option( 'ewent_occ_ver', (int) get_option( 'ewent_occ_ver', 1 ) + 1 );
	ewent_purge_page_cache();
	wp_safe_redirect( admin_url( 'edit.php?post_type=ewent_event&page=ewent-settings&regen=' . count( ewent_images_pending() ) ) );
	exit;
} );

/** Teil der Einstellungsseite: Bilder optimieren. */
function ewent_speed_settings_tools() {
	$webp = function_exists( 'wp_image_editor_supports' ) && wp_image_editor_supports( array( 'mime_type' => 'image/webp' ) );
	$left = count( ewent_images_pending() );
	?>
	<hr>
	<h2>Bilder optimieren</h2>
	<?php if ( isset( $_GET['regen'] ) ) : ?>
		<div class="notice notice-success inline"><p><?php echo esc_html( 0 === (int) $_GET['regen'] ? 'Fertig, alle Event-Bilder sind neu verkleinert.' : 'Portion erledigt. Noch ' . (int) $_GET['regen'] . ' Bilder offen, bitte nochmal klicken.' ); ?></p></div>
	<?php endif; ?>
	<?php if ( ! $webp ) : ?>
		<p>Der Server kann kein WebP erzeugen. Bilder bleiben JPG/PNG.</p>
	<?php else : ?>
		<p>Neue Bilder werden automatisch als WebP verkleinert. Bestehende Event-Bilder: noch <?php echo (int) $left; ?> offen. Pro Klick werden 8 Bilder neu berechnet.</p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="ewent_regen_images">
			<?php wp_nonce_field( 'ewent_regen_images' ); ?>
			<?php submit_button( 'Event-Bilder optimieren', 'secondary', 'submit', true, $left ? array() : array( 'disabled' => 'disabled' ) ); ?>
		</form>
	<?php endif; ?>
	<?php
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
/** Startseiten-Einstellungen (Banner, Top-Events, Wochentipps, GA-ID, Newsletter) -> Cache leeren. */
foreach ( array( 'ewent_banner_text', 'ewent_banner_link', 'ewent_ig', 'ewent_fb', 'ewent_top', 'ewent_picks', 'ewent_ga_id', 'ewent_newsletter_on', 'ewent_brevo_key', 'ewent_brevo_list', 'ewent_brevo_doi_tpl' ) as $ewent_opt ) {
	add_action( 'update_option_' . $ewent_opt, 'ewent_purge_page_cache' );
	add_action( 'add_option_' . $ewent_opt, 'ewent_purge_page_cache' );
	add_action( 'delete_option_' . $ewent_opt, 'ewent_purge_page_cache' );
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

/** Hochgeladene Bilder nicht größer als nötig: Originale über 1600 px werden verkleinert, JPEG-Qualität 82. */
add_filter( 'big_image_size_threshold', function () {
	return 1600;
} );
add_filter( 'jpeg_quality', function () {
	return 82;
} );
add_filter( 'wp_editor_set_quality', function () {
	return 82;
} );
