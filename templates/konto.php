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
	'payexpired' => 'Dieser Link zur Zahlung gilt nicht mehr. Melde dich an, dort kannst du dein Paket noch buchen.',
	'nopack'   => 'Für dieses Event ist das Paket gerade nicht möglich.',
	'denied'   => 'Das hat nicht geklappt. Bitte melde dich neu an.',
	'expired'  => 'Der Link ist abgelaufen oder wurde schon benutzt. Fordere unten einen neuen an.',
);
$msg  = isset( $_GET['msg'] ) ? sanitize_key( $_GET['msg'] ) : '';
$tiers = array( 'free' => 'Gratis', 'plus' => 'Plus', 'top' => 'Top', 'premium' => 'Premium' );

$note = $msg && isset( $msgs[ $msg ] ) ? '<p class="kmsg' . ( 'saved' === $msg ? '' : ' bad' ) . '" role="status">' . esc_html( $msgs[ $msg ] ) . '</p>' : '';

/* Event hervorheben: Einstieg von der Event-Seite, ohne Anmeldung */
$hid = isset( $_GET['hervorheben'] ) ? (int) $_GET['hervorheben'] : 0;
if ( $hid && 'ewent_event' === get_post_type( $hid ) && 'publish' === get_post_status( $hid ) && ewent_event_upcoming( $hid ) ) :
	$cur  = (string) ( get_post_meta( $hid, '_ew_tier', true ) ?: 'free' );
	$pr   = ewent_pack_prices();
	$what = array( 'top' => array( 'Ganz oben auf der Startseite bei „Unsere Tipps“', 'In der Liste hervorgehoben', 'Bis zum letzten Tag deines Events' ), 'premium' => array( 'Alles aus Top', 'Erwähnung im Newsletter', 'Social-Post von ewent.', 'Wir melden uns persönlich bei dir' ) );
	?>
<section class="khead"><div class="wrap"><a class="back" href="<?php echo esc_url( get_permalink( $hid ) ); ?>"><span aria-hidden="true">←</span> Zum Event</a><h1>Heb dein Event hervor</h1><p><?php echo esc_html( get_the_title( $hid ) ); ?></p></div></section>
<main class="wrap konto kin"><div class="pgrid khl">
	<?php $hp = ewent_highlight_packs( $hid ); if ( ! $hp ) : ?><p>Dein Event ist schon hervorgehoben. Mehr geht gerade nicht.</p><?php endif; ?>
	<?php foreach ( $what as $k => $li ) : if ( ! in_array( $k, $hp, true ) ) { continue; } ?>
	<?php $anfrage = 'mailto:info@ewent.at?subject=' . rawurlencode( $tiers[ $k ] . ' für: ' . html_entity_decode( get_the_title( $hid ), ENT_QUOTES, 'UTF-8' ) ) . '&body=' . rawurlencode( "Hallo ewent.,\n\nich möchte dieses Event mit " . $tiers[ $k ] . " hervorheben:\n" . get_permalink( $hid ) . "\n\nName:\nRechnungsadresse:\n" ); ?><form class="pack" method="post"><h3><?php echo esc_html( $tiers[ $k ] ); ?></h3><div class="price">€ <?php echo (int) max( 0, $pr[ $k ] - $pr[ $cur ] ); ?></div><small class="psub">pro Event, inkl. 20 % USt</small><ul><?php foreach ( $li as $x ) : ?><li><?php echo esc_html( $x ); ?></li><?php endforeach; ?></ul><?php if ( ewent_paid_on() ) : ?><button class="btn block" name="ewent_hl" value="<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $tiers[ $k ] ); ?> wählen</button><?php else : ?><a class="btn block" href="<?php echo esc_attr( $anfrage ); ?>"><?php echo esc_html( $tiers[ $k ] ); ?> anfragen</a><?php endif; ?></form>
	<?php endforeach; ?></div>
	<p class="note" style="margin-top:20px">Hervorgehobene Events sind als Anzeige gekennzeichnet. <?php echo ewent_paid_on() ? 'Bezahlen kannst du an der Kasse.' : 'Schick uns einfach die Anfrage per Mail, wir melden uns bei dir.'; ?> Nur etwas ändern? <a href="<?php echo esc_url( ewent_account_url() ); ?>">Hier anmelden</a>.</p>
</main>
	<?php
	get_footer();
	return;
endif;

/* Pakete für ein Lokal: Einstieg von der Lokal-Seite, ohne Anmeldung */
$lid = isset( $_GET['lokalpakete'] ) ? (int) $_GET['lokalpakete'] : 0;
if ( $lid && ewent_lok_paid_on() && 'ewent_lokal' === get_post_type( $lid ) && 'publish' === get_post_status( $lid ) ) : ?>
<section class="khead"><div class="wrap"><a class="back" href="<?php echo esc_url( get_permalink( $lid ) ); ?>"><span aria-hidden="true">←</span> Zum Lokal</a><h1>Mehr aus deinem Eintrag machen</h1><p><?php echo esc_html( get_the_title( $lid ) ); ?></p></div></section>
<main class="wrap konto kin"><div class="pgrid khl">
	<?php foreach ( ewent_lok_packs() as $k => $pk ) : $bis = (string) get_post_meta( $lid, $pk['meta'], true ); $an = $bis >= wp_date( 'Y-m-d' ); ?>
	<form class="pack" method="post"><h3><?php echo esc_html( $pk['name'] ); ?></h3><div class="price">€ <?php echo (int) $pk['price']; ?></div><small class="psub">für <?php echo esc_html( $pk['zeit'] ); ?>, inkl. 20 % USt</small><ul><?php foreach ( $pk['li'] as $li ) : ?><li><?php echo esc_html( $li ); ?></li><?php endforeach; ?></ul><?php if ( $an ) : ?><p class="note">Aktiv bis <?php echo esc_html( ewent_lok_de( $bis ) ); ?></p><?php endif; ?><button class="btn block" name="ewent_lpack" value="<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $pk['name'] . ( $an ? ' verlängern' : ' wählen' ) ); ?></button></form>
	<?php endforeach; ?></div>
	<p class="note" style="margin-top:20px">Endet von selbst, kein Abo. Top ist als Anzeige gekennzeichnet, höchstens drei Lokale stehen gleichzeitig oben. Zeiten ändern bleibt gratis.</p>
</main>
	<?php
	get_footer();
	return;
endif;

/* Von uns eingetragenes Event ergänzen: Adresse schicken, wir bestätigen, danach geht es im Konto weiter. */
$cid = isset( $_GET['ergaenzen'] ) ? (int) $_GET['ergaenzen'] : 0;
if ( $cid && 'ewent_event' === get_post_type( $cid ) && 'publish' === get_post_status( $cid ) && '1' === get_post_meta( $cid, '_ew_manual', true ) ) : ?>
<section class="khead"><div class="wrap"><a class="back" href="<?php echo esc_url( get_permalink( $cid ) ); ?>"><span aria-hidden="true">←</span> Zum Event</a><h1>Event ergänzen</h1><p><?php echo esc_html( get_the_title( $cid ) ); ?></p></div></section>
<main class="wrap konto kin">
	<form id="kclaim" data-event="<?php echo (int) $cid; ?>" novalidate style="max-width:480px">
		<p class="note" style="margin-bottom:16px">Bist du der Veranstalter? Gib die E-Mail von deinem Betrieb oder Verein ein. Wir prüfen sie kurz und schicken dir den Zugang.</p>
		<div class="field"><label for="c_mail">E-Mail</label><input class="in" id="c_mail" type="email" autocomplete="email" inputmode="email"></div>
		<input type="text" id="c_hp" tabindex="-1" autocomplete="off" aria-hidden="true" style="position:absolute;left:-9999px">
		<p class="note" id="c_msg" role="status" style="margin:8px 0"></p>
		<button class="btn block" type="submit">Zugang anfragen</button>
	</form>
</main>
	<?php
	get_footer();
	return;
endif;

if ( ! $mail ) : ?>
<main class="wrap pagewrap konto">
<?php echo $note; // phpcs:ignore ?>
	<span class="label">Für Veranstalter und Lokale</span>
	<h1 style="margin:8px 0 12px">Anmelden</h1>
	<p class="note" style="margin-bottom:16px">Nimm die E-Mail, die bei deinem Event oder Lokal hinterlegt ist. Du bekommst einen Link, ganz ohne Passwort.</p>
	<p class="note" style="margin-bottom:16px">Noch nicht dabei? <a href="<?php echo esc_url( home_url( '/#submit' ) ); ?>">Event eintragen</a></p>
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

$loks = ewent_owner_lokale( $mail );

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
<section class="khead"><div class="wrap"><h1><?php echo $loks ? 'Mein Konto' : 'Meine Events'; ?></h1><p><?php echo esc_html( $mail ); ?> <a href="<?php echo esc_url( admin_url( 'admin-post.php?action=ewent_logout' ) ); ?>">Abmelden</a></p><?php if ( ! $loks ) : ?><a class="btn" href="<?php echo esc_url( home_url( '/#submit' ) ); ?>">Neues Event eintragen</a><?php endif; ?></div></section>
<main class="wrap konto kin">
<?php echo $note; // phpcs:ignore ?>
<datalist id="ktowns"><?php foreach ( $towns as $t ) : ?><option value="<?php echo esc_attr( $t ); ?>"><?php endforeach; ?></datalist>
<?php if ( $loks ) : ?>
<h2 class="kpast kfirst"><?php echo count( $loks ) > 1 ? 'Meine Lokale' : 'Mein Lokal'; ?></h2>
<?php foreach ( $loks as $l ) : $st = ewent_lok_stand( $l->ID ); ?>
<div class="kev klok"><div class="kl1"><span class="kpic"><?php echo ewent_lok_bild( $st['k'] ); // phpcs:ignore ?></span><span class="kt"><b><?php echo esc_html( get_the_title( $l ) ); ?></b><small><?php echo esc_html( $st['k'] . ' · ' . $st['o'] ); ?></small><small><?php echo esc_html( $st['heute'] ); ?></small></span><span class="kst<?php echo $st['ok'] ? '' : ' wait'; ?>"><?php echo esc_html( $st['stand'] ); ?></span></div><div class="nav"><a class="btn" href="<?php echo esc_url( ewent_lok_link( $l->ID, 1 ) ); ?>"><?php echo $st['ok'] ? 'Bearbeiten' : 'Zeiten prüfen'; ?></a><a class="btn ghost" href="<?php echo esc_url( get_permalink( $l ) ); ?>">Zur Seite</a></div><?php if ( ewent_lok_paid_on() ) : $top = (string) get_post_meta( $l->ID, '_el_paid', true ) >= $today; ?><a class="kheb" href="<?php echo esc_url( ewent_lok_pack_url( $l->ID ) ); ?>"><?php if ( ewent_lok_extras( $l->ID ) ) : ?><?php echo $top ? 'Top' : 'Plus'; ?> aktiv <span>bis <?php echo esc_html( ewent_lok_de( (string) get_post_meta( $l->ID, $top ? '_el_paid' : '_el_plus', true ) ) ); ?></span><?php else : ?>Titelbild und Reservieren <span>ab € <?php echo (int) min( wp_list_pluck( ewent_lok_packs(), 'price' ) ); ?></span><?php endif; ?></a><?php endif; ?></div>
<?php endforeach; ?>
<div class="khd"><h2 class="kpast">Meine Events</h2><a class="btn" href="<?php echo esc_url( home_url( '/#submit' ) ); ?>">Neues Event eintragen</a></div>
<?php endif;
if ( ! $now && ! $past ) {
	echo $loks ? '<p class="note">Noch keine Events.</p>' : '<p class="note">Zu dieser Adresse gibt es noch keine Events.</p>';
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
		$await = ! $live && ewent_paid_on() ? $m( '_ew_await' ) : '';
		$state = $await ? 'Zahlung offen' : ( ! $live ? 'In Prüfung' : ( $next ? 'Online' : 'Vorbei' ) );
		?>
	<?php $hp = $live && $next && ewent_paid_on() ? ewent_highlight_packs( $id ) : array(); ?><div class="kevw<?php echo $hp ? ' mit' : ''; ?>"><details class="kev"<?php echo $open === $id ? ' open' : ''; ?>>
		<summary><span class="kpic"><?php echo has_post_thumbnail( $id ) ? get_the_post_thumbnail( $id, 'thumbnail', array( 'alt' => '' ) ) : ewent_motif( $m( '_ew_cat' ) ); // phpcs:ignore ?></span><span class="kt"><b><?php echo esc_html( $ev->post_title ); ?></b><small><?php echo esc_html( $when ); ?></small><small><?php echo esc_html( $m( '_ew_town' ) ); ?></small></span><span class="kst<?php echo ! $live ? ' wait' : ( $next ? '' : ' over' ); ?>"><?php echo esc_html( $state . ( 'free' !== $tier ? ' · ' . $tiers[ $tier ] : '' ) ); ?></span></summary>
		<?php if ( '1' === $m( '_ew_manual' ) ) : ?>
		<div class="kbody"><p class="note">Dieses Event haben wir eingetragen. Änderungen schickst du uns per Mail.</p><div class="nav"><a class="btn" href="mailto:info@ewent.at?subject=<?php echo rawurlencode( 'Änderung: ' . html_entity_decode( $ev->post_title, ENT_QUOTES, 'UTF-8' ) ); ?>">Mail schreiben</a><?php if ( $live ) : ?><a class="btn ghost" href="<?php echo esc_url( get_permalink( $id ) ); ?>">Ansehen</a><?php endif; ?></div></div>
		<?php else : ?>
		<?php if ( $await ) : ?><div class="kpay"><p><b>Fast geschafft.</b> <?php echo count( $dates ) > 1 && $m( '_ew_link' ) ? 'Mehrere Tage und Ticket-Button gibt' : ( $m( '_ew_link' ) ? 'Den Ticket-Button gibt' : 'Mehrtägige Events gibt' ); ?> es ab Plus. Nach der Zahlung geht dein Event online.</p><a class="btn" href="<?php echo esc_url( add_query_arg( array( 'ewent_buy' => $await, 'event' => $id, '_wpnonce' => wp_create_nonce( 'ewent_buy_' . $id ) ), ewent_account_url() ) ); ?>"><?php echo esc_html( $tiers[ $await ] . ' bezahlen · € ' . ewent_pack_prices()[ $await ] ); ?></a><a class="btn ghost" href="<?php echo esc_url( add_query_arg( array( 'ewent_free' => $id, '_wpnonce' => wp_create_nonce( 'ewent_free_' . $id ) ), ewent_account_url() ) ); ?>">Doch gratis, nur erster Tag ohne Ticket-Button</a></div><?php endif; ?>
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
			<?php if ( 'free' !== $tier || ewent_extras_ok( $id ) ) : ?><div class="field"><label for="li<?php echo (int) $id; ?>">Link zu Tickets oder Anmeldung</label><input class="in" id="li<?php echo (int) $id; ?>" name="link" inputmode="url" autocapitalize="off" placeholder="https://" value="<?php echo esc_attr( $m( '_ew_link' ) ); ?>"></div>
			<?php else : ?><p class="note">Den Ticket-Button gibt es ab dem Paket Plus.</p><?php endif; ?>

			<h3>Bilder</h3>
			<div class="two"><div class="field"><span class="kl">Titelbild</span><?php if ( has_post_thumbnail( $id ) ) { echo '<div class="kimg">' . get_the_post_thumbnail( $id, 'medium', array( 'alt' => 'Aktuelles Titelbild' ) ) . '</div>'; } echo $file( 'photo', $id, has_post_thumbnail( $id ) ? 'Anderes Bild wählen' : 'Bild wählen' ); // phpcs:ignore ?>
				<label class="kchk krights"><input type="checkbox" name="rights" value="1"> <span>Ich habe die Rechte an diesem Bild und erlaube ewent., es zur Bewerbung dieses Events zu zeigen.</span></label></div>
			<div class="field"><span class="kl">Flyer oder Plakat (optional)</span><?php $fl = (int) $m( '_ew_flyer' ); $hf = $fl && wp_attachment_is_image( $fl ); if ( $hf ) { echo '<div class="kimg">' . wp_get_attachment_image( $fl, 'medium', false, array( 'alt' => 'Aktueller Flyer' ) ) . '</div>'; } echo $file( 'flyer', $id, $hf ? 'Anderen Flyer wählen' : 'Flyer wählen' ); // phpcs:ignore
				if ( $hf ) : ?><label class="kchk"><input type="checkbox" name="remove_flyer" value="1"> <span>Flyer entfernen</span></label><?php endif; ?></div></div>
			<div class="field"><label for="cr<?php echo (int) $id; ?>">Foto von</label><input class="in" id="cr<?php echo (int) $id; ?>" name="credit" placeholder="leer = Veranstalter" value="<?php echo esc_attr( $m( '_ew_credit' ) ); ?>"></div>

			<div class="nav ksave"><button class="btn" type="submit">Speichern</button><?php if ( $live ) : ?><a class="btn ghost" href="<?php echo esc_url( get_permalink( $id ) ); ?>">Ansehen</a><?php endif; ?></div>
			<p class="kcancel">Event abgesagt? <a href="mailto:info@ewent.at?subject=<?php echo rawurlencode( 'Abgesagt: ' . html_entity_decode( $ev->post_title, ENT_QUOTES, 'UTF-8' ) ); ?>">Schreib uns kurz</a>, wir nehmen es heraus.</p>
			<?php if ( ewent_paid_on() ) :
				$names = array( 'plus' => 'Plus', 'top' => 'Top', 'premium' => 'Premium' );
				$pr    = ewent_pack_prices();
				$offer = array();
				foreach ( $names as $k => $nm ) {
					if ( in_array( $k, ewent_packs_on(), true ) && ewent_pack_rank( $k ) > ewent_pack_rank( $tier ) ) {
						$offer[ $k ] = $nm . ' · € ' . max( 0, $pr[ $k ] - $pr[ $tier ] );
					}
				}
				if ( $offer ) : ?>
				<div style="margin:22px 0 0;padding:16px;border:1.5px dashed var(--line);border-radius:var(--r-sm)"><b>Mehr Sichtbarkeit</b>
					<p class="note" style="margin:6px 0 12px">Pro Event, inkl. 20 % USt. Beim Upgrade zahlst du nur die Differenz.</p>
					<div style="display:flex;gap:8px;flex-wrap:wrap"><?php foreach ( $offer as $k => $label ) : ?><a class="btn ghost" href="<?php echo esc_url( add_query_arg( array( 'ewent_buy' => $k, 'event' => $id, '_wpnonce' => wp_create_nonce( 'ewent_buy_' . $id ) ), ewent_account_url() ) ); ?>"><?php echo esc_html( $label ); ?></a><?php endforeach; ?></div>
				</div>
			<?php endif; endif; ?>
		</form>
		<?php endif; ?>
	</details><?php if ( $hp ) : ?><a class="kheb" href="<?php echo esc_url( add_query_arg( 'hervorheben', $id, ewent_account_url() ) ); ?>">Hervorheben <span><?php echo count( $hp ) > 1 ? 'ab ' : ''; ?>€ <?php echo (int) max( 0, ewent_pack_prices()[ $hp[0] ] - ewent_pack_prices()[ $tier ] ); ?></span></a><?php endif; ?></div>
	<?php endforeach; ?>
<?php endforeach; ?>
</main>
<?php get_footer();
