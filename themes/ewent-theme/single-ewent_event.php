<?php
get_header();
while ( have_posts() ) :
	the_post();
	$id    = get_the_ID();
	$dates = function_exists( 'ewent_get_dates' ) ? ewent_get_dates( $id ) : array();
	$m     = function ( $k ) use ( $id ) { return (string) get_post_meta( $id, $k, true ); };
	$place = $m( '_ew_place' ); $town = $m( '_ew_town' ); $cat = $m( '_ew_cat' ); $price = function_exists( 'ewent_price_label' ) ? ewent_price_label( $m( '_ew_price' ) ) : ( $m( '_ew_price' ) ?: 'Frei' );
	$org   = $m( '_ew_org' ); $link = $m( '_ew_link' ); $tier = $m( '_ew_tier' ) ?: 'free'; $end = $m( '_ew_time_end' );
	$dow   = array( 'Sonntag','Montag','Dienstag','Mittwoch','Donnerstag','Freitag','Samstag' );
	$mon   = array( 'Jän','Feb','Mär','Apr','Mai','Jun','Jul','Aug','Sep','Okt','Nov','Dez' );
	$fmt   = function ( $d, $long = true ) use ( $dow, $mon ) { $t = strtotime( $d . ' 12:00' ); return ( $long ? $dow[ (int) gmdate( 'w', $t ) ] . ', ' : '' ) . (int) gmdate( 'j', $t ) . '. ' . $mon[ (int) gmdate( 'n', $t ) - 1 ]; };
	$first = $dates ? $dates[0] : null; $last = $dates ? $dates[ count( $dates ) - 1 ][0] : '';
	$multi = count( $dates ) > 1;
	$today = wp_date( 'Y-m-d' ); $next = null;
	foreach ( $dates as $d ) { if ( $d[0] >= $today ) { $next = $d; break; } }
	$over  = $first && ! $next;
	$next  = $next ?: $first;
	$hours = $next ? $next[1] . ( $end ? ' bis ' . $end : '' ) . ' Uhr' : '';
	$pic   = has_post_thumbnail();
	$cn    = 'Markt' === $cat ? 'Märkte' : $cat;
	$more  = array();
	if ( function_exists( 'ewent_occurrences' ) ) {
		foreach ( ewent_occurrences( array( 'limit' => 500 ) ) as $o ) {
			if ( (int) $o['id'] === $id || $o['cat'] !== $cat || isset( $more[ $o['title'] ] ) ) { continue; }
			$more[ $o['title'] ] = $o;
			if ( count( $more ) > 2 ) { break; }
		}
	}
	wp_localize_script( 'ewent-single', 'EWENT_SINGLE', array( 'id' => $id, 'title' => get_the_title(), 'place' => $place, 'town' => $town, 'dates' => $dates ) );
	?>
<div class="evhead<?php echo $pic ? ' withpic' : ''; ?>"><div class="wrap">
  <a class="back" href="<?php echo esc_url( home_url( '/' ) ); ?>"><span aria-hidden="true">←</span> Alle Events</a>
  <span class="cat"><?php echo esc_html( $cn ); ?><?php echo in_array( $tier, array( 'top', 'premium' ), true ) ? ' · Anzeige' : ''; ?></span>
  <h1><?php the_title(); ?></h1>
</div></div>
<?php if ( ! $pic ) : ?><div class="evart"><?php echo ewent_motif( $cat, get_the_title() ); ?></div><?php endif; ?>
<main class="wrap evpage">
  <?php if ( $pic ) : $credit = $m( '_ew_credit' ) ?: $org; ?><div class="shot"><?php the_post_thumbnail( 'large' ); ?></div><?php if ( $credit ) : ?><p class="credit">Bild: © <?php echo esc_html( $credit ); ?></p><?php endif; endif; ?>
  <div class="evgrid">
  <div class="side">
  <?php if ( $first ) : ?>
  <div class="facts">
    <div><span>Wann</span><b><?php echo esc_html( $multi && $first[0] !== $last ? $fmt( $first[0], false ) . ' – ' . $fmt( $last, false ) : $fmt( $first[0] ) ); ?></b><small><?php echo esc_html( $over ? 'Dieses Event ist vorbei' : ( $multi ? 'Nächster Termin: ' . $fmt( $next[0] ) . ', ' : '' ) . $hours ); ?></small></div>
    <div><span>Wo</span><b><?php echo esc_html( $town ?: $place ); ?></b><?php if ( $town && $place && $place !== $town ) : ?><small><?php echo esc_html( $place ); ?></small><?php endif; ?></div>
    <div><span>Eintritt</span><b><?php echo esc_html( $price ); ?></b><?php if ( $org ) : ?><small>Veranstalter: <?php echo esc_html( $org ); ?></small><?php endif; ?></div>
  </div>
  <?php if ( $multi ) : ?>
  <details class="all"><summary>Alle <?php echo count( $dates ); ?> Termine</summary><div><?php foreach ( $dates as $d ) { echo $d[0] >= $today ? '<a data-kal rel="nofollow" href="' . esc_url( ewent_kal_url( $id, $d ) ) . '" title="In den Kalender eintragen">' . esc_html( $fmt( $d[0] ) . ' · ' . $d[1] . ' Uhr' ) . '</a><br>' : esc_html( $fmt( $d[0] ) . ' · ' . $d[1] . ' Uhr' ) . '<br>'; } ?></div></details>
  <?php endif; ?>
  <?php endif; ?>
  <?php if ( $link ) : ?><a class="btn block" target="_blank" rel="noopener nofollow" href="<?php echo esc_url( $link ); ?>">Tickets / Anmeldung</a><?php endif; ?>
  <div class="dact">
    <button class="btn ghost" id="d_share" data-share type="button">Teilen</button>
    <a class="btn ghost" id="d_cal" data-kal rel="nofollow" href="<?php echo esc_url( ewent_kal_url( $id ) ); ?>">Kalender</a>
    <a class="btn ghost" target="_blank" rel="noopener" href="https://www.google.com/maps/search/?api=1&query=<?php echo rawurlencode( $place . ' ' . $town ); ?>">Anfahrt</a>
  </div>
  </div>
  <div class="text">
  <?php $desc = trim( wp_strip_all_tags( get_the_content() ) ); if ( $desc ) : ?><h2>Worum geht’s?</h2><div class="desc"><?php echo esc_html( $desc ); ?></div><?php endif; ?>
  <?php $fly = (int) $m( '_ew_flyer' ); if ( $fly && wp_attachment_is_image( $fly ) ) : ?><div class="flyer"><h2>Flyer</h2><a href="<?php echo esc_url( wp_get_attachment_url( $fly ) ); ?>" target="_blank" rel="noopener"><?php echo wp_get_attachment_image( $fly, 'large' ); ?></a></div><?php endif; ?>
  </div>
  </div>
  <?php if ( ! $over && 'premium' !== $tier ) :
	$ours = '1' === $m( '_ew_manual' );
	$mine = $ours ? add_query_arg( 'ergaenzen', $id, home_url( '/konto/' ) ) : home_url( '/konto/' ); ?>
  <details class="klapp"><summary>Das ist dein Event?<svg class="pf" viewBox="0 0 14 8" aria-hidden="true"><path d="M1 1l6 6 6-6"/></svg></summary><div><p>Mit Top oder Premium steht es ganz oben und mehr Leute sehen es. Fehlt etwas im Eintrag, kannst du es ergänzen.</p>
	<div class="nav"><a class="btn" href="<?php echo esc_url( add_query_arg( 'hervorheben', $id, home_url( '/konto/' ) ) ); ?>">Hier mehr</a><a class="btn ghost" href="<?php echo esc_url( $mine ); ?>">Ergänzen</a></div></div></details>
  <?php endif; ?>
  <p class="small">Wir suchen Events in der Region heraus und tragen sie ein. Veranstalter können sie ergänzen oder ein fehlendes Event selbst anlegen. Angaben ohne Gewähr, im Zweifel gilt die Auskunft vom Veranstalter.</p>
</main>
<?php if ( ewent_lok_show() && ewent_lok_after( $id ) ) : ?><section class="hnear" id="lkdanach" hidden><div class="wrap"><h2>Danach noch offen</h2><div class="hzr"></div><p class="hznote">Ruf vorher am besten kurz an. <a href="<?php echo esc_url( get_post_type_archive_link( 'ewent_lokal' ) ); ?>">Alle Lokale</a></p></div></section><?php endif; ?>
<?php if ( $more ) : ?>
<section class="more"><div class="wrap"><h2>Das könnte auch passen</h2><ul>
<?php foreach ( $more as $o ) : ?><li><a href="<?php echo esc_url( $o['url'] ); ?>"><b><?php echo esc_html( $o['title'] ); ?></b><?php echo esc_html( $fmt( $o['date'] ) . ' · ' . $o['town'] ); ?></a></li>
<?php endforeach; ?></ul></div></section>
<?php endif; ?>
<?php endwhile; get_footer();
