<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'EWENT_THEME_VERSION', '0.8.0' );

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
			'top'  => ewent_top_titles(),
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
	echo '<link rel="icon" type="image/png" sizes="32x32" href="' . esc_url( $i . 'favicon-32.png' ) . '">' . "\n";
	echo '<link rel="icon" type="image/png" sizes="64x64" href="' . esc_url( $i . 'favicon-64.png' ) . '">' . "\n";
	if ( ! function_exists( 'ewent_seo_meta' ) ) {
		echo '<meta property="og:image" content="' . esc_url( $i . 'og-image.png' ) . '">' . "\n";
	}
	echo '<link rel="apple-touch-icon" sizes="180x180" href="' . esc_url( $i . 'apple-touch-icon.png' ) . '">' . "\n";
	echo '<link rel="manifest" href="' . esc_url( home_url( '/ewent-manifest.json' ) ) . '">' . "\n";
	echo '<meta name="apple-mobile-web-app-capable" content="yes">' . "\n";
	echo '<meta name="apple-mobile-web-app-title" content="ewent.">' . "\n";
}, 1 );

/** Web-App-Manifest unter /ewent-manifest.json (ohne Rewrite-Regeln). */
add_action( 'init', function () {
	$path = wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '', PHP_URL_PATH );
	if ( ! $path || substr( $path, -19 ) !== '/ewent-manifest.json' ) {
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
			array( 'src' => $i . 'icon-192.png', 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any' ),
			array( 'src' => $i . 'icon-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any' ),
			array( 'src' => $i . 'icon-512-maskable.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable' ),
		),
	), JSON_UNESCAPED_SLASHES );
	exit;
} );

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
	$raw = trim( (string) get_option( 'ewent_top', "Kremser Adventzauber\nGrafenegger Advent\nSchick Sisters\nWachauer Advent" ) );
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

/** Einstellungsseite "Startseite" unter dem ewent.-Menü. */
add_action( 'admin_menu', function () {
	add_submenu_page( 'edit.php?post_type=ewent_event', 'Startseite', 'Startseite', 'manage_options', 'ewent-home', function () {
		if ( isset( $_POST['ewent_home_nonce'] ) && wp_verify_nonce( $_POST['ewent_home_nonce'], 'ewent_home' ) && current_user_can( 'manage_options' ) ) {
			update_option( 'ewent_banner_text', sanitize_text_field( wp_unslash( $_POST['banner_text'] ?? '' ) ) );
			update_option( 'ewent_banner_link', sanitize_text_field( wp_unslash( $_POST['banner_link'] ?? '' ) ) );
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
		<h2>Highlights oben (4 Stück)</h2>
		<p>Eine Zeile pro Event, es reicht ein Teil des Titels. Leer lassen = Standardauswahl.</p>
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


/** Haftung für Inhalte und Bildrechte: wird an Impressum und AGB angehängt (auch bei schon bestehenden Seiten). */
add_filter( 'the_content', function ( $c ) {
	if ( ! is_page( array( 'impressum', 'agb', 'datenschutz' ) ) || false !== strpos( $c, 'ewent-haftung' ) ) {
		return $c;
	}
	return $c . '<div class="ewent-haftung"><h4>Haftung für Inhalte und Bildrechte</h4>'
		. '<p>Die Veranstaltungen, Texte und Bilder auf ewent. werden von den Veranstaltern selbst eingetragen oder von uns in ihrem Namen übernommen. Für Inhalt, Richtigkeit, Aktualität und Vollständigkeit der Angaben sowie für die Rechte an Texten und Bildern sind ausschließlich die jeweiligen Veranstalter verantwortlich, nicht der Betreiber der Website.</p>'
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

/** Skyline: Steinertor, Dom der Wachau, Piaristenkirche, Göttweig, darunter die Donau. */
function ewent_skyline() {
	return '<svg class="skyline" viewBox="0 -4 390 188" aria-hidden="true"><g fill="none" stroke="currentColor" stroke-width="5.5" stroke-linecap="round" stroke-linejoin="round"><path class="ext" d="M-3000 148H-60M-60 161C-90 161 -90 169 -120 169C-150 169 -150 161 -180 161C-210 161 -210 169 -240 169C-270 169 -270 161 -300 161C-330 161 -330 169 -360 169C-390 169 -390 161 -420 161C-450 161 -450 169 -480 169C-510 169 -510 161 -540 161C-570 161 -570 169 -600 169C-630 169 -630 161 -660 161C-690 161 -690 169 -720 169C-750 169 -750 161 -780 161C-810 161 -810 169 -840 169C-870 169 -870 161 -900 161C-930 161 -930 169 -960 169C-990 169 -990 161 -1020 161C-1050 161 -1050 169 -1080 169C-1110 169 -1110 161 -1140 161C-1170 161 -1170 169 -1200 169C-1230 169 -1230 161 -1260 161C-1290 161 -1290 169 -1320 169C-1350 169 -1350 161 -1380 161C-1410 161 -1410 169 -1440 169C-1470 169 -1470 161 -1500 161C-1530 161 -1530 169 -1560 169C-1590 169 -1590 161 -1620 161C-1650 161 -1650 169 -1680 169C-1710 169 -1710 161 -1740 161C-1770 161 -1770 169 -1800 169C-1830 169 -1830 161 -1860 161C-1890 161 -1890 169 -1920 169C-1950 169 -1950 161 -1980 161C-2010 161 -2010 169 -2040 169C-2070 169 -2070 161 -2100 161C-2130 161 -2130 169 -2160 169C-2190 169 -2190 161 -2220 161C-2250 161 -2250 169 -2280 169C-2310 169 -2310 161 -2340 161C-2370 161 -2370 169 -2400 169C-2430 169 -2430 161 -2460 161C-2490 161 -2490 169 -2520 169C-2550 169 -2550 161 -2580 161C-2610 161 -2610 169 -2640 169C-2670 169 -2670 161 -2700 161C-2730 161 -2730 169 -2760 169C-2790 169 -2790 161 -2820 161C-2850 161 -2850 169 -2880 169C-2910 169 -2910 161 -2940 161C-2970 161 -2970 169 -3000 169"/><path class="sky" pathLength="1" d="M-60 148H8V126H4L18 94L32 126H28V138H44V104C44 92 52 92 52 82L58 62L64 82C64 92 72 92 72 104V138H88V126H84L98 94L112 126H108V138H126V86C126 74 134 74 134 64C127 58 132 48 138 38C144 48 149 58 142 64C142 74 150 74 150 86V118H155L161 104H188L195 118V130C206 130 204 116 214 116V94L224 68H256V34L260 22L265 34L271 2L277 34L282 22L286 34V116C298 116 298 140 310 140C322 140 320 120 332 120V106L337 97L342 106V113H352V106L357 97L362 106V120C376 120 383 132 383 145C383 160 374 169 360 169C330 169 330 161 300 161C270 161 270 169 240 169C210 169 210 161 180 161C150 161 150 169 120 169C90 169 90 161 60 161C30 161 30 169 0 169C-30 169 -30 161 -60 161M58 148V130M228 116V100M240 116V100M271 62V52"/></g><circle class="sun" cx="335" cy="52" r="15" fill="#FF9DB0"/></svg>';
}
