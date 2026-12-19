<?php
/**
 * Newsletter über Brevo: Anmeldung mit Double-Opt-in, Interessen als Kontakt-Merkmale.
 *
 * Einstellungen unter Events > Einstellungen. Ohne API-Key bleibt die Anmeldung ausgeblendet.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Interessen, die beim Anmelden gewählt werden können (Schlüssel => Beschriftung). */
function ewent_nl_interests() {
	return array(
		'wein'      => 'Wein',
		'musik'     => 'Musik',
		'kulinarik' => 'Kulinarik',
		'markt'     => 'Märkte',
		'kultur'    => 'Kultur',
		'familie'   => 'Familie',
		'sport'     => 'Sport',
	);
}

/** Merkmale, die im Brevo-Konto vorhanden sein müssen (Name => Typ). */
function ewent_nl_attributes() {
	$a = array(
		'LIEBLINGSKATEGORIE' => 'text',
		'LIEBLINGSORT'       => 'text',
		'QUELLE'             => 'text',
	);
	foreach ( array_keys( ewent_nl_interests() ) as $k ) {
		$a[ 'INTERESSE_' . strtoupper( $k ) ] = 'boolean';
	}
	return $a;
}

function ewent_brevo_key() {
	return trim( (string) get_option( 'ewent_brevo_key', '' ) );
}

/** Liste und Vorlage fallen auf 2 und 4 zurück: WordPress speichert einen Wert nicht, der dem Standard gleicht. */
function ewent_brevo_ready() {
	return '' !== ewent_brevo_key() && (int) get_option( 'ewent_brevo_list', 2 ) > 0 && (int) get_option( 'ewent_brevo_doi_tpl', 4 ) > 0;
}

/** Newsletter-Bereich nur zeigen, wenn eingeschaltet und Brevo eingerichtet ist. */
add_filter( 'ewent_show_newsletter', function ( $show ) {
	return ( get_option( 'ewent_newsletter_on' ) && ewent_brevo_ready() ) ? true : $show;
} );

/**
 * Aufruf der Brevo-API. Gibt array( 'code' => int, 'body' => array ) zurück oder WP_Error.
 */
function ewent_brevo_request( $method, $path, $body = null ) {
	$args = array(
		'method'  => $method,
		'timeout' => 10,
		'headers' => array(
			'api-key'      => ewent_brevo_key(),
			'accept'       => 'application/json',
			'content-type' => 'application/json',
		),
	);
	if ( null !== $body ) {
		$args['body'] = wp_json_encode( $body );
	}
	$res = wp_remote_request( 'https://api.brevo.com/v3/' . ltrim( $path, '/' ), $args );
	if ( is_wp_error( $res ) ) {
		return $res;
	}
	return array(
		'code' => (int) wp_remote_retrieve_response_code( $res ),
		'body' => json_decode( wp_remote_retrieve_body( $res ), true ),
	);
}

add_action( 'admin_init', function () {
	register_setting( 'ewent_settings', 'ewent_brevo_key', array(
		'type'              => 'string',
		'sanitize_callback' => function ( $v ) {
			$v = trim( (string) $v );
			// Leeres Feld = bisherigen Schlüssel behalten (er wird im Formular nie angezeigt).
			return '' === $v ? (string) get_option( 'ewent_brevo_key', '' ) : sanitize_text_field( $v );
		},
		'default'           => '',
	) );
	register_setting( 'ewent_settings', 'ewent_brevo_list', array(
		'type'              => 'integer',
		'sanitize_callback' => 'absint',
		'default'           => 2,
	) );
	register_setting( 'ewent_settings', 'ewent_brevo_doi_tpl', array(
		'type'              => 'integer',
		'sanitize_callback' => 'absint',
		'default'           => 4,
	) );
	register_setting( 'ewent_settings', 'ewent_newsletter_on', array(
		'type'              => 'boolean',
		'sanitize_callback' => function ( $v ) {
			return $v ? 1 : 0;
		},
		'default'           => 0,
	) );
} );

/** Felder für die Einstellungsseite (wird in settings.php ausgegeben). */
function ewent_newsletter_settings_rows() {
	$has_key = '' !== ewent_brevo_key();
	?>
	<tr>
		<th colspan="2"><h2 style="margin:0">Newsletter (Brevo)</h2></th>
	</tr>
	<tr>
		<th><label for="ewent_brevo_key">Brevo API-Schlüssel</label></th>
		<td><input type="password" id="ewent_brevo_key" name="ewent_brevo_key" class="regular-text" autocomplete="new-password" value="" placeholder="<?php echo $has_key ? esc_attr( '•••••••• gespeichert' ) : 'xkeysib-…'; ?>">
		<p class="description">Brevo &gt; Einstellungen &gt; SMTP &amp; API &gt; API-Schlüssel. Leer lassen = gespeicherten Schlüssel behalten.</p></td>
	</tr>
	<tr>
		<th><label for="ewent_brevo_list">Listen-ID</label></th>
		<td><input type="number" min="1" id="ewent_brevo_list" name="ewent_brevo_list" class="small-text" value="<?php echo esc_attr( (int) get_option( 'ewent_brevo_list', 2 ) ); ?>">
		<p class="description">„ewent. Newsletter“ = 2</p></td>
	</tr>
	<tr>
		<th><label for="ewent_brevo_doi_tpl">Vorlage Bestätigungsmail</label></th>
		<td><input type="number" min="1" id="ewent_brevo_doi_tpl" name="ewent_brevo_doi_tpl" class="small-text" value="<?php echo esc_attr( (int) get_option( 'ewent_brevo_doi_tpl', 4 ) ); ?>">
		<p class="description">„ewent. Anmeldung bestätigen (Double-Opt-in)“ = 4. Die Vorlage muss in Brevo aktiv sein.</p></td>
	</tr>
	<tr>
		<th>Anmeldung zeigen</th>
		<td><label><input type="checkbox" name="ewent_newsletter_on" value="1" <?php checked( (bool) get_option( 'ewent_newsletter_on' ) ); ?>> Newsletter-Bereich auf der Startseite und im Footer einblenden</label></td>
	</tr>
	<?php
}

/** Prüfteil unter dem Einstellungs-Formular: Verbindung testen, Merkmale anlegen. */
function ewent_newsletter_settings_tools() {
	$r = isset( $_GET['brevo'] ) ? get_transient( 'ewent_brevo_check_' . get_current_user_id() ) : false;
	?>
	<hr>
	<h2>Brevo prüfen</h2>
	<?php if ( $r ) : ?>
		<div class="notice notice-<?php echo $r['ok'] ? 'success' : 'error'; ?> inline"><p><?php echo esc_html( $r['msg'] ); ?></p></div>
	<?php endif; ?>
	<p>Testet den API-Schlüssel und legt fehlende Kontakt-Merkmale (Interessen, Quelle …) im Brevo-Konto an. Bestehende bleiben unverändert.</p>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="ewent_brevo_check">
		<?php wp_nonce_field( 'ewent_brevo_check' ); ?>
		<?php submit_button( 'Verbindung prüfen und Merkmale anlegen', 'secondary' ); ?>
	</form>
	<?php
}

add_action( 'admin_post_ewent_brevo_check', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Keine Berechtigung.' );
	}
	check_admin_referer( 'ewent_brevo_check' );
	if ( function_exists( 'ewent_purge_page_cache' ) ) {
		ewent_purge_page_cache();
	}
	$out = array( 'ok' => false, 'msg' => '' );
	if ( '' === ewent_brevo_key() ) {
		$out['msg'] = 'Kein API-Schlüssel gespeichert.';
	} else {
		$acc = ewent_brevo_request( 'GET', 'account' );
		if ( is_wp_error( $acc ) ) {
			$out['msg'] = 'Brevo nicht erreichbar: ' . $acc->get_error_message();
		} elseif ( 200 !== $acc['code'] ) {
			$why = isset( $acc['body']['message'] ) ? ' Brevo sagt: ' . sanitize_text_field( (string) $acc['body']['message'] ) : '';
			$tip = 0 === strpos( ewent_brevo_key(), 'xsmtpsib-' ) ? ' Das ist ein SMTP-Schlüssel, gebraucht wird ein API-Schlüssel (beginnt mit xkeysib-).' : '';
			$out['msg'] = 'Brevo lehnt den Schlüssel ab (Code ' . $acc['code'] . ').' . $why . $tip;
		} else {
			$existing = array();
			$attrs    = ewent_brevo_request( 'GET', 'contacts/attributes' );
			if ( ! is_wp_error( $attrs ) && ! empty( $attrs['body']['attributes'] ) ) {
				foreach ( $attrs['body']['attributes'] as $a ) {
					$existing[ strtoupper( $a['name'] ) ] = true;
				}
			}
			$made = array();
			$fail = array();
			foreach ( ewent_nl_attributes() as $name => $type ) {
				if ( isset( $existing[ $name ] ) ) {
					continue;
				}
				$c = ewent_brevo_request( 'POST', 'contacts/attributes/normal/' . $name, array( 'type' => $type ) );
				if ( ! is_wp_error( $c ) && $c['code'] >= 200 && $c['code'] < 300 ) {
					$made[] = $name;
				} else {
					$fail[] = $name;
				}
			}
			$company    = isset( $acc['body']['companyName'] ) ? $acc['body']['companyName'] : '';
			$out['ok']  = empty( $fail );
			$out['msg'] = 'Verbunden mit Brevo-Konto „' . $company . '“. '
				. ( $made ? 'Neu angelegt: ' . implode( ', ', $made ) . '. ' : 'Alle Merkmale waren schon da. ' )
				. ( $fail ? 'Nicht angelegt: ' . implode( ', ', $fail ) . '.' : '' );
		}
	}
	set_transient( 'ewent_brevo_check_' . get_current_user_id(), $out, 120 );
	wp_safe_redirect( admin_url( 'edit.php?post_type=ewent_event&page=ewent-settings&brevo=1' ) );
	exit;
} );

/**
 * Anmeldung an Brevo schicken: Brevo verschickt die Bestätigungsmail,
 * erst nach dem Klick landet der Kontakt in der Liste.
 *
 * @return true|WP_Error
 */
function ewent_brevo_subscribe( $mail, $interests, $source ) {
	$attr = array();
	foreach ( ewent_nl_interests() as $k => $label ) {
		if ( in_array( $k, $interests, true ) ) {
			$attr[ 'INTERESSE_' . strtoupper( $k ) ] = true;
		}
	}
	if ( $interests ) {
		$attr['LIEBLINGSKATEGORIE'] = ewent_nl_interests()[ $interests[0] ];
	}
	if ( '' !== $source ) {
		$attr['QUELLE'] = $source;
	}
	$body = array(
		'email'          => $mail,
		'includeListIds' => array( (int) get_option( 'ewent_brevo_list', 2 ) ),
		'templateId'     => (int) get_option( 'ewent_brevo_doi_tpl', 4 ),
		'redirectionUrl' => add_query_arg( 'newsletter', 'bestaetigt', home_url( '/' ) ) . '#newsletter',
	);
	if ( $attr ) {
		$body['attributes'] = $attr;
	}
	$res = ewent_brevo_request( 'POST', 'contacts/doubleOptinConfirmation', $body );
	if ( is_wp_error( $res ) ) {
		ewent_queue_notice( 'Newsletter: Brevo nicht erreichbar (' . $res->get_error_message() . ')' );
		return new WP_Error( 'ewent_brevo', 'Die Anmeldung klappt gerade nicht. Bitte versuch es später nochmal.', array( 'status' => 502 ) );
	}
	if ( $res['code'] >= 200 && $res['code'] < 300 ) {
		return true;
	}
	$msg = isset( $res['body']['message'] ) ? $res['body']['message'] : '';
	ewent_queue_notice( 'Newsletter: Brevo Code ' . $res['code'] . ' ' . $msg );
	return new WP_Error( 'ewent_brevo', 'Die Anmeldung klappt gerade nicht. Bitte versuch es später nochmal.', array( 'status' => 502 ) );
}
