<?php
/** Heurigenkalender: Übersicht nach Tag und Tal. Die Liste baut heurige.js, ohne JavaScript erscheint die einfache Liste. */
$list = ewent_heu_list_data();
$max  = '';
foreach ( $list as $h ) {
	$max = max( $max, end( $h['r'] )[1] );
}
$fehlt = ewent_heu_missing();
get_header(); ?>
<section class="hzh kurz"><div class="wrap"><h1 id="hzt">Wer hat ausg’steckt?</h1><?php echo ewent_lok_tabs( 'heurige' ); ?><?php echo ewent_heu_kranz(); ?></div></section>
<main style="padding-top:0"><div class="hzl"><?php echo ewent_lok_bar(); ?>
<div class="wrap"><p class="lkz"><b id="hzd"></b><span id="hzc" role="status"></span></p><div id="hzo"><noscript><ul><?php foreach ( $list as $h ) : ?><li><a href="<?php echo esc_url( $h['u'] ); ?>"><?php echo esc_html( $h['n'] . ', ' . $h['o'] ); ?></a></li><?php endforeach; ?></ul></noscript></div><p class="hznote">Die Termine stammen aus den Heurigenkalendern der Gemeinden. Sie können sich ändern, ruf vor der Fahrt am besten kurz an.</p><p class="hznote">Gereiht ist in jedem Tal nach Entfernung, ohne deinen Standort ab Krems Zentrum. Kilometer sind Luftlinie, auf die andere Seite der Donau über die nächste Brücke gerechnet. Dein Standort bleibt auf deinem Gerät. Koordinaten: <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">© OpenStreetMap-Mitwirkende</a>.</p><?php if ( $fehlt ) : ?><details class="all hsf"><summary>Wo noch Termine fehlen</summary><div><?php echo esc_html( implode( ', ', $fehlt ) ); ?>. Wir ergänzen laufend.</div></details><?php endif; ?></div></div>
<section class="missing hmiss"><div class="wrap"><h2>Dein Heuriger fehlt?</h2><div><p>Schick uns deine Termine, wir tragen sie ein. Er ist schon da? Dann such ihn oben und tippe ihn an, auf seiner Seite kannst du Uhrzeit und Ruhetage ändern.</p><a class="btn" href="mailto:info@ewent.at?subject=Heurigentermine">Termine schicken</a></div></div></section></main>
<?php ob_start(); ?><div class="days"><label class="dpick" title="Anderes Datum"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3.5" y="5" width="17" height="15.5" rx="3"/><path d="M3.5 10h17M8 2.8V6.5M16 2.8V6.5"/></svg><input type="date" id="dp" min="<?php echo esc_attr( wp_date( 'Y-m-d' ) ); ?>" max="<?php echo esc_attr( $max ); ?>" aria-label="Anderes Datum wählen"></label><div id="days" style="display:contents"></div></div><?php echo ewent_lok_sheet( ob_get_clean() ); ?>
<?php get_footer(); ?>
