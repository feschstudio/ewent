<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Pakete bezahlen über WooCommerce (Zahlung: Stripe-Gateway-Plugin).
 * Läuft nur, wenn WooCommerce aktiv ist.
 */

function ewent_shop_active() {
	return class_exists( 'WooCommerce' );
}

/**
 * Schalter „Bezahlpakete“ (Einstellungen). Aus: Startaktion, Ticket-Link und mehrere Tage sind gratis.
 * An: beides braucht Plus. Einträge von vor dem Einschalten behalten, was sie haben.
 */
function ewent_paid_on() {
	return ewent_shop_active() && '1' === get_option( 'ewent_paid_on', '' );
}
/** Welche Pakete gerade verkauft werden. Premium hat einen eigenen Schalter (Newsletter und Social brauchen Reichweite). */
function ewent_packs_on() {
	if ( ! ewent_paid_on() ) {
		return array();
	}
	return '1' === get_option( 'ewent_premium_on', '' ) ? array( 'plus', 'top', 'premium' ) : array( 'plus', 'top' );
}
/** Pakete zum Hervorheben, die für dieses Event noch etwas bringen. */
function ewent_highlight_packs( $id ) {
	$cur = ewent_pack_rank( (string) ( get_post_meta( $id, '_ew_tier', true ) ?: 'free' ) );
	$all = '1' === get_option( 'ewent_premium_on', '' ) ? array( 'top', 'premium' ) : array( 'top' );
	return array_values( array_filter( $all, function ( $k ) use ( $cur ) {
		return ewent_pack_rank( $k ) > $cur;
	} ) );
}
add_filter( 'ewent_start_promo', function ( $v ) {
	return $v && ! ewent_paid_on();
}, 5 );
function ewent_paid_mark() {
	if ( '1' === get_option( 'ewent_paid_on', '' ) && ! get_option( 'ewent_paid_since' ) ) {
		update_option( 'ewent_paid_since', time(), false );
	}
	if ( function_exists( 'ewent_purge_page_cache' ) ) {
		ewent_purge_page_cache();
	}
}
add_action( 'add_option_ewent_paid_on', 'ewent_paid_mark' );
add_action( 'update_option_ewent_paid_on', 'ewent_paid_mark' );
add_action( 'add_option_ewent_premium_on', 'ewent_paid_mark' );
add_action( 'update_option_ewent_premium_on', 'ewent_paid_mark' );

/** Darf dieses Event Ticket-Link und mehrere Tage haben? */
function ewent_extras_ok( $id ) {
	return apply_filters( 'ewent_start_promo', true )
		|| 'free' !== ( get_post_meta( $id, '_ew_tier', true ) ?: 'free' )
		|| get_post_meta( $id, '_ew_await', true )
		// Von uns eingetragen und vom Veranstalter übernommen: Ticket-Link und Termine, die schon da sind, bleiben.
		|| ( get_post_meta( $id, '_ew_from_us', true ) && ( get_post_meta( $id, '_ew_link', true ) || count( ewent_get_dates( $id ) ) > 1 ) )
		|| (int) strtotime( get_gmt_from_date( get_post( $id )->post_date ) . ' UTC' ) < (int) get_option( 'ewent_paid_since', 0 );
}

/** Einmal-Link zur Kasse für ein Event, 24 Stunden gültig. Meldet niemanden im Konto an. */
function ewent_pay_url( $id, $pack ) {
	$t = wp_generate_password( 40, false, false );
	set_transient( 'ewent_pay_' . hash( 'sha256', $t ), array( (int) $id, $pack ), DAY_IN_SECONDS );
	return add_query_arg( 'ewent_pay', $t, ewent_account_url() );
}

function ewent_to_checkout( $id, $pack ) {
	$map = ewent_ensure_products();
	if ( function_exists( 'wc_load_cart' ) ) {
		wc_load_cart();
	}
	WC()->cart->empty_cart();
	WC()->cart->add_to_cart( (int) $map[ $pack ], 1, 0, array(), array( 'ewent_event' => (int) $id ) );
	wp_safe_redirect( wc_get_checkout_url() );
	exit;
}

function ewent_pack_buyable( $id, $pack ) {
	return 'ewent_event' === get_post_type( $id ) && in_array( $pack, ewent_packs_on(), true )
		&& ewent_pack_rank( $pack ) > ewent_pack_rank( (string) ( get_post_meta( $id, '_ew_tier', true ) ?: 'free' ) );
}

/** Letzter Termin noch nicht vorbei? */
function ewent_event_upcoming( $id ) {
	$d = ewent_get_dates( $id );
	return $d && end( $d )[0] >= wp_date( 'Y-m-d' );
}

add_action( 'template_redirect', function () {
	if ( ! get_query_var( 'ewent_konto' ) || ! ewent_shop_active() ) {
		return;
	}
	// Link aus dem Formular oder der Mail
	if ( ! empty( $_GET['ewent_pay'] ) ) {
		$p = get_transient( 'ewent_pay_' . hash( 'sha256', sanitize_text_field( wp_unslash( $_GET['ewent_pay'] ) ) ) );
		if ( is_array( $p ) && ewent_pack_buyable( $p[0], $p[1] ) ) {
			ewent_to_checkout( $p[0], $p[1] );
		}
		wp_safe_redirect( add_query_arg( 'msg', 'payexpired', ewent_account_url() ) );
		exit;
	}
	// Seite „Event hervorheben“: ohne Anmeldung, nur Top und Premium für öffentliche, kommende Events
	if ( ! empty( $_POST['ewent_hl'] ) && ! empty( $_GET['hervorheben'] ) ) {
		$id   = (int) $_GET['hervorheben'];
		$pack = sanitize_key( $_POST['ewent_hl'] );
		if ( in_array( $pack, array( 'top', 'premium' ), true ) && 'publish' === get_post_status( $id ) && ewent_event_upcoming( $id ) && ewent_pack_buyable( $id, $pack ) ) {
			ewent_to_checkout( $id, $pack );
		}
		wp_safe_redirect( add_query_arg( 'msg', 'nopack', ewent_account_url() ) );
		exit;
	}
	// Offene Zahlung im Konto: doch gratis veröffentlichen
	if ( ! empty( $_GET['ewent_free'] ) ) {
		$id = (int) $_GET['ewent_free'];
		if ( ! ewent_owns( $id, ewent_session_mail() ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ?? '' ) ), 'ewent_free_' . $id ) || ! get_post_meta( $id, '_ew_await', true ) ) {
			wp_safe_redirect( add_query_arg( 'msg', 'denied', ewent_account_url() ) );
			exit;
		}
		ewent_set_dates( $id, array_slice( ewent_get_dates( $id ), 0, 1 ) );
		update_post_meta( $id, '_ew_link', '' );
		delete_post_meta( $id, '_ew_await' );
		if ( get_post_meta( $id, '_ew_auto', true ) ) {
			wp_update_post( array( 'ID' => $id, 'post_status' => 'publish' ) );
		}
		wp_safe_redirect( add_query_arg( array( 'msg' => 'saved', 'e' => $id ), ewent_account_url() ) );
		exit;
	}
}, 5 );

/** Pflichttext auf dem Bestell-Knopf (Button-Lösung). */
add_filter( 'woocommerce_order_button_text', function () {
	return 'Zahlungspflichtig bestellen';
} );
// Die Kasse ist ein Block, dort greift der Filter oben nicht.
add_filter( 'render_block_data', function ( $b ) {
	if ( 'woocommerce/checkout-actions-block' === ( $b['blockName'] ?? '' ) ) {
		$b['attrs']['placeOrderButtonLabel'] = 'Zahlungspflichtig bestellen';
		$b['attrs']['showReturnToCart']      = false;
	}
	return $b;
} );

// Firmenname an der Kasse: die meisten Veranstalter brauchen die Rechnung auf den Betrieb oder Verein.
add_filter( 'pre_option_woocommerce_checkout_company_field', function () {
	return 'optional';
} );

/** Es gibt keinen Shop zum Stöbern: Shop, Produktseiten, leerer Warenkorb und „Mein Konto“ führen dorthin, wo es weitergeht. */
add_action( 'template_redirect', function () {
	if ( ! ewent_shop_active() || is_admin() ) {
		return;
	}
	if ( is_shop() || is_product() || is_product_taxonomy() || ( is_cart() && WC()->cart && WC()->cart->is_empty() ) ) {
		wp_safe_redirect( home_url( '/#pakete' ) );
		exit;
	}
	if ( is_account_page() && ! is_wc_endpoint_url() && ! is_user_logged_in() ) {
		wp_safe_redirect( ewent_account_url() );
		exit;
	}
} );

function ewent_pack_prices() {
	return array( 'free' => 0, 'plus' => 19, 'top' => 49, 'premium' => 89 );
}

function ewent_pack_rank( $t ) {
	$i = array_search( $t, array( 'free', 'plus', 'top', 'premium' ), true );
	return false === $i ? 0 : $i;
}

/** Legt die drei Paket-Produkte an (einmalig, versteckt im Shop). */
function ewent_ensure_products() {
	if ( ! ewent_shop_active() ) {
		return array();
	}
	$map = get_option( 'ewent_pack_products', array() );
	if ( ! is_array( $map ) ) {
		$map = array();
	}
	$names = array( 'plus' => 'Plus', 'top' => 'Top', 'premium' => 'Premium' );
	$price = ewent_pack_prices();
	foreach ( $names as $key => $name ) {
		if ( ! empty( $map[ $key ] ) && wc_get_product( $map[ $key ] ) ) {
			continue;
		}
		$p = new WC_Product_Simple();
		$p->set_name( 'ewent. Paket ' . $name );
		$p->set_status( 'publish' );
		$p->set_catalog_visibility( 'hidden' );
		$p->set_virtual( true );
		$p->set_sold_individually( true );
		$p->set_tax_status( 'taxable' );
		$p->set_regular_price( (string) $price[ $key ] );
		$p->set_sku( 'ewent-' . $key );
		$p->update_meta_data( '_ewent_pack', $key );
		$map[ $key ] = $p->save();
	}
	update_option( 'ewent_pack_products', $map );
	return $map;
}

add_action( 'admin_init', function () {
	if ( ewent_shop_active() && ! get_option( 'ewent_pack_products' ) ) {
		ewent_ensure_products();
	}
} );

/* ---------- Kaufen aus /konto/ ---------- */

add_action( 'template_redirect', function () {
	if ( ! ewent_paid_on() || ! get_query_var( 'ewent_konto' ) || empty( $_GET['ewent_buy'] ) ) {
		return;
	}
	$pack = sanitize_key( $_GET['ewent_buy'] );
	$id   = (int) ( $_GET['event'] ?? 0 );
	$mail = ewent_session_mail();
	if ( ! $mail || ! ewent_owns( $id, $mail ) || ! ewent_pack_buyable( $id, $pack )
		|| ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( $_GET['_wpnonce'], 'ewent_buy_' . $id ) ) {
		wp_safe_redirect( add_query_arg( 'msg', 'denied', ewent_account_url() ) );
		exit;
	}
	ewent_to_checkout( $id, $pack );
} );

/* ---------- Preis bei Upgrade: Differenz zum bisherigen Paket ---------- */

add_action( 'woocommerce_before_calculate_totals', function ( $cart ) {
	if ( is_admin() && ! defined( 'DOING_AJAX' ) ) {
		return;
	}
	$price = ewent_pack_prices();
	foreach ( $cart->get_cart() as $item ) {
		if ( empty( $item['ewent_event'] ) ) {
			continue;
		}
		$pack = (string) $item['data']->get_meta( '_ewent_pack' );
		$cur  = (string) ( get_post_meta( (int) $item['ewent_event'], '_ew_tier', true ) ?: 'free' );
		if ( isset( $price[ $pack ] ) ) {
			$item['data']->set_price( max( 0, $price[ $pack ] - ( $price[ $cur ] ?? 0 ) ) );
		}
	}
}, 20 );

add_filter( 'woocommerce_get_item_data', function ( $data, $item ) {
	if ( ! empty( $item['ewent_event'] ) ) {
		$data[] = array( 'key' => 'Event', 'value' => get_the_title( (int) $item['ewent_event'] ) );
	}
	return $data;
}, 10, 2 );

add_action( 'woocommerce_checkout_create_order_line_item', function ( $item, $key, $values ) {
	if ( ! empty( $values['ewent_event'] ) ) {
		$item->add_meta_data( 'Event', get_the_title( (int) $values['ewent_event'] ) );
		$item->add_meta_data( '_ewent_event', (int) $values['ewent_event'] );
		$item->add_meta_data( '_ewent_pack', (string) $values['data']->get_meta( '_ewent_pack' ) );
	}
}, 10, 3 );

/* ---------- Bezahlt: Paket am Event setzen ---------- */

function ewent_apply_order( $order_id ) {
	$order = wc_get_order( $order_id );
	if ( ! $order || $order->get_meta( '_ewent_applied' ) ) {
		return;
	}
	$did = false;
	foreach ( $order->get_items() as $it ) {
		$eid  = (int) $it->get_meta( '_ewent_event' );
		$pack = (string) $it->get_meta( '_ewent_pack' );
		if ( ! $eid || ! in_array( $pack, array( 'plus', 'top', 'premium' ), true ) ) {
			continue;
		}
		$cur = (string) ( get_post_meta( $eid, '_ew_tier', true ) ?: 'free' );
		if ( ewent_pack_rank( $pack ) > ewent_pack_rank( $cur ) ) {
			$order->update_meta_data( '_ewent_prev_' . $eid, $cur );
			update_post_meta( $eid, '_ew_tier', $pack );
		}
		update_post_meta( $eid, '_ew_paid_order', $order_id );
		// Hat das Event auf die Zahlung gewartet, geht es jetzt online (sofern es die Prüfung beim Eintragen bestanden hat).
		if ( get_post_meta( $eid, '_ew_await', true ) ) {
			delete_post_meta( $eid, '_ew_await' );
			if ( get_post_meta( $eid, '_ew_auto', true ) && 'pending' === get_post_status( $eid ) ) {
				wp_update_post( array( 'ID' => $eid, 'post_status' => 'publish' ) );
			}
		}
		if ( function_exists( 'ewent_purge_page_cache' ) ) {
			ewent_purge_page_cache();
		}
		$did = true;
		wp_mail(
			ewent_notify_email(),
			'Paket gebucht: ' . ucfirst( $pack ) . ' für ' . get_the_title( $eid ),
			"Bestellung #{$order_id}: Paket " . ucfirst( $pack ) . " für „" . get_the_title( $eid ) . "“.\n" . ( 'premium' === $pack ? "\nPremium: bitte beim Veranstalter melden und den Social-Post abstimmen.\n" : '' ) . ( 'publish' === get_post_status( $eid ) ? '' : "\nNoch nicht online: Bitte prüfen und freigeben, es ist schon bezahlt.\n" ) . "\n" . ewent_order_intern( $order ) . "\nEvent: " . admin_url( 'post.php?post=' . $eid . '&action=edit' )
		);
	}
	if ( $did ) {
		$order->update_meta_data( '_ewent_applied', 1 );
		$order->save();
	}
}
add_action( 'woocommerce_payment_complete', 'ewent_apply_order' );
add_action( 'woocommerce_order_status_processing', 'ewent_apply_order' );
add_action( 'woocommerce_order_status_completed', 'ewent_apply_order' );

/** Storniert/zurückerstattet: Paket wieder entfernen. */
function ewent_revert_order( $order_id ) {
	$order = wc_get_order( $order_id );
	if ( ! $order || ! $order->get_meta( '_ewent_applied' ) ) {
		return;
	}
	foreach ( $order->get_items() as $it ) {
		$eid = (int) $it->get_meta( '_ewent_event' );
		if ( $eid && (int) get_post_meta( $eid, '_ew_paid_order', true ) === (int) $order_id ) {
			// Zurück auf das Paket davor (z. B. Plus, wenn nur das Upgrade auf Top erstattet wird).
			update_post_meta( $eid, '_ew_tier', (string) ( $order->get_meta( '_ewent_prev_' . $eid ) ?: 'free' ) );
			delete_post_meta( $eid, '_ew_paid_order' );
			// Ohne Paket keine mehreren Tage und kein Ticket-Button: zurück in die Warteschleife statt still weiterlaufen.
			if ( ! ewent_extras_ok( $eid ) && ( get_post_meta( $eid, '_ew_link', true ) || count( ewent_get_dates( $eid ) ) > 1 ) ) {
				update_post_meta( $eid, '_ew_await', 'plus' );
				wp_update_post( array( 'ID' => $eid, 'post_status' => 'pending' ) );
			}
			if ( function_exists( 'ewent_purge_page_cache' ) ) {
				ewent_purge_page_cache();
			}
		}
	}
	$order->delete_meta_data( '_ewent_applied' );
	$order->save();
}
add_action( 'woocommerce_order_status_refunded', 'ewent_revert_order' );
add_action( 'woocommerce_order_status_cancelled', 'ewent_revert_order' );
