<?php get_header(); ?>

<section class="hero">
  <div class="wrap">
    <h1>Was ist los in der Region Krems?</h1>
    <div class="hq" id="hq" role="group" aria-label="Schnellwahl"><button type="button" data-t="today">Heute</button><button type="button" data-t="tomorrow">Morgen</button><button type="button" data-t="weekend">Wochenende</button></div>
    <?php echo ewent_skyline(); ?>
  </div>
  <?php echo ewent_donau(); ?>
</section>

<div class="wrap" id="featuredBox"></div>
<main>
<div class="evlist">
<div class="wrap lhead" id="events"><h2 id="listTitle">Alle Events</h2><span id="listCount"></span></div>
<div class="filters">
  <div class="wrap">
    <div class="bar">
      <div class="chips" id="quick" role="group" aria-label="Zeitraum"></div>
      <button class="ibtn dark" id="fopen" aria-label="Filter öffnen"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h10M18 7h2M4 17h2M10 17h10"/><circle cx="16" cy="7" r="2"/><circle cx="8" cy="17" r="2"/></svg><span class="n" id="fcount"></span></button>
    </div>
    <div class="pills" id="pills" hidden></div>
  </div>
</div>

  <div class="wrap">
  <div id="list" class="pending"><noscript><style>#list.pending{min-height:0}</style><?php
	if ( function_exists( 'ewent_occurrences' ) ) {
		echo '<ul>';
		foreach ( ewent_occurrences( array( 'limit' => 60 ) ) as $o ) {
			echo '<li><a href="' . esc_url( $o['url'] ) . '">' . esc_html( $o['date'] . ' · ' . $o['title'] . ' · ' . $o['town'] ) . '</a></li>';
		}
		echo '</ul>';
	}
  ?></noscript></div>
  </div>
</div>
  <div class="wrap">
  <?php if ( ewent_heu_show() ) : ?><a class="hcard" id="hcard" href="<?php echo esc_url( get_post_type_archive_link( 'ewent_heuriger' ) ); ?>"><?php echo ewent_heu_kranz(); ?><div><h2>Heute ausg’steckt</h2><p>Welche Heurigen in der Region Krems offen haben.</p><span class="btn block">Heurigenkalender öffnen</span></div></a><?php endif; ?>
  <div id="longBox"></div><div id="weekBox"></div>
  <?php if ( apply_filters( 'ewent_show_newsletter', false ) ) : ?>
  <section class="nlbox" id="newsletter"><svg class="nlart" viewBox="35 30 276 135" aria-hidden="true"><path d="M-900 150H98V58L173 112L248 58V150H1300M98 58H248"/></svg><div class="nltxt"><span class="label">Newsletter</span><h2>Was ist los?<br>Wir schreiben dir.</h2><p>Unsere Tipps für die Region Krems, direkt in dein Postfach. Kostenlos und jederzeit abbestellbar.</p></div><div class="nlform">
  <?php if ( isset( $_GET['newsletter'] ) && 'bestaetigt' === $_GET['newsletter'] ) : ?>
  <div class="nldone" role="status"><span class="tick" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg></span><h3>Du bist dabei!</h3><p>Ab jetzt bekommst du unsere Tipps für die Region Krems per Mail.</p><a class="btn ghost" href="<?php echo esc_url( home_url( '/' ) ); ?>">Alle Events ansehen <span aria-hidden="true">→</span></a></div>
  <?php else : ?>
  <form class="nlwrap" id="nlform" novalidate><fieldset class="nlint"><legend>Deine Themen <span>optional</span></legend><div class="nlrow"><?php foreach ( ewent_nl_interests() as $k => $label ) : ?><label class="nlchip"><input type="checkbox" name="interests" value="<?php echo esc_attr( $k ); ?>"><span><?php echo esc_html( $label ); ?></span></label><?php endforeach; ?></div></fieldset><div class="nl"><input type="email" id="nlmail" placeholder="Deine E-Mail" aria-label="E-Mail für den Newsletter" autocomplete="email"><button class="btn accent" type="submit">Anmelden</button></div><input type="text" name="website" id="nlhp" tabindex="-1" autocomplete="off" aria-hidden="true" class="hp"></form><small id="nlmsg">Du bekommst gleich eine Mail zum Bestätigen. Mehr dazu in der <a href="<?php echo esc_url( ewent_page_url( 'datenschutz' ) ); ?>" style="color:inherit">Datenschutzerklärung</a>.</small>
  <?php endif; ?></div></section>
  <?php endif; ?>
  <?php $soc = ewent_social(); if ( $soc ) : ?><section class="follow"><h2>Jetzt folgen und nichts verpassen</h2><div class="socs"><?php echo $soc; ?></div></section><?php endif; ?>
  <section class="cats"><h2>Was interessiert dich?</h2><div class="catband" id="catBox"></div></section>
  </div>
  <section class="valleys"><div class="wrap"><h2>Vier Täler, ein Kalender</h2><div class="vline" id="regBox"></div></div></section>

  <section class="missing"><div class="wrap"><h2>Dein Event fehlt?</h2><div><p>Wir suchen laufend, was in der Region los ist. Ist deins noch nicht dabei, leg es gratis an.</p><button type="button" class="btn" data-open-submit>Event gratis eintragen</button></div></div></section>
  <section class="packs wrap" id="pakete">
    <h2>Mehr Aufmerksamkeit für dein Event</h2>
    <p class="lead">Der Eintrag ist gratis. Soll dein Event mehr Leute erreichen, wähle ein Paket pro Event.</p>
    <div class="pgrid" id="packGrid"></div>
  </section>
</main>

<?php get_footer();
