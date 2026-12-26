<?php
/** Ein Heuriger: heute offen oder zu, alle Zeiten des Jahres, Adresse. Status und Balken rechnet heurige.js mit dem heutigen Datum. */
the_post();
$id   = get_the_ID();
$m    = function ( $k ) use ( $id ) { return trim( (string) get_post_meta( $id, $k, true ) ); };
$town = $m( '_eh_town' );
$muni = $m( '_eh_muni' );
$tal  = $m( '_eh_valley' );
$addr = $m( '_eh_addr' );
$tel  = $m( '_eh_tel' );
$src  = ewent_heu_src( $m( '_eh_source' ) );
$in   = array( $town );
if ( $muni && false === strpos( $muni, $town ) ) {
	$in[] = $muni;
}
if ( $tal && false === strpos( $muni, $tal ) ) {
	$in[] = $tal;
}
$map = 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode( html_entity_decode( get_the_title(), ENT_QUOTES, 'UTF-8' ) . ' ' . ( $addr ?: $town . ' ' . $muni ) );
$sn  = false !== strpos( $src, 'wachaublog.at' ) ? 'Heurigenkalender Weißenkirchen (Wachauwerbung)' : ( false !== strpos( $src, 'heurigenkrustetten' ) ? 'Buschenschankgemeinschaft Krustetten' : 'Heurigenkalender ' . $muni );
get_header(); ?>
<section class="hsh"><div class="wrap"><a class="back" href="<?php echo esc_url( get_post_type_archive_link( 'ewent_heuriger' ) ); ?>"><span aria-hidden="true">←</span> Alle Heurigen</a><h1><?php the_title(); ?></h1><p><?php echo esc_html( implode( ' · ', $in ) ); ?></p></div></section>
<main class="wrap" style="padding-top:0"><div id="hst" class="hstat zu"><b>Ausg’steckt</b><span>Alle Zeiten findest du weiter unten.</span></div>
<div class="hsg"><div>
<div class="hact"><?php if ( $tel ) : ?><a class="btn" href="tel:<?php echo esc_attr( preg_replace( '/^0/', '+43', preg_replace( '/[^\d+]/', '', $tel ) ) ); ?>">Anrufen</a><?php endif; ?><a class="btn ghost" target="_blank" rel="noopener" href="<?php echo esc_url( $map ); ?>">Anfahrt</a></div>
<p class="hinw" id="hin" hidden></p>
<h2 id="hja">Ausg’steckt</h2><div id="hmo"></div>
<details class="all"><summary>Alle Zeiten als Liste</summary><ul class="zl" id="hzl"><?php foreach ( ewent_heu_runs( $id ) as $r ) : ?><li><b><?php echo esc_html( wp_date( 'j. n. Y', strtotime( $r[0] . ' 12:00' ) ) . ' – ' . wp_date( 'j. n. Y', strtotime( $r[1] . ' 12:00' ) ) ); ?></b><span><?php echo esc_html( $r[2] ); ?></span></li><?php endforeach; ?></ul></details>
</div><div>
<h2>Gut zu wissen</h2><dl class="hdl"><div><dt>Adresse</dt><dd><?php echo esc_html( $addr ?: $town . ( $muni && false === strpos( $muni, $town ) ? ', ' . $muni : '' ) ); ?></dd></div><?php if ( $tel ) : ?><div><dt>Telefon</dt><dd><?php echo esc_html( $tel ); ?></dd></div><?php endif; ?><div><dt>Uhrzeit</dt><dd id="huz"></dd></div></dl>
<p class="hznote"><?php if ( $src ) : ?>Quelle: <?php if ( 0 === strpos( $src, 'http' ) ) : ?><a href="<?php echo esc_url( $src ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $sn ); ?></a><?php else : echo esc_html( $src ); endif; ?>. <?php endif; ?>Termine können sich ändern, <?php echo $tel ? 'ruf vor der Fahrt am besten kurz an' : 'frag vor der Fahrt am besten kurz beim Betrieb nach'; ?>.</p>
<?php if ( ewent_heu_public() ) : ?><details class="klapp"><summary>Ist das dein Heuriger?<svg class="pf" viewBox="0 0 14 8" aria-hidden="true"><path d="M1 1l6 6 6-6"/></svg></summary><div><p>Trag Uhrzeit und Ruhetage ein oder korrigier deine Termine. Gratis und ohne Anmeldung.</p><a class="btn ghost" data-heu="" href="mailto:info@ewent.at?subject=<?php echo rawurlencode( 'Heurigentermine: ' . html_entity_decode( get_the_title(), ENT_QUOTES, 'UTF-8' ) ); ?>">Angaben ändern</a></div></details><?php endif; ?>
</div></div></main>
<section class="hnear" id="hnear" hidden><div class="wrap"><h2>In der Nähe offen</h2><div class="hzr"></div></div></section>
<?php get_footer(); ?>
