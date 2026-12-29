<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'EWENT_THEME_VERSION', '0.24.7' );

add_action( 'after_setup_theme', function () {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'html5', array( 'search-form', 'style', 'script' ) );
} );

/** Google-Analytics-Mess-ID (Einstellung im Admin). Leer = kein Tracking, kein Banner. */
function ewent_ga_id() {
	$id = strtoupper( trim( (string) get_option( 'ewent_ga_id', '' ) ) );
	return preg_match( '/^G-[A-Z0-9]{6,}$/', $id ) ? $id : '';
}

add_action( 'wp_enqueue_scripts', function () {
	$u = get_template_directory_uri() . '/assets/';
	wp_enqueue_style( 'ewent', $u . 'ewent.css', array(), EWENT_THEME_VERSION );
	wp_enqueue_script( 'ewent', $u . 'ewent.js', array(), EWENT_THEME_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
	wp_add_inline_script( 'ewent', 'window.EWENT=' . wp_json_encode( ewent_theme_data() ) . ';', 'before' );
	$ga = ewent_ga_id();
	if ( $ga ) {
		wp_enqueue_script( 'ewent-consent', $u . 'consent.js', array(), EWENT_THEME_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
		wp_add_inline_script( 'ewent-consent', 'window.EWENT_GA=' . wp_json_encode( $ga ) . ';window.EWENT_PRIV=' . wp_json_encode( ewent_page_url( 'datenschutz' ) ) . ';', 'before' );
	}
	wp_register_script( 'ewent-naehe', $u . 'naehe.js', array(), EWENT_THEME_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
	if ( ewent_heu_show() && ! is_404() && ( ( ewent_is_home() && ! ewent_lok_show() ) || ewent_is_heurige() ) ) {
		wp_enqueue_script( 'ewent-heurige', $u . 'heurige.js', array( 'ewent-naehe' ), EWENT_THEME_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
		$d = array();
		if ( ewent_is_home() ) {
			$d['card'] = ewent_heu_card_data();
		} elseif ( is_singular() ) {
			$one       = ewent_heu_row( get_queried_object_id() );
			$d['one']  = $one + array( 'id' => get_queried_object_id() );
			if ( function_exists( 'ewent_rest_heuriger' ) && ewent_heu_public() ) {
				$d['wirt'] = 1;
				wp_enqueue_script( 'ewent-heurige-wirt', $u . 'heurige-wirt.js', array( 'ewent-heurige' ), EWENT_THEME_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
			}
			$d['list'] = array_values( array_filter( ewent_heu_list_data(), function ( $h ) use ( $one ) { return $h['t'] === $one['t'] && $h['u'] !== $one['u']; } ) );
		} else {
			$d['list'] = ewent_heu_list_data();
		}
		wp_add_inline_script( 'ewent-heurige', 'window.EWENT_HEU=' . wp_json_encode( $d ) . ';', 'before' );
	}
	ewent_lok_enqueue( $u );
	if ( is_singular( 'ewent_event' ) || ewent_is_home() ) {
		wp_enqueue_script( 'ewent-kalender', $u . 'kalender.js', array(), EWENT_THEME_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
	}
	if ( is_singular( 'ewent_event' ) ) {
		wp_enqueue_script( 'ewent-single', $u . 'single.js', array(), EWENT_THEME_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
	}
} );

// Die Startseite braucht kein ewent.js-Listing auf anderen Seiten.
add_filter( 'script_loader_tag', function ( $tag, $handle ) {
	return $tag;
}, 10, 2 );

function ewent_theme_data() {
	$events = ( ewent_is_home() && function_exists( 'ewent_occurrences' ) ) ? ewent_occurrences( array( 'limit' => 500 ) ) : array();
	return array(
		'rest'   => esc_url_raw( rest_url( 'ewent/v1/' ) ),
		'home'   => home_url( '/' ),
		'config' => array(
			'btxt' => (string) get_option( 'ewent_banner_text', '' ),
			'blink' => (string) get_option( 'ewent_banner_link', '' ),
			'wk'   => ewent_picks(),
			'bald' => array_values( ewent_regions_bald() ),
			'top'  => ewent_top_titles(),
			'paid' => function_exists( 'ewent_paid_on' ) && ewent_paid_on(),
			'prem' => function_exists( 'ewent_packs_on' ) && in_array( 'premium', ewent_packs_on(), true ),
			'lokp' => function_exists( 'ewent_lok_paid_on' ) && ewent_lok_paid_on() ? array_values( ewent_lok_packs() ) : array(),
			'lokl' => (string) get_post_type_archive_link( 'ewent_lokal' ),
			'ts'   => ( function_exists( 'ewent_turnstile_on' ) && ewent_turnstile_on() ) ? EWENT_TURNSTILE_SITE : '',
		),
		'events' => $events,
	);
}

add_action( 'wp_head', function () {
	$i = get_template_directory_uri() . '/assets/icons/';
	$fo = get_template_directory_uri() . '/assets/fonts/';
	foreach ( array( 'funnel-display-latin-wght-normal', 'funnel-sans-latin-wght-normal' ) as $fn ) {
		echo '<link rel="preload" href="' . esc_url( $fo . $fn . '.woff2' ) . '" as="font" type="font/woff2" crossorigin>' . "\n";
	}
	echo '<meta name="theme-color" content="#1B39E0">' . "\n";
	echo '<link rel="icon" type="image/png" sizes="32x32" href="' . esc_url( $i . 'favicon-32.png?ver=' . EWENT_THEME_VERSION ) . '">' . "\n";
	echo '<link rel="icon" type="image/png" sizes="64x64" href="' . esc_url( $i . 'favicon-64.png?ver=' . EWENT_THEME_VERSION ) . '">' . "\n";
	if ( ! function_exists( 'ewent_seo_meta' ) ) {
		echo '<meta property="og:image" content="' . esc_url( $i . 'og-image.png?ver=' . EWENT_THEME_VERSION ) . '">' . "\n";
	}
	echo '<link rel="apple-touch-icon" sizes="180x180" href="' . esc_url( $i . 'apple-touch-icon.png?ver=' . EWENT_THEME_VERSION ) . '">' . "\n";
	echo '<link rel="manifest" href="' . esc_url( home_url( '/ewent-manifest.json' ) ) . '">' . "\n";
	echo '<meta name="apple-mobile-web-app-capable" content="yes">' . "\n";
	echo '<meta name="apple-mobile-web-app-title" content="ewent.">' . "\n";
}, 1 );

/** Web-App-Manifest unter /ewent-manifest.json (ohne Rewrite-Regeln). */
add_action( 'init', function () {
	$path = wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '', PHP_URL_PATH );
	if ( ! $path || ! str_ends_with( $path, '/ewent-manifest.json' ) ) {
		return;
	}
	$i = get_template_directory_uri() . '/assets/icons/';
	header( 'Content-Type: application/manifest+json; charset=utf-8' );
	echo wp_json_encode( array(
		'name'             => 'ewent.',
		'short_name'       => 'ewent.',
		'description'      => 'Veranstaltungen in der Region Krems',
		'start_url'        => home_url( '/' ),
		'scope'            => home_url( '/' ),
		'display'          => 'standalone',
		'background_color' => '#1B39E0',
		'theme_color'      => '#1B39E0',
		'lang'             => 'de-AT',
		'icons'            => array(
			array( 'src' => $i . 'icon-192.png?ver=' . EWENT_THEME_VERSION, 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any' ),
			array( 'src' => $i . 'icon-512.png?ver=' . EWENT_THEME_VERSION, 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any' ),
			array( 'src' => $i . 'icon-512-maskable.png?ver=' . EWENT_THEME_VERSION, 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable' ),
		),
	), JSON_UNESCAPED_SLASHES );
	exit;
} );

/** Heurigenbereich sichtbar? (Schalter im Plugin, siehe includes/heurige.php) */
function ewent_heu_show() {
	return function_exists( 'ewent_heu_visible' ) && ewent_heu_visible();
}

/** Lokale sichtbar? (Schalter im Plugin, siehe includes/lokale.php) */
function ewent_lok_show() {
	return function_exists( 'ewent_lok_visible' ) && ewent_lok_visible();
}

/** lokale.js mit den Daten, die die jeweilige Seite braucht. E-Mail-Adressen sind nie dabei. */
function ewent_lok_enqueue( $u ) {
	if ( is_404() || ! ewent_lok_show() ) {
		return;
	}
	$d = array();
	if ( ewent_is_home() ) {
		$d['card'] = ewent_lok_card_data( ewent_heu_show() );
	} elseif ( is_post_type_archive( 'ewent_lokal' ) ) {
		$d['list'] = array_map( 'ewent_lok_js', ewent_lokale() );
		$d['kauf'] = ewent_lok_paid_on() ? home_url( '/#lokalpakete' ) : '';
	} elseif ( is_singular( 'ewent_lokal' ) ) {
		$id = get_queried_object_id();
		if ( 'ja' === ewent_lok_wirt_mode() ) {
			wp_enqueue_script( 'ewent-lokale-wirt', $u . 'lokale-wirt.js', array(), EWENT_THEME_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
			wp_add_inline_script( 'ewent-lokale-wirt', 'window.EWENT_LOKW=' . wp_json_encode( array( 'x' => ewent_lok_wirt_data( $id ), 't' => sanitize_text_field( wp_unslash( $_GET['wirt'] ) ), 'gilt' => EWENT_LOK_GILT ) ) . ';', 'before' );
			return;
		}
		$d['one'] = ewent_lok_js( ewent_lok_row( $id ) ) + array( 'id' => $id );
	} elseif ( is_singular( 'ewent_event' ) ) {
		$d['after'] = ewent_lok_after( get_queried_object_id() );
		if ( ! $d['after'] ) {
			return;
		}
	} else {
		return;
	}
	wp_enqueue_script( 'ewent-lokale', $u . 'lokale.js', array( 'ewent', 'ewent-naehe' ), EWENT_THEME_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
	wp_add_inline_script( 'ewent-lokale', 'window.EWENT_LOK=' . wp_json_encode( $d ) . ';', 'before' );
}

/** Umschalter Heurige | Lokale im Kopf beider Übersichten. */
function ewent_lok_tabs( $an ) {
	if ( ! ewent_heu_show() || ! ewent_lok_show() ) {
		return '';
	}
	$heu = 'heurige' === $an;
	return '<a class="lkt" id="' . ( $heu ? 'zul' : 'zuh' ) . '" href="' . esc_url( get_post_type_archive_link( $heu ? 'ewent_lokal' : 'ewent_heuriger' ) ) . '">' . ( $heu ? 'Lieber ins Lokal?' : 'Lieber zum Heurigen?' ) . '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></a>';
}

/** Heurigenkranz am Arm: feste Zeichnung, heurige.js lässt ihn einhängen und auspendeln. */
function ewent_heu_kranz() {
	return '<svg class="kr" viewBox="35 4 276 152" aria-hidden="true"><path class="ka" d="M-900 150H62C82 150 89 143 89 128V58C89 34 112 16 146 16H186C196 16 200 20 200 28"/><path class="kb" d="M89 128C89 143 96 150 116 150H1300"/><g class="kg"><path d="M200 28V55M231 86A31 31 0 1 1 169 86A31 31 0 1 1 231 86M211 86A11 11 0 1 1 189 86A11 11 0 1 1 211 86M205.5 76.5L215.5 59.2M211 86L231 86M205.5 95.5L215.5 112.8M194.5 95.5L184.5 112.8M189 86L169 86M194.5 76.5L184.5 59.2M213.6 58.1L217.4 38.8M215.5 59.2L226 41M217.3 60.3L232.2 47.3M230.9 83.8L249.6 77.4M231 86L252 86M230.9 88.2L249.6 94.6M217.3 111.7L232.2 124.7M215.5 112.8L226 131M213.6 113.9L217.4 133.2M186.4 113.9L182.6 133.2M184.5 112.8L174 131M182.7 111.7L167.8 124.7M169.1 88.2L150.4 94.6M169 86L148 86M169.1 83.8L150.4 77.4M182.7 60.3L167.8 47.3M184.5 59.2L174 41M186.4 58.1L182.6 38.8"/></g></svg>';
}

/** Zeile wie auf der Startseite: schnelle Auswahl, rechts das Filter-Symbol, darunter die gewählten Filter. */
function ewent_lok_bar() {
	return '<div class="hzf"><div class="wrap"><div class="bar"><div class="chips" id="quick" role="group" aria-label="Wann"></div><button type="button" class="ibtn dark" id="fopen" aria-label="Filter öffnen" aria-haspopup="dialog"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h10M18 7h2M4 17h2M10 17h10"/><circle cx="16" cy="7" r="2"/><circle cx="8" cy="17" r="2"/></svg><span class="n" id="fcount"></span></button></div><div class="pills" id="pills" hidden></div></div></div>';
}

/** Fenster mit allen Filtern. $wann und $was sind fertige Bausteine der jeweiligen Seite. */
function ewent_lok_sheet( $wann, $was = '' ) {
	return '<div class="scrim" id="lfScrim" role="dialog" aria-modal="true" aria-labelledby="lfT"><div class="sheet lfs"><div class="pad"><div class="sheet-top"><h2 id="lfT">Filter</h2><button class="x" type="button" aria-label="Schließen">×</button></div><section class="fgroup"><h3>Wann?</h3>' . $wann . '</section>' . $was . '<section class="fgroup"><h3>Wo?</h3><div id="lfo"></div></section></div><div class="stickybtns"><button type="button" class="btn ghost" id="lfr">Zurücksetzen</button><button type="button" class="btn accent" id="lfs"></button></div></div></div>';
}

const EWENT_KRANZ = 'M46 32A14 14 0 1 1 18 32A14 14 0 1 1 46 32M36.5 32A4.5 4.5 0 1 1 27.5 32A4.5 4.5 0 1 1 36.5 32M34.2 28.1L39 19.9M36.5 32L46 32M34.2 35.9L39 44.1M29.8 35.9L25 44.1M27.5 32L18 32M29.8 28.1L25 19.9M37.9 19.3L42.4 7.9M40 20.5L47.6 11M45.9 30.8L58 29M45.9 33.2L58 35M40 43.5L47.6 53M37.9 44.7L42.4 56.1M26.1 44.7L21.6 56.1M24 43.5L16.4 53M18.1 33.2L6 35M18.1 30.8L6 29M24 20.5L16.4 11M26.1 19.3L21.6 7.9';
const EWENT_SCHUESSEL = 'M4 54H60M8 30H56C56 44 46 54 32 54C18 54 8 44 8 30ZM24 22C19 17 29 13 24 8M40 22C35 17 45 13 40 8';

/** Auswahl „Was möchtest du sehen?“ beim Antippen des Streifens, nur wenn es Heurige und Lokale gibt. */
function ewent_lok_wahl() {
	if ( ! ewent_heu_show() || ! ewent_lok_show() ) {
		return '';
	}
	$p = '<svg class="p" viewBox="0 0 12 20" aria-hidden="true"><path d="M2 2L10 10L2 18"/></svg>';
	return '<div class="scrim" id="wahlScrim" role="dialog" aria-modal="true" aria-labelledby="wahlT"><div class="sheet"><div class="sheet-top"><h2 id="wahlT">Was möchtest du sehen?</h2><button class="x" type="button" aria-label="Schließen">×</button></div><div class="wahl"><a href="' . esc_url( get_post_type_archive_link( 'ewent_heuriger' ) ) . '"><svg class="s" viewBox="0 0 64 64" aria-hidden="true"><path d="' . EWENT_KRANZ . '"/></svg><span><b>Heurige</b><i id="wzh"></i></span>' . $p . '</a><a href="' . esc_url( get_post_type_archive_link( 'ewent_lokal' ) ) . '"><svg class="s" viewBox="0 0 64 64" aria-hidden="true"><path d="' . EWENT_SCHUESSEL . '"/></svg><span><b>Lokale</b><i id="wzl"></i></span>' . $p . '</a></div></div></div>';
}

/** Streifen „Wer hat jetzt offen?“ mit Kranz und Schüssel. Gibt es beides, öffnet er die Auswahl, sonst führt er direkt zu den Lokalen. */
function ewent_lok_strip() {
	$heu = ewent_heu_show();
	$ic  = function ( $d ) { return '<i><svg viewBox="0 0 64 64" aria-hidden="true"><path d="' . $d . '"/></svg></i>'; };
	return '<div class="wrap"><a class="hstrip beide" id="hcard" href="' . esc_url( get_post_type_archive_link( 'ewent_lokal' ) ) . '"><span class="paar">' . ( $heu ? $ic( EWENT_KRANZ ) : '' ) . $ic( EWENT_SCHUESSEL ) . '</span><div><h2>Wer hat jetzt offen?</h2><p>' . ( $heu ? 'Heurige und Lokale' : 'Lokale in der Region' ) . '</p></div><svg class="hp1" viewBox="0 0 12 20" aria-hidden="true"><path d="M2 2L10 10L2 18"/></svg></a></div>';
}

/** Streifen unter dem Header der Startseite: nur Heurige „Heute ausg’steckt“, mit Lokalen „Wer hat jetzt offen?“. Den aktuellen Text setzt JavaScript ein. */
function ewent_heu_strip() {
	if ( ewent_lok_show() ) {
		return ewent_lok_strip();
	}
	if ( ! ewent_heu_show() ) {
		return '';
	}
	return '<div class="wrap"><a class="hstrip" id="hcard" href="' . esc_url( get_post_type_archive_link( 'ewent_heuriger' ) ) . '"><svg class="hk" viewBox="3 5 58 54" aria-hidden="true"><path d="' . EWENT_KRANZ . '"/></svg><div><h2>Heurigenkalender</h2><p>Wer hat wann ausg’steckt?</p></div><svg class="hp1" viewBox="0 0 12 20" aria-hidden="true"><path d="M2 2L10 10L2 18"/></svg></a></div>';
}

/** Pfad zu einer rechtlichen Seite (oder #), falls vorhanden. */
function ewent_page_url( $slug ) {
	$p = get_page_by_path( $slug );
	return $p ? get_permalink( $p ) : home_url( '/' . $slug . '/' );
}

/** Beim Aktivieren: Impressum, Datenschutz, AGB als Seiten anlegen (Entwurf-Texte, Platzhalter in [eckigen Klammern]). */
add_action( 'after_switch_theme', function () {
	$file = get_template_directory() . '/inc/legal.json';
	if ( ! file_exists( $file ) ) {
		return;
	}
	$pages = json_decode( file_get_contents( $file ), true );
	foreach ( (array) $pages as $slug => $pg ) {
		if ( get_page_by_path( $slug ) ) {
			continue;
		}
		wp_insert_post( array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_name'    => $slug,
			'post_title'   => $pg['title'],
			'post_content' => $pg['html'] . '<p><em>Entwurf. Angaben in [eckigen Klammern] müssen noch ergänzt und die Texte rechtlich geprüft werden.</em></p>',
		) );
	}
	flush_rewrite_rules();
} );

/** Wochenempfehlung: eine Zeile pro Tipp, "Event-Titel | kurzer Satz". */
function ewent_top_titles() {
	$raw = trim( (string) get_option( 'ewent_top', '' ) );
	return array_values( array_filter( array_map( 'trim', preg_split( '/\r?\n/', $raw ) ) ) );
}

function ewent_picks() {
	$out = array();
	foreach ( preg_split( '/\r?\n/', (string) get_option( 'ewent_picks', '' ) ) as $line ) {
		$p = array_map( 'trim', explode( '|', $line, 2 ) );
		if ( '' !== $p[0] ) {
			$out[] = array( $p[0], $p[1] ?? '' );
		}
	}
	return $out;
}

/** Instagram-Adresse der Region Krems. Die frühere Standardadresse (ewent.at) wird automatisch ersetzt, eine selbst eingetragene bleibt. */
function ewent_ig_url() {
	$u = (string) get_option( 'ewent_ig', 'https://www.instagram.com/ewent.krems' );
	return in_array( rtrim( $u, '/' ), array( 'https://www.instagram.com/ewent.at', 'https://instagram.com/ewent.at' ), true ) ? 'https://www.instagram.com/ewent.krems' : $u;
}

/** Einstellungsseite "Startseite" unter dem ewent.-Menü. */
add_action( 'admin_menu', function () {
	add_submenu_page( 'edit.php?post_type=ewent_event', 'Startseite', 'Startseite', 'manage_options', 'ewent-home', function () {
		if ( isset( $_POST['ewent_home_nonce'] ) && wp_verify_nonce( $_POST['ewent_home_nonce'], 'ewent_home' ) && current_user_can( 'manage_options' ) ) {
			update_option( 'ewent_banner_text', sanitize_text_field( wp_unslash( $_POST['banner_text'] ?? '' ) ) );
			update_option( 'ewent_banner_link', sanitize_text_field( wp_unslash( $_POST['banner_link'] ?? '' ) ) );
			update_option( 'ewent_ig', esc_url_raw( wp_unslash( $_POST['ig'] ?? '' ) ) );
			update_option( 'ewent_fb', esc_url_raw( wp_unslash( $_POST['fb'] ?? '' ) ) );
			update_option( 'ewent_top', sanitize_textarea_field( wp_unslash( $_POST['top'] ?? '' ) ) );
			update_option( 'ewent_picks', sanitize_textarea_field( wp_unslash( $_POST['picks'] ?? '' ) ) );
			echo '<div class="notice notice-success"><p>Gespeichert.</p></div>';
		}
		?>
		<div class="wrap"><h1>Startseite</h1>
		<form method="post"><?php wp_nonce_field( 'ewent_home', 'ewent_home_nonce' ); ?>
		<h2>Banner oben</h2>
		<p>Leer lassen = kein Banner.</p>
		<p><label>Text<br><input type="text" class="large-text" name="banner_text" value="<?php echo esc_attr( get_option( 'ewent_banner_text', '' ) ); ?>"></label></p>
		<p><label>Suchbegriff beim Antippen (z. B. Advent)<br><input type="text" class="regular-text" name="banner_link" value="<?php echo esc_attr( get_option( 'ewent_banner_link', '' ) ); ?>"></label></p>
		<h2>Social Media</h2>
		<p>Ganze Adresse mit https://. Leer lassen = Kanal wird nicht angezeigt.</p>
		<p><label>Instagram<br><input type="url" class="regular-text" name="ig" value="<?php echo esc_attr( ewent_ig_url() ); ?>"></label></p>
		<p><label>Facebook<br><input type="url" class="regular-text" name="fb" value="<?php echo esc_attr( get_option( 'ewent_fb', 'https://www.facebook.com/share/1JnMTqeywW/' ) ); ?>"></label></p>
		<h2>Unsere Tipps (4 Stück)</h2>
		<p>Eine Zeile pro Event, es reicht ein Teil des Titels. Vergangene Tipps verschwinden von selbst, freie Plätze füllen die nächsten Events auf.</p>
		<p><textarea name="top" rows="4" class="large-text code"><?php echo esc_textarea( implode( "\n", ewent_top_titles() ) ); ?></textarea></p>
		<h2>Wochenempfehlung</h2>
		<p>Eine Zeile pro Tipp: <code>Event-Titel | kurzer Satz</code>. Der Titel muss genau so heißen wie das Event.</p>
		<p><textarea name="picks" rows="6" class="large-text code"><?php echo esc_textarea( get_option( 'ewent_picks', '' ) ); ?></textarea></p>
		<?php submit_button( 'Speichern' ); ?></form></div>
		<?php
	} );
} );

/** Startseite, Events-Archiv oder eine Seite mit dem Slug "events" zeigen die volle Event-Ansicht. */
function ewent_is_home() {
	if ( get_query_var( 'ewent_konto' ) ) {
		return false;
	}
	return is_front_page() || is_post_type_archive( 'ewent_event' ) || is_page( 'events' );
}

add_filter( 'template_include', function ( $t ) {
	if ( is_page( 'events' ) && ! is_front_page() ) {
		return get_template_directory() . '/front-page.php';
	}
	return $t;
} );

/** Rechtstexte bei neuer Theme-Version aus inc/legal.json in die Seiten übernehmen. */
add_action( 'init', function () {
	if ( get_option( 'ewent_legal_ver' ) === EWENT_THEME_VERSION ) {
		return;
	}
	$file = get_template_directory() . '/inc/legal.json';
	if ( file_exists( $file ) ) {
		foreach ( (array) json_decode( file_get_contents( $file ), true ) as $slug => $pg ) {
			$page = get_page_by_path( $slug );
			if ( $page ) {
				wp_update_post( array( 'ID' => $page->ID, 'post_title' => $pg['title'], 'post_content' => $pg['html'] . ( false !== strpos( $pg['html'], '[' ) ? '<p><em>Entwurf. Angaben in [eckigen Klammern] müssen noch ergänzt und die Texte rechtlich geprüft werden.</em></p>' : '' ) ) );
			}
		}
	}
	update_option( 'ewent_legal_ver', EWENT_THEME_VERSION );
} );


/** AGB: der Hinweis auf die Startaktion verschwindet, sobald die Bezahlpakete eingeschaltet sind. */
add_filter( 'the_content', function ( $c ) {
	return is_page( 'agb' ) && function_exists( 'ewent_paid_on' ) && ewent_paid_on() ? str_replace( '; beides ist während der Startaktion bereits im Gratis-Eintrag enthalten', '', $c ) : $c;
} );

/** Haftung für Inhalte und Bildrechte: wird an Impressum und AGB angehängt (auch bei schon bestehenden Seiten). */
add_filter( 'the_content', function ( $c ) {
	if ( ! is_page( array( 'impressum', 'agb', 'datenschutz' ) ) || false !== strpos( $c, 'ewent-haftung' ) ) {
		return $c;
	}
	return $c . '<div class="ewent-haftung"><h4>Haftung für Inhalte und Bildrechte</h4>'
		. '<p>Wir suchen Veranstaltungen in der Region heraus und tragen sie nach bestem Wissen ein. Veranstalter können diese Einträge ergänzen oder fehlende Veranstaltungen selbst anlegen. Alle Angaben ohne Gewähr auf Richtigkeit, Aktualität und Vollständigkeit; im Zweifel gilt die Auskunft des Veranstalters. Für Texte und Bilder, die Veranstalter selbst eintragen oder hochladen, sind die Veranstalter verantwortlich.</p>'
		. '<p>Bildnachweis: Ist beim Event kein Urheber angegeben, wird der Veranstalter als Bildquelle genannt. Wer eine Rechtsverletzung vermutet, schreibt bitte an <a href="mailto:info@ewent.at">info@ewent.at</a>. Wir prüfen den Hinweis und entfernen Inhalte, wenn nötig, rasch.</p>'
		. '<p>Für Inhalte externer Seiten (z. B. Ticket-Links) sind allein deren Betreiber verantwortlich.</p></div>';
} );


/* ------------------------------------------------------------------
 * Donau-Design: Logo und Krems-Skyline als Linie (Farbe = currentColor).
 * ------------------------------------------------------------------ */

/** Wortmarke. Der Punkt bleibt immer rosa. */
function ewent_logo( $class = 'wm' ) {
	return '<svg class="' . esc_attr( $class ) . '" viewBox="-6 -96 1062 312" role="img" aria-label="ewent."><path fill="none" stroke="currentColor" stroke-width="30" stroke-linecap="round" stroke-linejoin="round" d="M12 110H92C126 110 146 92 146 60C146 24 118 0 84 0C40 0 10 40 10 98C10 160 46 200 98 200C160 200 200 130 216 0C206 90 214 200 266 200C314 200 326 120 328 36C330 120 342 200 390 200C440 200 456 100 452 0C456 60 474 110 520 110H590C624 110 644 92 644 60C644 24 616 0 582 0C538 0 508 40 508 98C508 160 544 200 596 200C658 200 700 130 714 0V200V104C714 40 744 0 792 0C838 0 854 34 854 84V140C854 180 872 200 902 200C936 200 950 174 950 138V-80M898 0H1002"/><circle cx="1026" cy="185" r="30" fill="#FF9DB0"/></svg>';
}

/** Linien-Motiv pro Bereich (gleiche Zeichendaten wie MOTIF in ewent.js, siehe marke/ewent-symbole-donau.md). */
function ewent_motif( $cat, $title = '' ) {
	$m = array(
		'Musik' => 'M-900 150H112C140 150 146 138 146 122C146 106 104 102 104 128C104 154 146 150 146 122V44H226V112C226 96 184 92 184 118C184 144 226 140 226 112C226 140 234 150 256 150H1300',
		'Markt' => 'M-900 150H112V96H90L173 40L256 96H234V150H1300M152 150V122C152 100 194 100 194 122V150',
		'Wein' => 'M-900 150H140C158 150 164 144 164 130V108C140 104 132 84 134 42H212C214 84 206 104 182 108V130C182 144 188 150 206 150H1300M136 70H210',
		'Kulinarik' => 'M-900 150H173C213 150 241 124 241 88H105C105 124 133 150 173 150H1300M151 68C139 56 163 44 151 32M195 68C183 56 207 44 195 32',
		'Kultur' => 'M-900 150H106V100C106 34 240 34 240 100V150H1300M144 150V108C144 76 202 76 202 108V150',
		'Fest' => 'M-900 150H146C166 150 173 140 173 118V96M173 118C173 140 180 150 200 150H1300M173 66V34M195 74L218 52M151 74L128 52M203 94H236M143 94H110',
		'Sonstiges' => 'M-900 150H120C158 150 186 146 186 130C186 116 160 122 160 106C160 98 173 98 173 88M166 97L173 87L180 97ZM186 130C186 146 200 150 230 150H1300M207 49A34 38 0 1 1 139 49A34 38 0 1 1 207 49',
		'Sport' => 'M-900 150H103C123 150 130 143 130 128V42H226L205 70L226 98H130V128C130 143 137 150 157 150H1300',
		'Familie' => 'M-900 150H104V130C104 90 172 90 172 130V150H192V140C192 112 240 112 240 140V150H1300M158 66A20 20 0 1 1 118 66A20 20 0 1 1 158 66M230 93A14 14 0 1 1 202 93A14 14 0 1 1 230 93',
	);
	$k = ( ! in_array( $cat, array( 'Kulinarik', 'Familie' ), true ) && preg_match( '/silvester|feuerwerk|jahreswechsel|stadtfest/i', $title ) ) ? 'Fest' : ( isset( $m[ $cat ] ) ? $cat : 'Kultur' );
	return '<svg viewBox="35 -14 276 190" preserveAspectRatio="xMidYMax meet" aria-hidden="true"><path d="' . $m[ $k ] . '"/></svg>';
}

/** Startseite auch als /events/ erkennen: Klasse fuer die Styles der unteren Suchleiste. */
add_filter( 'body_class', function ( $c ) {
	if ( ewent_is_home() ) {
		$c[] = 'ewhome';
	}
	return $c;
} );

/** Social-Media-Kanäle: Links unter Einstellungen > Startseite, leeres Feld = Kanal wird nicht gezeigt. Icons: Simple Icons (CC0). */
function ewent_social( $class = 'soc' ) {
	$n = array(
		'Instagram' => array( ewent_ig_url(), 'M7.0301.084c-1.2768.0602-2.1487.264-2.911.5634-.7888.3075-1.4575.72-2.1228 1.3877-.6652.6677-1.075 1.3368-1.3802 2.127-.2954.7638-.4956 1.6365-.552 2.914-.0564 1.2775-.0689 1.6882-.0626 4.947.0062 3.2586.0206 3.6671.0825 4.9473.061 1.2765.264 2.1482.5635 2.9107.308.7889.72 1.4573 1.388 2.1228.6679.6655 1.3365 1.0743 2.1285 1.38.7632.295 1.6361.4961 2.9134.552 1.2773.056 1.6884.069 4.9462.0627 3.2578-.0062 3.668-.0207 4.9478-.0814 1.28-.0607 2.147-.2652 2.9098-.5633.7889-.3086 1.4578-.72 2.1228-1.3881.665-.6682 1.0745-1.3378 1.3795-2.1284.2957-.7632.4966-1.636.552-2.9124.056-1.2809.0692-1.6898.063-4.948-.0063-3.2583-.021-3.6668-.0817-4.9465-.0607-1.2797-.264-2.1487-.5633-2.9117-.3084-.7889-.72-1.4568-1.3876-2.1228C21.2982 1.33 20.628.9208 19.8378.6165 19.074.321 18.2017.1197 16.9244.0645 15.6471.0093 15.236-.005 11.977.0014 8.718.0076 8.31.0215 7.0301.0839m.1402 21.6932c-1.17-.0509-1.8053-.2453-2.2287-.408-.5606-.216-.96-.4771-1.3819-.895-.422-.4178-.6811-.8186-.9-1.378-.1644-.4234-.3624-1.058-.4171-2.228-.0595-1.2645-.072-1.6442-.079-4.848-.007-3.2037.0053-3.583.0607-4.848.05-1.169.2456-1.805.408-2.2282.216-.5613.4762-.96.895-1.3816.4188-.4217.8184-.6814 1.3783-.9003.423-.1651 1.0575-.3614 2.227-.4171 1.2655-.06 1.6447-.072 4.848-.079 3.2033-.007 3.5835.005 4.8495.0608 1.169.0508 1.8053.2445 2.228.408.5608.216.96.4754 1.3816.895.4217.4194.6816.8176.9005 1.3787.1653.4217.3617 1.056.4169 2.2263.0602 1.2655.0739 1.645.0796 4.848.0058 3.203-.0055 3.5834-.061 4.848-.051 1.17-.245 1.8055-.408 2.2294-.216.5604-.4763.96-.8954 1.3814-.419.4215-.8181.6811-1.3783.9-.4224.1649-1.0577.3617-2.2262.4174-1.2656.0595-1.6448.072-4.8493.079-3.2045.007-3.5825-.006-4.848-.0608M16.953 5.5864A1.44 1.44 0 1 0 18.39 4.144a1.44 1.44 0 0 0-1.437 1.4424M5.8385 12.012c.0067 3.4032 2.7706 6.1557 6.173 6.1493 3.4026-.0065 6.157-2.7701 6.1506-6.1733-.0065-3.4032-2.771-6.1565-6.174-6.1498-3.403.0067-6.156 2.771-6.1496 6.1738M8 12.0077a4 4 0 1 1 4.008 3.9921A3.9996 3.9996 0 0 1 8 12.0077' ),
		'Facebook'  => array( get_option( 'ewent_fb', 'https://www.facebook.com/share/1JnMTqeywW/' ), 'M9.101 23.691v-7.98H6.627v-3.667h2.474v-1.58c0-4.085 1.848-5.978 5.858-5.978.401 0 .955.042 1.468.103a8.68 8.68 0 0 1 1.141.195v3.325a8.623 8.623 0 0 0-.653-.036 26.805 26.805 0 0 0-.733-.009c-.707 0-1.259.096-1.675.309a1.686 1.686 0 0 0-.679.622c-.258.42-.374.995-.374 1.752v1.297h3.919l-.386 2.103-.287 1.564h-3.246v8.245C19.396 23.238 24 18.179 24 12.044c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.628 3.874 10.35 9.101 11.647Z' ),
	);
	$o = '';
	foreach ( $n as $name => $x ) {
		if ( $x[0] ) {
			$o .= '<a class="' . esc_attr( $class ) . '" href="' . esc_url( $x[0] ) . '" target="_blank" rel="noopener"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="' . $x[1] . '"/></svg><span>' . esc_html( $name ) . '</span></a>';
		}
	}
	return $o;
}

/** Zwei Donau-Linien unter der Skyline, über die ganze Breite. Bewegung: CSS. */
function ewent_donau() {
	$w = 'M0 8C35.5 1.7 62.0 1.7 97.5 8C133.0 14.3 159.5 14.3 195 8C230.5 1.7 257.0 1.7 292.5 8C328.0 14.3 354.5 14.3 390 8C425.5 1.7 452.0 1.7 487.5 8C523.0 14.3 549.5 14.3 585 8C620.5 1.7 647.0 1.7 682.5 8C718.0 14.3 744.5 14.3 780 8C815.5 1.7 842.0 1.7 877.5 8C913.0 14.3 939.5 14.3 975 8C1010.5 1.7 1037.0 1.7 1072.5 8C1108.0 14.3 1134.5 14.3 1170 8C1205.5 1.7 1232.0 1.7 1267.5 8C1303.0 14.3 1329.5 14.3 1365 8C1400.5 1.7 1427.0 1.7 1462.5 8C1498.0 14.3 1524.5 14.3 1560 8C1595.5 1.7 1622.0 1.7 1657.5 8C1693.0 14.3 1719.5 14.3 1755 8C1790.5 1.7 1817.0 1.7 1852.5 8C1888.0 14.3 1914.5 14.3 1950 8C1985.5 1.7 2012.0 1.7 2047.5 8C2083.0 14.3 2109.5 14.3 2145 8C2180.5 1.7 2207.0 1.7 2242.5 8C2278.0 14.3 2304.5 14.3 2340 8';
	return '<div class="donau" aria-hidden="true"><svg class="wv" viewBox="0 0 2340 16"><path d="' . $w . '"/></svg><svg class="wv w2" viewBox="0 0 2340 16"><path d="' . $w . '"/></svg></div>';
}

/** Skyline: Steinertor, Dom der Wachau, Piaristenkirche, Göttweig, darunter die Donau. */
function ewent_skyline() {
	// Der rosa Punkt zeichnet die Stadt, fliegt hoch und wird zur Sonne. Darunter fließt die Donau in zwei Linien (CSS).
	// Ohne JS oder bei „Bewegung reduzieren“ steht das fertige Bild da.
	return '<svg class="skyline" id="sky" viewBox="0 0 390 152" aria-hidden="true"><g fill="none" stroke="currentColor" stroke-width="5.5" stroke-linecap="round" stroke-linejoin="round"><path data-e d="M-2000 148H-232"/><path data-m d="M-240 148H8V126H4L18 94L32 126H28V138H44V104C44 92 52 92 52 82L58 62L64 82C64 92 72 92 72 104V138H88V126H84L98 94L112 126H108V138H126V86C126 74 134 74 134 64C127 58 132 48 138 38C144 48 149 58 142 64C142 74 150 74 150 86V118H155L161 104H188L195 118V130C206 130 204 116 214 116V94L224 68H256V34L260 22L265 34L271 2L277 34L282 22L286 34V116C298 116 298 140 310 140C322 140 320 120 332 120V106L337 97L342 106V113H352V106L357 97L362 106V120C378 120 376 148 390 148"/><path data-e d="M390 148H1500"/><path data-x d="M58 148V130"/><path data-x d="M228 116V100"/><path data-x d="M240 116V100"/><path data-x d="M271 62V52"/></g><circle cx="335" cy="52" r="15" fill="#FF9DB0"/></svg>'
		. '<script>(function(){var v=document.getElementById("sky");if(!v||!v.querySelector("[data-m]").getTotalLength||!window.requestAnimationFrame||(window.matchMedia&&matchMedia("(prefers-reduced-motion:reduce)").matches))return;'
		. 'var m=v.querySelector("[data-m]"),E=v.querySelectorAll("[data-e]"),X=v.querySelectorAll("[data-x]"),d=v.querySelector("circle"),L=m.getTotalLength(),W=window.innerWidth>999?.35:0,Z=2.3,t0;'
		. 'function q(t,a,b){return Math.max(0,Math.min(1,(t-a)/(b-a)))}function s(x){return x*x*(3-2*x)}function o(x){return 1-Math.pow(1-x,4)}function bk(x){return x<=0?0:1+2.2*Math.pow(x-1,3)+1.2*Math.pow(x-1,2)}'
		. 'function dash(p,k){var l=p._l||(p._l=p.getTotalLength());p.style.visibility=k<=0?"hidden":"";p.style.strokeDasharray=k>=1?"":l*k+" "+l*3}'
		. 'function f(n){if(!t0)t0=n;var t=(n-t0)/1000,b=W+Z,u=q(t,W,b),k=s(u)*.35+u*.65,p=m.getPointAtLength(L*k),x=p.x,y=p.y,r=9.5,g=q(t,b,b+.55),h=s(g);'
		. 'dash(E[0],W?q(t,0,W):1);dash(m,k);dash(E[1],q(t,b,b+.5));for(var i=0;i<4;i++)dash(X[i],o(q(t,b-.5+i*.08,b-.1+i*.08)));'
		. 'if(g>0){x+=(335-x)*h;y+=(52-y)*h-60*Math.sin(Math.PI*h);r=9.5+5.5*bk(g)}d.setAttribute("cx",x);d.setAttribute("cy",y);d.setAttribute("r",r);d.style.opacity=k>0?1:0;if(t<b+.6)requestAnimationFrame(f)}'
		. 'dash(m,0);dash(E[0],W?0:1);dash(E[1],0);for(var i=0;i<4;i++)dash(X[i],0);d.style.opacity=0;requestAnimationFrame(f)})()</script>';
}
