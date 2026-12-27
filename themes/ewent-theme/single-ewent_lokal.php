<?php
/** Ein Lokal: jetzt offen oder zu, Woche, Feiertage und Urlaub, Adresse. Den Status rechnet lokale.js mit der aktuellen Uhrzeit. */
the_post();
$id   = get_the_ID();
$m    = function ( $k ) use ( $id ) { return trim( (string) get_post_meta( $id, $k, true ) ); };
$x    = ewent_lok_row( $id );
$name = $x['n'];
$tel  = $m( '_el_tel' );
$web  = $m( '_el_web' );
$addr = trim( $m( '_el_addr' ) . ', ' . $x['o'], ', ' );
$map  = 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode( $name . ' ' . $addr );
$mode = ewent_lok_wirt_mode();
$day  = function ( $d, $y = false ) { return wp_date( $y ? 'j. n. Y' : 'j. n.', strtotime( $d . ' 12:00' ) ); };
$wd   = array( 'So', 'Mo', 'Di', 'Mi', 'Do', 'Fr', 'Sa' );
$book = $x['p'] ? $m( '_el_book' ) : '';
$menu = $x['p'] ? $m( '_el_menu' ) : '';
$tl   = preg_replace( '/^0/', '+43', preg_replace( '/[^\d+]/', '', $tel ) );
$mail = $m( '_el_mail' );
$std  = array( 2 => $m( '_el_ok' ), 1 => $m( '_el_check' ), 0 => '' )[ $x['g'] ];
$sp   = array();
foreach ( $x['sp'] as $d => $z ) {
	if ( $d >= wp_date( 'Y-m-d' ) ) {
		$sp[] = array( $d, $wd[ (int) wp_date( 'w', strtotime( $d . ' 12:00' ) ) ] . ', ' . $day( $d ) . ( ( ewent_feiertag( $d ) ?: ewent_lok_halbtag( $d ) ) ? ' · ' . ( ewent_feiertag( $d ) ?: ewent_lok_halbtag( $d ) ) : '' ), $z ? ewent_lok_text( $z, true ) : 'geschlossen' );
	}
}
foreach ( $x['ur'] as $u ) {
	if ( $u[1] >= wp_date( 'Y-m-d' ) ) {
		$sp[] = array( $u[0], $day( $u[0], true ) . ' – ' . $day( $u[1], true ), ! empty( $u[2] ) ? $u[2] : 'Betriebsurlaub' );
	}
}
sort( $sp );
get_header(); ?>
<?php if ( 'ja' === $mode ) : ?>
<section class="hsh"><div class="wrap lkw"><?php $kto = ewent_owns_lokal( $id, ewent_session_mail() ); ?><a class="back" href="<?php echo esc_url( $kto ? ewent_account_url() : get_permalink() ); ?>"><span aria-hidden="true">←</span> <?php echo $kto ? 'Mein Konto' : 'Mein Lokal ansehen'; ?></a><h1><?php the_title(); ?></h1></div></section>
<main class="wrap lkw" style="padding-top:0"><div id="wirt"><div class="box"><b>Einen Moment …</b><noscript><p>Zum Bearbeiten brauchst du JavaScript. Oder schreib uns an info@ewent.at.</p></noscript></div></div><?php if ( ! $kto ) : ?><p class="hznote">Du trägst auch Events ein? <a href="<?php echo esc_url( ewent_account_url() ); ?>">In deinem Konto</a> siehst du Lokal und Events zusammen.</p><?php endif; ?></main>
<div class="toast" id="toast" role="status" hidden></div>
<?php else : ?>
<section class="hsh"><div class="wrap"><a class="back" href="<?php echo esc_url( get_post_type_archive_link( 'ewent_lokal' ) ); ?>"><span aria-hidden="true">←</span> Alle Lokale</a><h1><?php the_title(); ?></h1><p><?php echo esc_html( $x['k'] . ' · ' . $x['o'] ); ?></p></div></section>
<main class="wrap" id="lk1" style="padding-top:0">
<div id="lkst" class="hstat zu"><b>Öffnungszeiten</b><span>Alle Zeiten findest du weiter unten.</span></div>
<?php if ( 'alt' === $mode ) : ?><p class="hinw">Dein Link zum Bearbeiten ist abgelaufen. Weiter unten kannst du einen neuen anfordern.</p><?php endif; ?>
<div class="hsg"><div>
<?php if ( $x['p'] && has_post_thumbnail() ) : ?><div class="lkh"><?php the_post_thumbnail( 'large' ); ?></div><?php endif; ?>
<div class="hact"><?php if ( $book ) : ?><a class="btn"<?php echo is_email( $book ) ? '' : ' target="_blank" rel="noopener"'; ?> href="<?php echo esc_url( is_email( $book ) ? 'mailto:' . $book . '?subject=' . rawurlencode( 'Reservierung' ) . '&body=' . rawurlencode( "Hallo,\n\nich möchte gerne reservieren:\n\nTag:\nUhrzeit:\nPersonen:\nName:\nTelefon:\n" ) : $book ); ?>">Reservieren</a><?php endif; ?><?php if ( $tel ) : ?><a class="btn<?php echo $book ? ' ghost' : ''; ?>" href="tel:<?php echo esc_attr( $tl ); ?>">Anrufen</a><?php endif; ?><a class="btn ghost" target="_blank" rel="noopener" href="<?php echo esc_url( $map ); ?>">Anfahrt</a></div>
<h2>Öffnungszeiten</h2><ul class="wt"><?php foreach ( EWENT_LOK_WD as $i => $l ) : ?><li data-w="<?php echo (int) $i; ?>"><?php echo esc_html( $l ); ?><span><?php echo esc_html( ewent_lok_text( $x['w'][ $i ], true ) === 'zu' ? 'zu' : ewent_lok_text( $x['w'][ $i ], true ) ); ?></span></li><?php endforeach; ?><li>An Feiertagen<span><?php echo esc_html( 'w' === $x['f'] ? 'wie gewohnt' : ( is_array( $x['f'] ) ? ewent_lok_text( $x['f'], true ) : 'bitte nachfragen' ) ); ?></span></li></ul>
<p class="lkv<?php echo 2 === $x['g'] ? '' : ' un'; ?>"><?php echo esc_html( 2 === $x['g'] ? 'Vom Lokal bestätigt am ' . $day( $std, true ) . '.' : ( 1 === $x['g'] ? 'Von uns geprüft am ' . $day( $std, true ) . ', vom Lokal noch nicht bestätigt.' : 'Noch nicht bestätigt, bitte kurz anrufen.' ) ); ?></p>
<?php if ( $m( '_el_hint' ) ) : ?><p class="hinw"><?php echo esc_html( $m( '_el_hint' ) ); ?></p><?php endif; ?>
</div><div>
<h2>Feiertage und Urlaub</h2><?php if ( $sp ) : ?><ul class="zl"><?php foreach ( $sp as $s ) : ?><li><b><?php echo esc_html( $s[1] ); ?></b><span><?php echo esc_html( $s[2] ); ?></span></li><?php endforeach; ?></ul><?php else : ?><p>Derzeit ist nichts eingetragen.</p><?php endif; ?>
<h2>Gut zu wissen</h2><dl class="hdl"><div><dt>Adresse</dt><dd><?php echo esc_html( $addr ); ?></dd></div><?php if ( $tel ) : ?><div><dt>Telefon</dt><dd><?php echo esc_html( $tel ); ?></dd></div><?php endif; ?><?php if ( $web ) : ?><div><dt>Website</dt><dd><a href="<?php echo esc_url( 'https://' . $web ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $web ); ?></a></dd></div><?php endif; ?><?php if ( $menu ) : ?><div><dt>Speisekarte</dt><dd><a href="<?php echo esc_url( $menu ); ?>" target="_blank" rel="noopener">Speisekarte ansehen</a></dd></div><?php endif; ?></dl>
<?php if ( $m( '_el_osm' ) ) : ?><p class="hznote">Zeiten teilweise aus OpenStreetMap, <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">© OpenStreetMap-Mitwirkende</a>.</p><?php endif; ?>
<?php if ( ewent_lok_public() ) : ?><details class="klapp" id="lkm"<?php echo 'alt' === $mode ? ' open' : ''; ?>><summary>Das ist dein Lokal?<svg class="pf" viewBox="0 0 14 8" aria-hidden="true"><path d="M1 1l6 6 6-6"/></svg></summary><div><?php if ( is_email( $mail ) ) : ?><p>Bestätige deine Zeiten oder trag Feiertage und Urlaub ein. Gratis und ohne Passwort: Wir schicken dir einen Link an <b><?php echo esc_html( ewent_lok_mask( $mail ) ); ?></b>.</p><button type="button" class="btn" id="lklink">Link schicken</button><p class="hznote" style="margin:14px 0 0">Die Adresse stimmt nicht? <a href="mailto:info@ewent.at?subject=<?php echo rawurlencode( 'Lokal: ' . $name ); ?>">Schreib uns</a>.</p><?php else : ?><p>Schreib uns kurz, dann schicken wir dir einen Link, mit dem du deine Zeiten selbst änderst. Gratis.</p><a class="btn" href="mailto:info@ewent.at?subject=<?php echo rawurlencode( 'Lokal: ' . $name ); ?>">Schreib uns</a><?php endif; ?></div></details><?php endif; ?>
</div></div></main>
<?php endif; ?>
<?php get_footer(); ?>
