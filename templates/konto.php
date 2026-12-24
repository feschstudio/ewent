<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
get_header();
$mail = ewent_session_mail();
$msgs = array(
	'saved'    => 'Gespeichert.',
	'norights' => 'Das Foto wurde nicht hochgeladen: Bitte bestätige, dass du die Rechte daran hast. Der Rest ist gespeichert.',
	'badfile'  => 'Das Foto wurde nicht hochgeladen (nur JPG, PNG oder WebP bis 8 MB). Der Rest ist gespeichert.',
	'nodate'   => 'Ein Event braucht mindestens einen Termin. Die bisherigen Termine sind geblieben, der Rest ist gespeichert.',
	'denied'   => 'Das hat nicht geklappt. Bitte melde dich neu an.',
	'expired'  => 'Der Link ist abgelaufen oder wurde schon benutzt. Fordere unten einen neuen an.',
);
$msg  = isset( $_GET['msg'] ) ? sanitize_key( $_GET['msg'] ) : '';
$tiers = array( 'free' => 'Gratis', 'plus' => 'Plus', 'top' => 'Top', 'premium' => 'Premium' );

$note = $msg && isset( $msgs[ $msg ] ) ? '<p class="kmsg' . ( 'saved' === $msg ? '' : ' bad' ) . '" role="status">' . esc_html( $msgs[ $msg ] ) . '</p>' : '';

if ( ! $mail ) : ?>
<main class="wrap pagewrap konto">
<?php echo $note; // phpcs:ignore ?>
	<span class="label">Für Veranstalter</span>
	<h1 style="margin:8px 0 12px">Anmelden</h1>
	<p class="note" style="margin-bottom:16px">Gib deine E-Mail ein. Wir schicken dir einen Link, ein Passwort brauchst du nicht. Das funktioniert mit der Adresse, die bei deinem Event hinterlegt ist.</p>
	<form id="kform" novalidate style="max-width:420px">
		<div class="field"><label for="k_mail">E-Mail</label><input class="in" id="k_mail" type="email" autocomplete="email" inputmode="email"></div>
		<p class="note" id="k_msg" role="status" style="margin:8px 0"></p>
		<button class="btn accent block" type="submit">Link senden</button>
	</form>
</main>
<?php
	get_footer();
	return;
endif;

/* Kommende Events zuerst, Vergangenes ans Ende. */
$today = wp_date( 'Y-m-d' );
$now   = array();
$past  = array();
foreach ( ewent_owner_events( $mail ) as $ev ) {
	$next = '';
	foreach ( ewent_get_dates( $ev->ID ) as $d ) {
		if ( $d[0] >= $today ) {
			$next = $d;
			break;
		}
	}
	if ( $next ) {
		$now[ $next[0] . $next[1] . $ev->ID ] = array( $ev, $next );
	} else {
		$past[] = array( $ev, '' );
	}
}
ksort( $now );
$towns = array_unique( array_merge( EWENT_TOWNS, array( 'Rossatz-Arnsdorf', 'Mautern an der Donau', 'Paudorf', 'Gedersdorf', 'Rohrendorf bei Krems', 'Senftenberg', 'Grafenegg', 'Straß im Straßertale', 'Schönberg am Kamp', 'Schiltern', 'Zöbing', 'Gföhl' ) ) );
sort( $towns );

$row = function ( $d, $t ) {
	return '<div class="kd"><input class="in" type="date" name="dd[]" aria-label="Datum" value="' . esc_attr( $d ) . '"><input class="in" type="time" name="dt[]" aria-label="Beginn" value="' . esc_attr( '00:00' === $t ? '' : $t ) . '"><button type="button" class="kx" aria-label="Termin entfernen">×</button></div>';
};
$file = function ( $name, $id, $label ) {
	return '<label class="upl kup"><input type="file" name="' . $name . '" accept="image/jpeg,image/png,image/webp"><span class="ui" aria-hidden="true">＋</span><b>' . $label . '</b><small>JPG, PNG oder WebP, bis 8 MB</small></label>';
};
?>
<section class="khead"><div class="wrap"><h1>Meine Events</h1><p><?php echo esc_html( $mail ); ?> <a href="<?php echo esc_url( admin_url( 'admin-post.php?action=ewent_logout' ) ); ?>">Abmelden</a></p><a class="btn" href="<?php echo esc_url( home_url( '/#submit' ) ); ?>">Neues Event eintragen</a></div></section>
<main class="wrap konto kin">
<?php echo $note; // phpcs:ignore ?>
<datalist id="ktowns"><?php foreach ( $towns as $t ) : ?><option value="<?php echo esc_attr( $t ); ?>"><?php endforeach; ?></datalist>
<?php
if ( ! $now && ! $past ) {
	echo '<p class="note">Zu dieser Adresse gibt es noch keine Events.</p>';
}
$open = isset( $_GET['e'] ) ? (int) $_GET['e'] : 0;
foreach ( array( '' => $now, 'Vergangen' => $past ) as $group => $list ) :
	if ( ! $list ) {
		continue;
	}
	if ( $group ) {
		echo '<h2 class="kpast">' . esc_html( $group ) . '</h2>';
	}
	foreach ( $list as $item ) :
		list( $ev, $next ) = $item;
		$id    = $ev->ID;
		$m     = function ( $k ) use ( $id ) { return (string) get_post_meta( $id, $k, true ); };
		$tier  = $m( '_ew_tier' ) ?: 'free';
		$live  = 'publish' === $ev->post_status;
		$dates = ewent_get_dates( $id );
		$old   = array_filter( $dates, function ( $d ) use ( $today ) { return $d[0] < $today; } );
		$come  = array_filter( $dates, function ( $d ) use ( $today ) { return $d[0] >= $today; } );
		$when  = $next ? wp_date( 'D, j. M', strtotime( $next[0] . ' 12:00' ) ) . ( '00:00' !== $next[1] ? ' · ' . $next[1] . ' Uhr' : '' ) . ( count( $come ) > 1 ? ' + ' . ( count( $come ) - 1 ) . ' weitere' : '' ) : ( $dates ? 'war am ' . wp_date( 'j. M Y', strtotime( end( $dates )[0] . ' 12:00' ) ) : '' );
		$state = ! $live ? 'In Prüfung' : ( $next ? 'Online' : 'Vorbei' );
		?>
	<details class="kev"<?php echo $open === $id ? ' open' : ''; ?>>
		<summary><span class="kpic"><?php echo has_post_thumbnail( $id ) ? get_the_post_thumbnail( $id, 'thumbnail', array( 'alt' => '' ) ) : ewent_motif( $m( '_ew_cat' ) ); // phpcs:ignore ?></span><span class="kt"><b><?php echo esc_html( $ev->post_title ); ?></b><small><?php echo esc_html( $when ); ?></small><small><?php echo esc_html( $m( '_ew_town' ) ); ?></small></span><span class="kst<?php echo ! $live ? ' wait' : ( $next ? '' : ' over' ); ?>"><?php echo esc_html( $state . ( 'free' !== $tier ? ' · ' . $tiers[ $tier ] : '' ) ); ?></span></summary>
		<?php if ( '1' === $m( '_ew_manual' ) ) : ?>
		<div class="kbody"><p class="note">Dieses Event haben wir für dich angelegt. Schick uns Änderungen bitte kurz per Mail.</p><div class="nav"><a class="btn" href="mailto:info@ewent.at?subject=<?php echo rawurlencode( 'Änderung: ' . html_entity_decode( $ev->post_title, ENT_QUOTES, 'UTF-8' ) ); ?>">Mail schreiben</a><?php if ( $live ) : ?><a class="btn ghost" href="<?php echo esc_url( get_permalink( $id ) ); ?>">Ansehen</a><?php endif; ?></div></div>
		<?php else : ?>
		<form class="kbody" method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="ewent_account_save"><input type="hidden" name="event" value="<?php echo (int) $id; ?>"><?php wp_nonce_field( 'ewent_acc_' . $id, '_wpnonce', true ); ?>
			<div class="field"><label for="ti<?php echo (int) $id; ?>">Titel</label><input class="in" id="ti<?php echo (int) $id; ?>" name="title" required value="<?php echo esc_attr( $ev->post_title ); ?>"></div>

			<h3>Wann</h3>
			<?php if ( $old && $come ) : ?><details class="all"><summary><?php echo (int) count( $old ); ?> vergangene Termine</summary><div><?php foreach ( $old as $d ) { echo $row( $d[0], $d[1] ); } // phpcs:ignore ?></div></details><?php endif; ?>
			<div class="kds"><?php foreach ( $come ?: $old as $d ) { echo $row( $d[0], $d[1] ); } // phpcs:ignore
			if ( ! $dates ) { echo $row( '', '' ); } // phpcs:ignore ?></div>
			<button type="button" class="btn ghost kadd">Termin hinzufügen</button>
			<div class="field"><label for="te<?php echo (int) $id; ?>">Ende (optional)</label><input class="in" type="time" id="te<?php echo (int) $id; ?>" name="tend" value="<?php echo esc_attr( $m( '_ew_time_end' ) ); ?>"></div>

			<h3>Wo</h3>
			<div class="two"><div class="field"><label for="pl<?php echo (int) $id; ?>">Location</label><input class="in" id="pl<?php echo (int) $id; ?>" name="place" value="<?php echo esc_attr( $m( '_ew_place' ) ); ?>"></div>
			<div class="field"><label for="to<?php echo (int) $id; ?>">Ort</label><input class="in" id="to<?php echo (int) $id; ?>" name="town" list="ktowns" required autocomplete="off" value="<?php echo esc_attr( $m( '_ew_town' ) ); ?>"></div></div>

			<h3>Worum geht’s</h3>
			<div class="field"><label for="ca<?php echo (int) $id; ?>">Kategorie</label><select class="in" id="ca<?php echo (int) $id; ?>" name="cat"><?php foreach ( EWENT_CATS as $c ) { echo '<option value="' . esc_attr( $c ) . '"' . selected( $m( '_ew_cat' ), $c, false ) . '>' . esc_html( 'Markt' === $c ? 'Märkte' : $c ) . '</option>'; } ?></select></div>
			<div class="field"><label for="de<?php echo (int) $id; ?>">Beschreibung</label><textarea class="in" id="de<?php echo (int) $id; ?>" name="desc" rows="6"><?php echo esc_textarea( $ev->post_content ); ?></textarea></div>
			<div class="two"><div class="field"><label for="pr<?php echo (int) $id; ?>">Eintritt</label><input class="in" id="pr<?php echo (int) $id; ?>" name="price" placeholder="leer = Frei" value="<?php echo esc_attr( $m( '_ew_price' ) ); ?>"></div>
			<div class="field"><label for="og<?php echo (int) $id; ?>">Veranstalter</label><input class="in" id="og<?php echo (int) $id; ?>" name="org" value="<?php echo esc_attr( $m( '_ew_org' ) ); ?>"></div></div>
			<?php if ( 'free' !== $tier || apply_filters( 'ewent_start_promo', true ) ) : ?><div class="field"><label for="li<?php echo (int) $id; ?>">Link zu Tickets oder Anmeldung</label><input class="in" id="li<?php echo (int) $id; ?>" name="link" inputmode="url" autocapitalize="off" placeholder="https://" value="<?php echo esc_attr( $m( '_ew_link' ) ); ?>"></div>
			<?php else : ?><p class="note">Den Ticket-Button gibt es ab dem Paket Plus.</p><?php endif; ?>

			<h3>Bilder</h3>
			<div class="two"><div class="field"><span class="kl">Titelbild</span><?php if ( has_post_thumbnail( $id ) ) { echo '<div class="kimg">' . get_the_post_thumbnail( $id, 'medium', array( 'alt' => 'Aktuelles Titelbild' ) ) . '</div>'; } echo $file( 'photo', $id, has_post_thumbnail( $id ) ? 'Anderes Bild wählen' : 'Bild wählen' ); // phpcs:ignore ?>
				<label class="kchk krights"><input type="checkbox" name="rights" value="1"> <span>Ich habe die Rechte an diesem Bild und erlaube ewent., es zur Bewerbung dieses Events zu zeigen.</span></label></div>
			<div class="field"><span class="kl">Flyer oder Plakat (optional)</span><?php $fl = (int) $m( '_ew_flyer' ); $hf = $fl && wp_attachment_is_image( $fl ); if ( $hf ) { echo '<div class="kimg">' . wp_get_attachment_image( $fl, 'medium', false, array( 'alt' => 'Aktueller Flyer' ) ) . '</div>'; } echo $file( 'flyer', $id, $hf ? 'Anderen Flyer wählen' : 'Flyer wählen' ); // phpcs:ignore
				if ( $hf ) : ?><label class="kchk"><input type="checkbox" name="remove_flyer" value="1"> <span>Flyer entfernen</span></label><?php endif; ?></div></div>
			<div class="field"><label for="cr<?php echo (int) $id; ?>">Foto von</label><input class="in" id="cr<?php echo (int) $id; ?>" name="credit" placeholder="leer = Veranstalter" value="<?php echo esc_attr( $m( '_ew_credit' ) ); ?>"></div>

			<div class="nav ksave"><button class="btn" type="submit">Speichern</button><?php if ( $live ) : ?><a class="btn ghost" href="<?php echo esc_url( get_permalink( $id ) ); ?>">Ansehen</a><?php endif; ?></div>
			<p class="kcancel">Event abgesagt? <a href="mailto:info@ewent.at?subject=<?php echo rawurlencode( 'Abgesagt: ' . html_entity_decode( $ev->post_title, ENT_QUOTES, 'UTF-8' ) ); ?>">Schreib uns kurz</a>, wir nehmen es heraus.</p>
			<?php if ( function_exists( 'ewent_shop_active' ) && ewent_shop_active() ) :
				$names = array( 'plus' => 'Plus', 'top' => 'Top', 'premium' => 'Premium' );
				$pr    = ewent_pack_prices();
				$offer = array();
				foreach ( $names as $k => $nm ) {
					if ( ewent_pack_rank( $k ) > ewent_pack_rank( $tier ) ) {
						$offer[ $k ] = $nm . ' · € ' . max( 0, $pr[ $k ] - $pr[ $tier ] );
					}
				}
				if ( $offer ) : ?>
				<div style="margin:22px 0 0;padding:16px;border:1.5px dashed var(--line);border-radius:var(--r-sm)"><b>Mehr Sichtbarkeit</b>
					<p class="note" style="margin:6px 0 12px">Paket pro Event, inkl. 20 % USt. Bei einem Upgrade zahlst du nur die Differenz.</p>
					<div style="display:flex;gap:8px;flex-wrap:wrap"><?php foreach ( $offer as $k => $label ) : ?><a class="btn ghost" href="<?php echo esc_url( add_query_arg( array( 'ewent_buy' => $k, 'event' => $id, '_wpnonce' => wp_create_nonce( 'ewent_buy_' . $id ) ), ewent_account_url() ) ); ?>"><?php echo esc_html( $label ); ?></a><?php endforeach; ?></div>
				</div>
			<?php endif; endif; ?>
		</form>
		<?php endif; ?>
	</details>
	<?php endforeach; ?>
<?php endforeach; ?>
</main>
<?php get_footer();
