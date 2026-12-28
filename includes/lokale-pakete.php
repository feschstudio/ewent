<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Pakete für Lokale: Plus (Titelbild, Speisekarte, Reservieren) und Top (dazu Platz oben als Anzeige).
 * Gezahlt wird einmal für den Zeitraum, nichts verlängert sich von selbst. Wer vor dem Ende nochmal bucht, hängt den Zeitraum an.
 */
function ewent_lok_packs() {
	return array(
		'lplus' => array( 'name' => 'Plus', 'price' => 49, 'plus' => '+1 year', 'zeit' => '1 Jahr', 'meta' => '_el_plus', 'li' => array( 'Dein Titelbild', 'Link zur Speisekarte', 'Reservieren-Button, online oder per Mail' ) ),
		'ltop'  => array( 'name' => 'Top', 'price' => 19, 'plus' => '+1 month', 'zeit' => '1 Monat', 'meta' => '_el_paid', 'li' => array( 'Alles aus Plus', 'Ganz oben in der Liste, wenn du offen hast' ) ),
	);
}

/** Datum um einen Zeitraum verschieben, z. B. „+1 year“ oder „-7 days“. */
function ewent_lok_plus( $d, $um ) {
	return ( new DateTime( $d . ' 12:00', new DateTimeZone( 'UTC' ) ) )->modify( $um )->format( 'Y-m-d' );
}

/** Eigener Schalter, unabhängig von den Event-Paketen. */
function ewent_lok_paid_on() {
	return ewent_shop_active() && ewent_lok_public() && '1' === get_option( 'ewent_lok_paid_on', '' );
}

/** Titelbild, Speisekarte und Reservieren: mit Plus oder Top. */
function ewent_lok_extras( $id ) {
	$t = wp_date( 'Y-m-d' );
	return (string) get_post_meta( $id, '_el_plus', true ) >= $t || (string) get_post_meta( $id, '_el_paid', true ) >= $t;
}

function ewent_lok_pack_url( $id ) {
	return add_query_arg( 'lokalpakete', (int) $id, ewent_account_url() );
}

function ewent_lok_pack_product( $pack ) {
	$map = get_option( 'ewent_lok_pack_products', array() );
	$map = is_array( $map ) ? $map : array();
	$pk  = ewent_lok_packs()[ $pack ];
	if ( empty( $map[ $pack ] ) || ! wc_get_product( $map[ $pack ] ) ) {
		$p = new WC_Product_Simple();
		$p->set_name( 'ewent. ' . $pk['name'] . ' für Lokale, ' . $pk['zeit'] );
		$p->set_status( 'publish' );
		$p->set_catalog_visibility( 'hidden' );
		$p->set_virtual( true );
		$p->set_sold_individually( true );
		$p->set_tax_status( 'taxable' );
		$p->set_regular_price( (string) $pk['price'] );
		$p->set_sku( 'ewent-lokal-' . strtolower( $pk['name'] ) );
		$p->update_meta_data( '_ewent_pack', $pack );
		$map[ $pack ] = $p->save();
		update_option( 'ewent_lok_pack_products', $map );
	}
	return (int) $map[ $pack ];
}

add_action( 'admin_init', function () {
	register_setting( 'ewent_settings', 'ewent_lok_paid_on', array(
		'type'              => 'string',
		'sanitize_callback' => function ( $v ) {
			return $v ? '1' : '';
		},
		'default'           => '',
	) );
} );
foreach ( array( 'add_option_ewent_lok_paid_on', 'update_option_ewent_lok_paid_on' ) as $ewent_h ) {
	add_action( $ewent_h, function () {
		if ( function_exists( 'ewent_purge_page_cache' ) ) {
			ewent_purge_page_cache();
		}
	} );
}

/* ---------- Kaufen ---------- */

add_action( 'template_redirect', function () {
	if ( ! get_query_var( 'ewent_konto' ) || empty( $_POST['ewent_lpack'] ) || empty( $_GET['lokalpakete'] ) ) {
		return;
	}
	$id   = (int) $_GET['lokalpakete'];
	$pack = sanitize_key( $_POST['ewent_lpack'] );
	if ( ! ewent_lok_paid_on() || ! isset( ewent_lok_packs()[ $pack ] ) || 'ewent_lokal' !== get_post_type( $id ) || 'publish' !== get_post_status( $id ) ) {
		wp_safe_redirect( ewent_account_url() );
		exit;
	}
	if ( function_exists( 'wc_load_cart' ) ) {
		wc_load_cart();
	}
	WC()->cart->empty_cart();
	WC()->cart->add_to_cart( ewent_lok_pack_product( $pack ), 1, 0, array(), array( 'ewent_lokal' => $id ) );
	wp_safe_redirect( wc_get_checkout_url() );
	exit;
}, 5 );

/** Der Preis kommt immer aus der Liste oben, auch wenn das Produkt im Shop geändert wurde. */
add_action( 'woocommerce_before_calculate_totals', function ( $cart ) {
	foreach ( $cart->get_cart() as $item ) {
		$pk = ewent_lok_packs()[ (string) $item['data']->get_meta( '_ewent_pack' ) ] ?? null;
		if ( ! empty( $item['ewent_lokal'] ) && $pk ) {
			$item['data']->set_price( $pk['price'] );
		}
	}
}, 20 );

add_filter( 'woocommerce_get_item_data', function ( $data, $item ) {
	if ( ! empty( $item['ewent_lokal'] ) ) {
		$data[] = array( 'key' => 'Lokal', 'value' => get_the_title( (int) $item['ewent_lokal'] ) );
		$data[] = array( 'key' => 'Verlängerung', 'value' => 'keine, endet von selbst' );
	}
	return $data;
}, 10, 2 );

add_action( 'woocommerce_checkout_create_order_line_item', function ( $item, $key, $values ) {
	if ( ! empty( $values['ewent_lokal'] ) ) {
		$item->add_meta_data( 'Lokal', get_the_title( (int) $values['ewent_lokal'] ) );
		$item->add_meta_data( '_ewent_lokal', (int) $values['ewent_lokal'] );
		$item->add_meta_data( '_ewent_pack', (string) $values['data']->get_meta( '_ewent_pack' ) );
	}
}, 10, 3 );

/* ---------- Bezahlt, erstattet, läuft ab ---------- */

function ewent_lok_apply_order( $order_id ) {
	$order = wc_get_order( $order_id );
	if ( ! $order || $order->get_meta( '_ewent_lapplied' ) ) {
		return;
	}
	$did = false;
	foreach ( $order->get_items() as $it ) {
		$id   = (int) $it->get_meta( '_ewent_lokal' );
		$pack = (string) $it->get_meta( '_ewent_pack' );
		$pk   = ewent_lok_packs()[ $pack ] ?? null;
		if ( ! $id || ! $pk || 'ewent_lokal' !== get_post_type( $id ) ) {
			continue;
		}
		$old  = (string) get_post_meta( $id, $pk['meta'], true );
		$from = max( $old, wp_date( 'Y-m-d' ) );
		$bis  = ewent_lok_plus( $from, $pk['plus'] );
		update_post_meta( $id, $pk['meta'], $bis );
		$it->add_meta_data( 'Aktiv bis', ewent_lok_de( $bis ), true );
		$it->add_meta_data( '_ewent_tage', (int) round( ( strtotime( $bis . ' UTC' ) - strtotime( $from . ' UTC' ) ) / DAY_IN_SECONDS ), true );
		$it->save();
		$did = true;
		ewent_lok_flush();
		wp_schedule_single_event( strtotime( ewent_lok_plus( $bis, '-7 days' ) . ' 09:00 UTC' ), 'ewent_lok_ablauf', array( $id, $pack, $bis ) );
		$name = html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' );
		// Der Link geht nur an die hinterlegte Adresse, nicht an die von der Kasse: kaufen kann jeder, ändern nur das Lokal.
		$mail = (string) get_post_meta( $id, '_el_mail', true );
		if ( is_email( $mail ) ) {
			ewent_mail( $mail, $pk['name'] . ' für ' . $name . ' ist aktiv', $pk['name'] . ' ist aktiv', "Hallo,\n\n{$pk['name']} für „{$name}“ ist bis " . ewent_lok_de( $bis ) . " aktiv.\n\nTitelbild, Speisekarte und Reservierung trägst du hier ein (Link gilt 30 Tage):\n" . ewent_lok_link( $id, 30 ) . "\n\nEs verlängert sich nichts von selbst.", 'Jetzt eintragen' );
		}
		wp_mail( ewent_notify_email(), 'Paket gebucht: ' . $pk['name'] . ' für ' . $name, "Bestellung #{$order_id}: {$pk['name']} für „{$name}“, aktiv bis " . ewent_lok_de( $bis ) . ".\n" . ( is_email( $mail ) ? '' : "\nKeine E-Mail hinterlegt: Bitte dem Lokal den Link zum Bearbeiten schicken (" . $order->get_billing_email() . ").\n" ) . "\n" . ewent_order_intern( $order ) . "\nLokal: " . admin_url( 'post.php?post=' . $id . '&action=edit' ) );
	}
	if ( $did ) {
		$order->update_meta_data( '_ewent_lapplied', 1 );
		$order->save();
	}
}
foreach ( array( 'woocommerce_payment_complete', 'woocommerce_order_status_processing', 'woocommerce_order_status_completed' ) as $ewent_h ) {
	add_action( $ewent_h, 'ewent_lok_apply_order' );
}

/** Storniert oder erstattet: genau die Tage dieser Bestellung wieder abziehen. */
function ewent_lok_revert_order( $order_id ) {
	$order = wc_get_order( $order_id );
	if ( ! $order || ! $order->get_meta( '_ewent_lapplied' ) ) {
		return;
	}
	foreach ( $order->get_items() as $it ) {
		$id  = (int) $it->get_meta( '_ewent_lokal' );
		$pk  = ewent_lok_packs()[ (string) $it->get_meta( '_ewent_pack' ) ] ?? null;
		$bis = $pk && $id ? (string) get_post_meta( $id, $pk['meta'], true ) : '';
		if ( $bis ) {
			$neu = ewent_lok_plus( $bis, '-' . (int) $it->get_meta( '_ewent_tage' ) . ' days' );
			// Bleibt nichts übrig, endet das Paket sofort und nicht erst heute um Mitternacht.
			update_post_meta( $id, $pk['meta'], $neu > wp_date( 'Y-m-d' ) ? $neu : '' );
			ewent_lok_flush();
		}
	}
	$order->delete_meta_data( '_ewent_lapplied' );
	$order->save();
}
add_action( 'woocommerce_order_status_refunded', 'ewent_lok_revert_order' );
add_action( 'woocommerce_order_status_cancelled', 'ewent_lok_revert_order' );

/** Eine Woche vor dem Ende eine Mail, sofern nicht schon verlängert wurde. */
add_action( 'ewent_lok_ablauf', function ( $id, $pack, $bis ) {
	$pk   = ewent_lok_packs()[ $pack ] ?? null;
	$mail = (string) get_post_meta( $id, '_el_mail', true );
	if ( ! $pk || ! ewent_lok_paid_on() || 'publish' !== get_post_status( $id ) || get_post_meta( $id, $pk['meta'], true ) !== $bis || ! is_email( $mail ) ) {
		return;
	}
	$name = html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' );
	ewent_mail( $mail, $pk['name'] . ' für ' . $name . ' endet am ' . ewent_lok_de( $bis ), $pk['name'] . ' endet bald', "Hallo,\n\n{$pk['name']} für „{$name}“ endet am " . ewent_lok_de( $bis ) . ". Dein Eintrag bleibt danach gratis bestehen.\n\nMöchtest du verlängern?\n" . ewent_lok_pack_url( $id ), 'Verlängern' );
}, 10, 3 );

/** AGB: Absatz zu den Lokal-Paketen, sobald sie verkauft werden. */
add_filter( 'the_content', function ( $c ) {
	if ( ! is_page( 'agb' ) || ! ewent_lok_paid_on() ) {
		return $c;
	}
	$p = ewent_lok_packs();
	return $c . '<h2>Pakete für Lokale</h2><p>Plus kostet € ' . (int) $p['lplus']['price'] . ' für 1 Jahr (Titelbild, Speisekarte, Reservieren-Button), Top € ' . (int) $p['ltop']['price'] . ' für 1 Monat (alles aus Plus, dazu die Platzierung oben in der Liste, als Anzeige gekennzeichnet). Oben stehen höchstens drei geöffnete Lokale gleichzeitig, bei mehr Buchungen wechseln sie täglich. Alle Preise inkl. 20 % USt. Die Pakete enden nach dem gebuchten Zeitraum von selbst.</p>';
}, 12 );
