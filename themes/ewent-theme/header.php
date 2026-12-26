<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<div class="topfarbe" aria-hidden="true"></div>
<div id="banner"></div>
<header>
  <div class="wrap head">
    <a class="wml" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="ewent. Startseite"><?php echo ewent_logo(); ?></a>
    <div class="hr"><?php if ( ewent_is_home() ) : ?><button class="region" id="regionBtn" aria-label="Region wählen"><svg class="ortsym" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21.5c4.6-4.9 7-8.6 7-11.8a7 7 0 1 0-14 0c0 3.2 2.4 6.9 7 11.8z"/><circle cx="12" cy="9.6" r="2.4"/></svg></button><?php else : ?><a class="region" href="<?php echo esc_url( home_url( '/' ) ); ?>"><span class="lang">Alle </span>Events</a><?php endif; ?><a class="hcta" href="<?php echo esc_url( home_url( '/#submit' ) ); ?>"<?php echo ewent_is_home() ? ' data-open-submit' : ''; ?>>Event eintragen</a><a class="ibtn" href="<?php echo esc_url( home_url( '/konto/' ) ); ?>" aria-label="Veranstalter-Login"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 20c1.5-4 4.5-6 8-6s6.5 2 8 6"/></svg></a></div>
  </div>
</header>
