<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Alle Mails an Veranstalter, Wirte und Käufer im ewent.-Look (Marke „Donau“).
 * Schrift wie in den Brevo-Mails nur Helvetica/Arial, Bilder nur vom eigenen Server.
 */
const EWENT_MAIL_FONT = 'font-family:Helvetica,Arial,sans-serif;';

function ewent_mail_kopf( $titel ) {
	$b = esc_url( EWENT_URL . 'themes/ewent-theme/assets/mail/ewent-logo-donau-hell.png' );
	return '<!DOCTYPE html><html lang="de"><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>' . esc_html( $titel ) . '</title></head>'
		. '<body style="margin:0;padding:0;background:#EAF0FF;' . EWENT_MAIL_FONT . '"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#EAF0FF"><tr><td align="center" style="padding:24px 12px">'
		. '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:560px">'
		. '<tr><td bgcolor="#1B39E0" style="padding:28px 28px 30px;background:#1B39E0;border-radius:24px 24px 0 0"><a href="' . esc_url( home_url( '/' ) ) . '" style="text-decoration:none;color:#EAF0FF"><img src="' . $b . '" width="101" height="30" alt="ewent." style="display:block;border:0;color:#EAF0FF;font-size:24px"></a>'
		. '<div style="margin:30px 0 0;color:#FFFFFF;font-size:28px;line-height:1.15;font-weight:normal;letter-spacing:-.5px;' . EWENT_MAIL_FONT . '">' . esc_html( $titel ) . '</div></td></tr>'
		. '<tr><td bgcolor="#FFFFFF" style="padding:28px 28px 14px;background:#FFFFFF;border-radius:0 0 24px 24px;color:#0B1457;font-size:16px;line-height:1.5;text-align:left;' . EWENT_MAIL_FONT . '">';
}

function ewent_mail_fuss() {
	$a = 'color:#545C8C;text-decoration:underline';
	return '</td></tr><tr><td style="padding:22px 28px;color:#545C8C;font-size:13px;line-height:1.55;text-align:left;' . EWENT_MAIL_FONT . '">Frage? Antworte einfach auf diese Mail.<br>ewent. by fesch. · Wienerstraße 55/3, 3511 Furth bei Göttweig<br><a style="' . $a . '" href="' . esc_url( home_url( '/' ) ) . '">ewent.at</a> · <a style="' . $a . '" href="' . esc_url( home_url( '/impressum/' ) ) . '">Impressum</a> · <a style="' . $a . '" href="' . esc_url( home_url( '/datenschutz/' ) ) . '">Datenschutz</a></td></tr></table></td></tr></table></body></html>';
}

function ewent_mail_p( $html ) {
	return '<p style="margin:0 0 16px;color:#0B1457;font-size:16px;line-height:1.5;' . EWENT_MAIL_FONT . '">' . $html . '</p>';
}

function ewent_mail_knopf( $url, $text ) {
	return '<table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:6px 0 22px"><tr><td bgcolor="#1B39E0" style="background:#1B39E0;border-radius:999px"><a href="' . esc_url( $url ) . '" style="display:inline-block;padding:16px 28px;color:#FFFFFF;font-size:16px;line-height:1.2;font-weight:bold;text-decoration:none;' . EWENT_MAIL_FONT . '">' . esc_html( $text ) . '</a></td></tr></table>';
}

/**
 * Mail an einen Kunden. $text ist normaler Text mit Leerzeilen zwischen den Absätzen.
 * Der erste Link, der allein in einer Zeile steht, wird zum Knopf. Der Text geht zusätzlich als Nur-Text-Fassung mit.
 */
function ewent_mail( $to, $betreff, $titel, $text, $knopf = 'Öffnen' ) {
	$html = '';
	$da   = false;
	foreach ( preg_split( '/\n{2,}/', trim( $text ) ) as $abs ) {
		$zeilen = array();
		$btn    = '';
		foreach ( explode( "\n", $abs ) as $z ) {
			if ( ! $da && preg_match( '#^https?://\S+$#', trim( $z ) ) ) {
				$btn = ewent_mail_knopf( trim( $z ), $knopf );
				$da  = true;
			} else {
				$zeilen[] = preg_replace( '#<a #', '<a style="color:#1B39E0" ', make_clickable( esc_html( $z ) ) );
			}
		}
		$html .= ( $zeilen ? ewent_mail_p( implode( '<br>', $zeilen ) ) : '' ) . $btn;
	}
	$alt = function ( $m ) use ( $text ) {
		$m->AltBody = $text . "\n\newent. by fesch.\ninfo@ewent.at"; // phpcs:ignore
	};
	add_action( 'phpmailer_init', $alt, 99 );
	$ok = wp_mail( $to, $betreff, ewent_mail_kopf( $titel ) . $html . ewent_mail_fuss(), array( 'Content-Type: text/html; charset=UTF-8' ) );
	remove_action( 'phpmailer_init', $alt, 99 );
	return $ok;
}

/* ---------- Mails vom Shop ---------- */

/** Event oder Lokal hinter einer Bestellung. */
function ewent_order_info( $order ) {
	foreach ( $order->get_items() as $iid => $it ) {
		$m   = function ( $k ) use ( $iid ) { return (string) wc_get_order_item_meta( $iid, $k, true ); };
		$eid = (int) $m( '_ewent_event' );
		$lid = (int) $m( '_ewent_lokal' );
		if ( $eid || $lid ) {
			return array( 'id' => $eid ?: $lid, 'lokal' => ! $eid, 'pack' => $m( '_ewent_pack' ), 'name' => html_entity_decode( get_the_title( $eid ?: $lid ), ENT_QUOTES, 'UTF-8' ), 'bis' => $m( 'Aktiv bis' ), 'paket' => $it->get_name() );
		}
	}
	return array();
}

/** Was mit der Zahlung passiert ist, in ein, zwei Sätzen. Für die Mail und die Danke-Seite. */
function ewent_order_satz( $i ) {
	if ( ! $i ) {
		return 'Deine Zahlung ist angekommen.';
	}
	if ( $i['lokal'] ) {
		$mail = (string) get_post_meta( $i['id'], '_el_mail', true );
		return ( 'ltop' === $i['pack'] ? 'Top' : 'Plus' ) . ' für „' . $i['name'] . '“ ist' . ( $i['bis'] ? ' bis ' . $i['bis'] : '' ) . ' aktiv. ' . ( is_email( $mail ) ? 'Den Link für Titelbild, Speisekarte und Reservierung haben wir an ' . ewent_lok_mask( $mail ) . ' geschickt.' : 'Wir melden uns bei dir wegen Titelbild, Speisekarte und Reservierung.' );
	}
	if ( 'publish' !== get_post_status( $i['id'] ) ) {
		return 'Deine Zahlung ist angekommen. Wir schauen „' . $i['name'] . '“ noch kurz durch, dann geht dein Event online.';
	}
	return '„' . $i['name'] . '“ ist online' . ( 'plus' === $i['pack'] ? '.' : ' und bis zum letzten Tag hervorgehoben.' );
}

function ewent_woo_mail( $art, $order, $titel ) {
	$i   = ewent_order_info( $order );
	$vn  = trim( $order->get_billing_first_name() );
	$eur = function ( $v ) { return '€ ' . number_format( (float) $v, 2, ',', '.' ); };
	$h   = ewent_mail_kopf( $titel ) . ewent_mail_p( esc_html( 'Hallo' . ( $vn ? ' ' . $vn : '' ) . ',' ) );
	$url = $i && 'publish' === get_post_status( $i['id'] ) ? get_permalink( $i['id'] ) : '';
	if ( 'bezahlt' === $art ) {
		$h .= ewent_mail_p( esc_html( 'danke für deine Bestellung! ' . ewent_order_satz( $i ) ) ) . ( $url ? ewent_mail_knopf( $url, $i['lokal'] ? 'Lokal ansehen' : 'Event ansehen' ) : '' );
	} elseif ( 'wartet' === $art ) {
		$h .= ewent_mail_p( 'deine Bestellung ist da, die Zahlung ist noch unterwegs. Sobald sie ankommt, wird dein Paket aktiv und du bekommst die Rechnung.' );
	} elseif ( 'fehler' === $art ) {
		$h .= ewent_mail_p( 'deine Zahlung hat leider nicht geklappt, es wurde nichts abgebucht. Du kannst es gleich nochmal versuchen:' ) . ewent_mail_knopf( $order->get_checkout_payment_url(), 'Nochmal bezahlen' );
	} else {
		$h .= ewent_mail_p( esc_html( 'wir haben dir ' . $eur( $order->get_total_refunded() ) . ' zurückerstattet. Je nach Bank dauert es ein paar Tage, bis du das Geld am Konto siehst.' ) );
	}
	$z  = function ( $l, $r, $fett = false ) {
		$s = 'padding:7px 0;font-size:15px;line-height:1.4;color:#0B1457;vertical-align:top;' . EWENT_MAIL_FONT . ( $fett ? 'font-weight:bold;border-top:1px solid #C9D4F7;padding-top:12px;' : '' );
		return '<tr><td style="' . $s . 'text-align:left">' . esc_html( $l ) . '</td><td style="' . $s . 'text-align:right;white-space:nowrap">' . esc_html( $r ) . '</td></tr>';
	};
	$h .= '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:4px 0 20px"><tr><td bgcolor="#EAF0FF" style="padding:16px 20px;background:#EAF0FF;border-radius:16px"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">';
	$h .= $z( 'Bestellung', $order->get_order_number() );
	foreach ( $order->get_items() as $it ) {
		$h .= $z( $it->get_name() . ( $i ? ', ' . $i['name'] : '' ), $eur( $it->get_total() + $it->get_total_tax() ) );
	}
	$h .= $z( 'Gesamt, inkl. ' . $eur( $order->get_total_tax() ) . ' USt', $eur( $order->get_total() ), true ) . '</table></td></tr></table>';
	if ( 'bezahlt' === $art ) {
		$h .= ewent_mail_p( 'Die Rechnung hängt an dieser Mail.' );
	}
	return $h . ewent_mail_fuss();
}

foreach ( array(
	'customer_processing_order' => array( 'Danke! Deine Rechnung von ewent.', 'Danke, alles bezahlt' ),
	'customer_on_hold_order'    => array( 'Deine Bestellung bei ewent.', 'Deine Zahlung ist unterwegs' ),
	'customer_failed_order'     => array( 'Deine Zahlung bei ewent. hat nicht geklappt', 'Das hat nicht geklappt' ),
	'customer_refunded_order'   => array( 'Dein Geld kommt zurück', 'Dein Geld kommt zurück' ),
) as $ewent_k => $ewent_t ) {
	add_filter( 'woocommerce_email_subject_' . $ewent_k, function () use ( $ewent_t ) { return $ewent_t[0]; } );
	add_filter( 'woocommerce_email_heading_' . $ewent_k, function () use ( $ewent_t ) { return $ewent_t[1]; } );
}
// „Deine Bestellung ist unterwegs“ passt nicht, bei uns wird nichts verschickt.
add_filter( 'woocommerce_email_enabled_customer_completed_order', '__return_false' );

add_filter( 'woocommerce_thankyou_order_received_text', function ( $t, $order ) {
	if ( ! $order ) {
		return $t;
	}
	return esc_html( $order->is_paid() ? ewent_order_satz( ewent_order_info( $order ) ) . ' Die Rechnung kommt per Mail.' : 'Deine Bestellung ist da. Sobald die Zahlung ankommt, wird dein Paket aktiv.' );
}, 10, 2 );

/** Dateiname vom Anhang: Rechnung-EW-0001.pdf statt invoice-… */
add_filter( 'wpo_wcpdf_filename', function ( $n ) {
	return preg_replace( '/^invoices?-/', 'Rechnung-', (string) $n );
} );

/** Eine Buchung = eine Mail an ewent.: Die Standard-Mail „Neue Bestellung“ von WooCommerce entfällt, die Eckdaten stehen in „Paket gebucht“. */
add_filter( 'woocommerce_email_enabled_new_order', '__return_false' );
function ewent_mail_intern( $order, $was, $wofuer, $todo, $url ) {
	return ewent_mail(
		ewent_notify_email(),
		'Paket gebucht: ' . $was,
		'Paket gebucht: ' . $was,
		( $todo ? 'Zu tun: ' . $todo : 'Alles lief automatisch, du musst nichts tun.' )
			. "\n\n" . $wofuer
			. "\nBetrag: € " . number_format( (float) $order->get_total(), 2, ',', '.' ) . ', ' . $order->get_payment_method_title()
			. "\nKunde: " . implode( ', ', array_filter( array( $order->get_billing_company(), trim( $order->get_formatted_billing_full_name() ), $order->get_billing_phone() ) ) )
			. "\nE-Mail: " . $order->get_billing_email()
			. "\n\n" . $order->get_edit_order_url()
			. "\n\nZum Eintrag im WordPress:\n" . $url,
		'Bestellung ansehen'
	);
}

/** Shop-Mails gehen sonst nur als HTML hinaus. Eine Nur-Text-Fassung gehört dazu, Spamfilter schauen auch darauf. */
add_action( 'phpmailer_init', function ( $m ) {
	if ( 'text/html' !== $m->ContentType || '' !== trim( (string) $m->AltBody ) || false === strpos( $m->Body, 'ewent-logo-donau-hell.png' ) ) { // phpcs:ignore
		return;
	}
	$t = preg_replace( '#<head.*?</head>#si', '', $m->Body ); // phpcs:ignore
	$t = preg_replace( '#<a [^>]*href="(https?://[^"]+)"[^>]*>(?:\s*<img[^>]*>\s*|(.*?))</a>#si', '$2 $1', $t );
	$t = preg_replace( '#</(p|div|tr|table)>|<br\s*/?>#i', "\n", $t );
	$t = html_entity_decode( wp_strip_all_tags( str_replace( '</td><td', '</td> <td', $t ) ), ENT_QUOTES, 'UTF-8' );
	$m->AltBody = trim( preg_replace( "/\n\s*\n+/", "\n\n", preg_replace( '/[ \t]+/', ' ', $t ) ) ); // phpcs:ignore
}, 100 );
