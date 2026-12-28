<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'admin_menu', function () {
	add_submenu_page( 'edit.php?post_type=ewent_event', 'ewent. Einstellungen', 'Einstellungen', 'manage_options', 'ewent-settings', 'ewent_settings_page' );
} );

add_action( 'admin_init', function () {
	register_setting( 'ewent_settings', 'ewent_notify_mode', array(
		'type'              => 'string',
		'sanitize_callback' => function ( $v ) {
			return 'daily' === $v ? 'daily' : 'instant';
		},
		'default'           => 'instant',
	) );
	register_setting( 'ewent_settings', 'ewent_ga_id', array(
		'type'              => 'string',
		'sanitize_callback' => function ( $v ) {
			$v = strtoupper( trim( (string) $v ) );
			return preg_match( '/^G-[A-Z0-9]{6,}$/', $v ) ? $v : '';
		},
		'default'           => '',
	) );
	register_setting( 'ewent_settings', 'ewent_paid_on', array(
		'type'              => 'string',
		'sanitize_callback' => function ( $v ) {
			return $v ? '1' : '';
		},
		'default'           => '',
	) );
	register_setting( 'ewent_settings', 'ewent_premium_on', array(
		'type'              => 'string',
		'sanitize_callback' => function ( $v ) {
			return $v ? '1' : '';
		},
		'default'           => '',
	) );
	register_setting( 'ewent_settings', 'ewent_notify_email', array(
		'type'              => 'string',
		'sanitize_callback' => 'sanitize_email',
		'default'           => '',
	) );
} );

function ewent_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$seeded = isset( $_GET['seeded'] ) ? (int) $_GET['seeded'] : null;
	?>
	<div class="wrap">
		<h1>ewent. Einstellungen</h1>
		<?php if ( isset( $_GET['matched'] ) ) : ?>
			<div class="notice notice-success"><p><?php echo esc_html( (int) $_GET['matched'] . ' Beitragsbilder gesetzt.' ); ?></p></div>
		<?php endif; ?>
		<?php if ( null !== $seeded ) : ?>
			<div class="notice notice-success"><p><?php echo esc_html( $seeded . ' Events angelegt, ' . ( isset( $_GET['skipped'] ) ? (int) $_GET['skipped'] : 0 ) . ' waren schon vorhanden.' ); ?></p></div>
		<?php endif; ?>
		<form method="post" action="options.php">
			<?php settings_fields( 'ewent_settings' ); ?>
			<table class="form-table">
				<tr>
					<th><label for="ewent_notify_email">Benachrichtigungen an</label></th>
					<td><input type="email" id="ewent_notify_email" name="ewent_notify_email" class="regular-text" value="<?php echo esc_attr( get_option( 'ewent_notify_email', 'info@ewent.at' ) ); ?>">
					<p class="description">Neue Events und Übernahme-Anfragen werden hierher gemeldet.</p></td>
				</tr>
				<tr>
					<th><label for="ewent_ga_id">Google-Analytics-Mess-ID</label></th>
					<td><input type="text" id="ewent_ga_id" name="ewent_ga_id" class="regular-text" placeholder="G-XXXXXXXXXX" value="<?php echo esc_attr( get_option( 'ewent_ga_id', '' ) ); ?>">
					<p class="description">Leer lassen = kein Tracking und kein Hinweis-Banner. Mit ID erscheint ein Banner, gemessen wird erst nach Zustimmung.</p></td>
				</tr>
				<tr>
					<th><label for="ewent_notify_mode">Wann?</label></th>
					<td><select id="ewent_notify_mode" name="ewent_notify_mode">
						<option value="instant" <?php selected( get_option( 'ewent_notify_mode', 'instant' ), 'instant' ); ?>>Sofort bei jedem neuen Event</option>
						<option value="daily" <?php selected( get_option( 'ewent_notify_mode', 'instant' ), 'daily' ); ?>>Einmal täglich als Zusammenfassung</option>
					</select></td>
				</tr>
				<tr>
					<th>Bezahlpakete</th>
					<td><label><input type="checkbox" name="ewent_paid_on" value="1" <?php checked( get_option( 'ewent_paid_on', '' ), '1' ); ?>> <b>Plus und Top verkaufen</b></label><br><label><input type="checkbox" name="ewent_premium_on" value="1" <?php checked( get_option( 'ewent_premium_on', '' ), '1' ); ?>> Premium auch verkaufen (sonst steht dort „Demnächst verfügbar“)</label>
					<p class="description"><?php echo ewent_shop_active() ? 'An: Ticket-Button und mehrtägige Events brauchen Plus, am Ende des Formulars und auf jeder Event-Seite wird Top angeboten. Events von vor dem Einschalten bleiben, wie sie sind. Aus: Startaktion, alles gratis. Vorher eine Testbestellung mit Stripe machen.' : 'WooCommerce ist nicht aktiv, deshalb wirkt der Schalter nicht.'; ?></p></td>
				</tr>
				<tr>
					<th>Pakete für Lokale</th>
					<td><label><input type="checkbox" name="ewent_lok_paid_on" value="1" <?php checked( get_option( 'ewent_lok_paid_on', '' ), '1' ); ?>> <b>Plus und Top für Lokale verkaufen</b></label>
					<p class="description">Plus: € 49 für 1 Jahr. Top: € 19 für 1 Monat. Endet von selbst, eine Woche davor bekommt das Lokal eine Mail.</p></td>
				</tr>
				<?php if ( function_exists( 'ewent_newsletter_settings_rows' ) ) { ewent_newsletter_settings_rows(); } ?>
			</table>
			<?php submit_button(); ?>
		</form>
		<?php if ( function_exists( 'ewent_newsletter_settings_tools' ) ) { ewent_newsletter_settings_tools(); } ?>
		<?php if ( function_exists( 'ewent_speed_settings_tools' ) ) { ewent_speed_settings_tools(); } ?>
		<hr>
		<h2>Grundbefüllung</h2>
		<p>Spielt die mitgelieferten Events samt Fotos ein. Das passiert nach jedem Plugin-Update automatisch; der Knopf ist nur zum Nachholen. Bereits vorhandene Titel werden übersprungen, bewusst gelöschte nicht neu angelegt (nur der Knopf legt sie wieder an).</p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="ewent_seed">
			<?php wp_nonce_field( 'ewent_seed' ); ?>
			<?php submit_button( 'Grundbefüllung importieren', 'secondary' ); ?>
		</form>
		<hr>
		<h2>Bilder zuordnen</h2>
		<p>Setzt als Beitragsbild das Bild aus der Mediathek, dessen Titel genau dem Event-Titel entspricht. Events mit vorhandenem Beitragsbild bleiben unverändert.</p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="ewent_match_images">
			<?php wp_nonce_field( 'ewent_match_images' ); ?>
			<?php submit_button( 'Bilder zuordnen', 'secondary' ); ?>
		</form>
		<hr>
		<h2>E-Mail testen</h2>
		<?php
		$t = isset( $_GET['mailtest'] ) ? get_transient( 'ewent_mail_test_' . get_current_user_id() ) : false;
		if ( $t ) {
			if ( $t['ok'] ) {
				echo '<div class="notice notice-success inline"><p>Mail an ' . esc_html( $t['to'] ) . ' wurde an den Mailserver übergeben (Absender ' . esc_html( $t['from'] ) . '). Schau in Posteingang und Spam. Ob sie wirklich ankommt, zeigt nur das Postfach.</p></div>';
			} else {
				echo '<div class="notice notice-error inline"><p>Versand fehlgeschlagen' . ( $t['err'] ? ': ' . esc_html( $t['err'] ) : '.' ) . '</p></div>';
			}
		}
		?>
		<p>Schickt eine Test-Mail, damit du siehst, ob Login-Links und Benachrichtigungen ankommen.</p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="ewent_test_mail">
			<?php wp_nonce_field( 'ewent_test_mail' ); ?>
			<input type="email" name="to" class="regular-text" placeholder="deine@mail.at" value="<?php echo esc_attr( ewent_notify_email() ); ?>" required>
			<?php submit_button( 'Test-Mail senden', 'secondary', 'submit', false ); ?>
		</form>
	</div>
	<?php
}
