<?php
$logo = get_template_directory() . '/assets/fesch-logo.png';
$home = ewent_is_home();
$h    = $home ? '' : esc_url( home_url( '/' ) );
?>
<footer>
  <div class="wrap foot">
    <div class="ftop">
      <div class="fbrand"><div class="brand"><?php echo ewent_logo(); ?><div class="by"><span>by</span><?php if ( file_exists( $logo ) ) : ?><span class="logo-tint" role="img" aria-label="fesch."><img class="logo-img" src="<?php echo esc_url( get_template_directory_uri() . '/assets/fesch-logo.png' ); ?>" alt="" loading="lazy" decoding="async"></span><?php else : ?><a href="https://fesch.co.at" style="font-family:var(--serif);font-size:24px;color:inherit;text-decoration:none">fesch.</a><?php endif; ?></div></div>
        <p class="tagl">Was los ist in der Region Krems.<br>Von uns gesammelt, von Veranstaltern ergänzt.</p>
        <div class="fsoc"><?php echo ewent_social( 'fs' ); ?></div>
      </div>
      <?php if ( $home ) : ?><button type="button" class="fcta" data-open-submit>Event eintragen</button><?php else : ?><a class="fcta" href="<?php echo $h; ?>#submit">Event eintragen</a><?php endif; ?>
    </div>
    <div class="fbar">
      <nav class="fmenu" aria-label="Menü"><?php if ( ewent_heu_show() ) : ?><a href="<?php echo esc_url( get_post_type_archive_link( 'ewent_heuriger' ) ); ?>">Heurigenkalender</a><?php endif; ?><?php if ( ewent_lok_show() ) : ?><a href="<?php echo esc_url( get_post_type_archive_link( 'ewent_lokal' ) ); ?>">Lokale</a><?php endif; ?><?php if ( apply_filters( 'ewent_show_newsletter', false ) ) : ?><a href="<?php echo $h; ?>#newsletter">Newsletter</a><?php endif; ?><a href="<?php echo $h; ?>#pakete">Pakete und Preise</a>
      <details class="hs"><summary>Als App speichern</summary><div class="hsb"><div class="hsi"><svg class="appico" viewBox="0 0 120 120" aria-hidden="true"><rect width="120" height="120" rx="27" fill="#1B39E0"/><g transform="translate(26 37) scale(.27)"><path fill="none" stroke="#EAF0FF" stroke-width="34" stroke-linecap="round" stroke-linejoin="round" d="M12 110H92C126 110 146 92 146 60C146 24 118 0 84 0C40 0 10 40 10 98C10 160 46 200 98 200C126 200 150 188 168 162"/><circle cx="234" cy="183" r="32" fill="#FF9DB0"/></g></svg><span>Icon auf dem Homescreen, ohne App Store</span></div><h4>iPhone (Safari)</h4><ol><li>Seite in Safari öffnen</li><li>Unten auf <b>Teilen</b> tippen (Quadrat mit Pfeil)</li><li><b>Zum Home-Bildschirm</b> wählen</li><li>Oben rechts <b>Hinzufügen</b></li></ol><h4>Android (Chrome)</h4><ol><li>Seite in Chrome öffnen</li><li>Oben rechts auf <b>⋮</b> tippen</li><li><b>App installieren</b> oder <b>Zum Startbildschirm hinzufügen</b></li><li>Mit <b>Installieren</b> bestätigen</li></ol></div></details><a href="mailto:info@ewent.at">info@ewent.at</a></nav>
      <nav class="legal" aria-label="Rechtliches"><a href="<?php echo esc_url( ewent_page_url( 'impressum' ) ); ?>">Impressum</a><a href="<?php echo esc_url( ewent_page_url( 'datenschutz' ) ); ?>">Datenschutz</a><a href="<?php echo esc_url( ewent_page_url( 'agb' ) ); ?>">AGB</a><?php if ( ewent_ga_id() ) : ?><button type="button" data-cookie>Cookie-Einstellungen</button><?php endif; ?><?php if ( is_post_type_archive( array( 'ewent_lokal', 'ewent_heuriger' ) ) ) : /* Lizenz: Standorte aus OpenStreetMap, muss sichtbar bleiben */ ?><a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">©&nbsp;OpenStreetMap</a><?php endif; ?></nav>
    </div>
  </div>
</footer>
<?php $lok = ! is_404() && ewent_lok_show() && is_post_type_archive( 'ewent_lokal' ); if ( $lok || ( ewent_heu_show() && is_post_type_archive( 'ewent_heuriger' ) && ! is_404() ) ) : ?>
<div class="dock"><div class="dockbar" style="padding-right:10px"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/></svg><input id="hq" type="text" inputmode="search" enterkeyhint="search" autocomplete="off" placeholder="<?php echo $lok ? 'Lokal oder Ort' : 'Heuriger oder Ort'; ?>" aria-label="<?php echo $lok ? 'Lokal oder Ort suchen' : 'Heurigen oder Ort suchen'; ?>"><button type="button" class="clr" id="hx" aria-label="Suche löschen" hidden>×</button></div></div>
<?php endif; ?>

<?php if ( $home ) : ?>
<div class="toast" id="toast" role="status" hidden></div>
<div class="dock"><button type="button" class="golist off" id="goList"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M6 13l6 6 6-6"/></svg>Alle Events</button><div class="dockbar"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/></svg><input id="q" type="text" inputmode="search" enterkeyhint="search" placeholder="Event, Ort oder Veranstalter" autocomplete="off" aria-label="Suche"><button class="clr" id="qclr" type="button" hidden aria-label="Suche löschen">×</button><button class="plus" data-open-submit aria-label="Event eintragen"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg></button></div></div>

<?php echo ewent_lok_wahl(); ?>
<div class="scrim" id="detailScrim" role="dialog" aria-modal="true" aria-label="Event-Details"><div class="sheet" id="detailSheet"></div></div>
<div class="scrim" id="filterScrim" role="dialog" aria-modal="true" aria-label="Filter"><div class="sheet" id="filterSheet"></div></div>
<div class="scrim" id="regionScrim" role="dialog" aria-modal="true" aria-label="Region"><div class="sheet" id="regionSheet"></div></div>
<div class="scrim" id="submitScrim" role="dialog" aria-modal="true" aria-label="Event eintragen"><div class="sheet"><div class="pad" id="submitPad"></div></div></div>
<?php endif; ?>
<?php wp_footer(); ?>
</body>
</html>
