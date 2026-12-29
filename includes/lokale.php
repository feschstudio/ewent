<?php
/**
 * Lokale: „Wer hat offen?“ für Restaurants, Cafés und Bars. Neben den Heurigen, eigener Inhaltstyp.
 * Sichtbar wird der Bereich erst, wenn er unter ewent. > Wer hat offen? eingeschaltet ist.
 *
 * Zeiten: Woche = 7 Tage (0 = Sonntag), je Tag eine Liste aus [von, bis] in „HH:MM“, bis leer = Ende offen.
 * Reihenfolge pro Tag: Sonderzeit, Urlaub, 24. und 31. Dezember („keine Zeiten“), Feiertag (eigene Zeiten oder „keine Zeiten“), normale Woche. Gleich in lokale.js.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const EWENT_LOK_ARTEN = array( 'Restaurant' => 'Restaurants & Wirtshäuser', 'Café' => 'Cafés & Konditoreien', 'Bar' => 'Bars & Weinbars' );
const EWENT_LOK_WD    = array( 1 => 'Montag', 2 => 'Dienstag', 3 => 'Mittwoch', 4 => 'Donnerstag', 5 => 'Freitag', 6 => 'Samstag', 0 => 'Sonntag' );
// Orte je Gegend, dazu die Gemeinde für Suchmaschinen. Ein Ort, der hier fehlt, erscheint nur unter „Alle Orte“.
const EWENT_LOK_ORTE = array(
	'Krems & Mautern' => array( 'Krems' => 'Krems an der Donau', 'Stein' => 'Krems an der Donau', 'Mautern' => 'Mautern an der Donau', 'Egelsee' => 'Krems an der Donau', 'Gneixendorf' => 'Krems an der Donau', 'Hollenburg' => 'Krems an der Donau', 'Lerchenfeld' => 'Krems an der Donau', 'Rehberg' => 'Krems an der Donau', 'Thallern' => 'Krems an der Donau', 'Angern' => 'Krems an der Donau' ),
	'Wachau'          => array( 'Dürnstein' => 'Dürnstein', 'Unterloiben' => 'Dürnstein', 'Oberloiben' => 'Dürnstein', 'Weißenkirchen' => 'Weißenkirchen in der Wachau', 'Joching' => 'Weißenkirchen in der Wachau', 'Wösendorf' => 'Weißenkirchen in der Wachau', 'St. Michael' => 'Weißenkirchen in der Wachau', 'Spitz' => 'Spitz', 'Rossatzbach' => 'Rossatz-Arnsdorf', 'Rossatz' => 'Rossatz-Arnsdorf', 'Rührsdorf' => 'Rossatz-Arnsdorf', 'Mitterarnsdorf' => 'Rossatz-Arnsdorf' ),
	'Kremstal'        => array( 'Furth' => 'Furth bei Göttweig', 'Palt' => 'Furth bei Göttweig', 'Klein-Wien' => 'Furth bei Göttweig', 'Paudorf' => 'Paudorf', 'Tiefenfucha' => 'Paudorf', 'Rohrendorf' => 'Rohrendorf bei Krems', 'Gedersdorf' => 'Gedersdorf', 'Senftenberg' => 'Senftenberg', 'Imbach' => 'Senftenberg', 'Stratzing' => 'Stratzing', 'Lengenfeld' => 'Lengenfeld' ),
	'Kamptal'         => array( 'Langenlois' => 'Langenlois', 'Zöbing' => 'Langenlois', 'Schiltern' => 'Langenlois', 'Gobelsburg' => 'Langenlois', 'Schönberg' => 'Schönberg am Kamp', 'Straß' => 'Straß im Straßertale', 'Elsarn' => 'Straß im Straßertale', 'Hadersdorf' => 'Hadersdorf-Kammern', 'Grafenegg' => 'Grafenegg', 'Haitzendorf' => 'Grafenegg' ),
	'Traisental'      => array( 'Traismauer' => 'Traismauer', 'Wagram ob der Traisen' => 'Traismauer', 'Herzogenburg' => 'Herzogenburg', 'Inzersdorf' => 'Inzersdorf-Getzersdorf', 'Statzendorf' => 'Statzendorf', 'Wölbling' => 'Wölbling', 'Nußdorf ob der Traisen' => 'Nußdorf ob der Traisen' ),
);
const EWENT_LOK_GILT  = 92; // So viele Tage gilt eine Bestätigung bzw. unsere Prüfung.

function ewent_lok_register() {
	register_post_type( 'ewent_lokal', array(
		'labels'              => array( 'name' => 'Lokale', 'singular_name' => 'Lokal', 'add_new_item' => 'Lokal hinzufügen', 'edit_item' => 'Lokal bearbeiten', 'menu_name' => 'Lokale', 'all_items' => 'Lokale', 'featured_image' => 'Titelbild (nur bei hervorgehobenen Lokalen sichtbar)' ),
		'public'              => true,
		'exclude_from_search' => true,
		'show_in_rest'        => false,
		'show_in_nav_menus'   => false,
		'show_in_menu'        => 'edit.php?post_type=ewent_event',
		'supports'            => array( 'title', 'thumbnail' ),
		'has_archive'         => 'lokale',
		'rewrite'             => array( 'slug' => 'lokale', 'with_front' => false, 'feeds' => false ),
		'capability_type'     => 'post',
	) );
	if ( get_option( 'ewent_lok_rewrite' ) !== '1' ) {
		update_option( 'ewent_lok_rewrite', '1' );
		add_action( 'wp_loaded', 'flush_rewrite_rules' );
	}
}
add_action( 'init', 'ewent_lok_register' );
add_action( 'save_post_ewent_lokal', 'ewent_region_default' );

/* ------------------------------------------------------------------
 * Sichtbarkeit
 * ------------------------------------------------------------------ */

function ewent_lok_public() {
	return '1' === get_option( 'ewent_lok_on', '' );
}

/** Für Besucher nur eingeschaltet, für Admins immer (Vorschau), sofern Daten da sind. */
function ewent_lok_visible() {
	return ( ewent_lok_public() || current_user_can( 'manage_options' ) ) && (bool) ewent_lokale();
}

function ewent_is_lokale() {
	return is_post_type_archive( 'ewent_lokal' ) || is_singular( 'ewent_lokal' );
}

add_action( 'template_redirect', function () {
	// Vorschau eines Admins und die Seite eines Wirts dürfen nie im Seiten-Cache für alle landen.
	if ( ( ! ewent_lok_public() && current_user_can( 'manage_options' ) ) || isset( $_GET['wirt'] ) ) {
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
		}
	}
	if ( ewent_is_lokale() && ! ewent_lok_visible() ) {
		global $wp_query;
		$wp_query->set_404();
		status_header( 404 );
		nocache_headers();
	}
}, 1 );

add_filter( 'wp_sitemaps_post_types', function ( $t ) {
	if ( ! ewent_lok_public() ) {
		unset( $t['ewent_lokal'] );
	}
	return $t;
} );

/* ------------------------------------------------------------------
 * Zeiten rechnen
 * ------------------------------------------------------------------ */

/** Ort eines Lokals oder Events -> [Gegend, Gemeinde, Ort] oder null. Auch „Furth bei Göttweig“ und „Rossatz-Arnsdorf“ werden erkannt. */
function ewent_lok_ort( $s ) {
	$s = trim( (string) $s );
	foreach ( EWENT_LOK_ORTE as $g => $l ) {
		foreach ( $l as $o => $gem ) {
			if ( preg_match( '/^' . preg_quote( $o, '/' ) . '(?![\p{L}])/u', $s ) ) {
				return array( $g, $gem, $o );
			}
		}
	}
	return null;
}

/** Ort für die Auswahl: kleine Ortsteile zählen zur Gemeinde, z. B. Joching zu Weißenkirchen. Stein bleibt eigen. */
function ewent_lok_filterort( $s ) {
	$o = ewent_lok_ort( $s );
	return ! $o ? $s : ( 'Stein' === $o[2] ? 'Stein' : ewent_ort_kurz( $o[1] ) );
}

/** „Krems an der Donau“ -> „Krems“ */
function ewent_ort_kurz( $g ) {
	return preg_replace( '/( an der Donau| in der Wachau| bei .+| am Kamp| im .+| ob der .+|-Kammern)$/u', '', $g );
}

/** Name des Feiertags in Österreich oder leer. */
function ewent_feiertag( $d ) {
	$fix = array( '01-01' => 'Neujahr', '01-06' => 'Dreikönig', '05-01' => 'Staatsfeiertag', '08-15' => 'Mariä Himmelfahrt', '10-26' => 'Nationalfeiertag', '11-01' => 'Allerheiligen', '12-08' => 'Mariä Empfängnis', '12-25' => 'Christtag', '12-26' => 'Stefanitag' );
	if ( isset( $fix[ substr( $d, 5 ) ] ) ) {
		return $fix[ substr( $d, 5 ) ];
	}
	$y = (int) substr( $d, 0, 4 );
	$a = $y % 19;
	$b = intdiv( $y, 100 );
	$c = $y % 100;
	$h = ( 19 * $a + $b - intdiv( $b, 4 ) - intdiv( 8 * $b + 13, 25 ) + 15 ) % 30;
	$l = ( 32 + 2 * ( $b % 4 ) + 2 * intdiv( $c, 4 ) - $h - $c % 4 ) % 7;
	$m = intdiv( $a + 11 * $h + 22 * $l, 451 );
	$n = $h + $l - 7 * $m + 114;
	$o = strtotime( sprintf( '%04d-%02d-%02d 12:00 UTC', $y, intdiv( $n, 31 ), $n % 31 + 1 ) );
	foreach ( array( 0 => 'Ostersonntag', 1 => 'Ostermontag', 39 => 'Christi Himmelfahrt', 49 => 'Pfingstsonntag', 50 => 'Pfingstmontag', 60 => 'Fronleichnam' ) as $k => $name ) {
		if ( gmdate( 'Y-m-d', $o + $k * DAY_IN_SECONDS ) === $d ) {
			return $name;
		}
	}
	return '';
}

/** 24. und 31. Dezember: kein Feiertag, aber viele sperren früher zu. Normale Zeiten und Feiertagszeiten gelten da nicht. */
function ewent_lok_halbtag( $d ) {
	return array( '12-24' => 'Heiliger Abend', '12-31' => 'Silvester' )[ substr( $d, 5 ) ] ?? '';
}

/** „11–14:30, 17–22“, „ab 17“ oder „zu“ -> Liste aus [von, bis]. null = nicht lesbar. */
function ewent_lok_parse( $s ) {
	$s = trim( preg_replace( '/\s*uhr\b/iu', '', (string) $s ) );
	if ( '' === $s || preg_match( '/^(zu|geschlossen)$/iu', $s ) ) {
		return array();
	}
	$t = function ( $x, $ende ) {
		if ( ! preg_match( '/^(\d{1,2})(?:[:.](\d{2}))?$/', trim( $x ), $m ) || (int) $m[1] > 24 || (int) ( $m[2] ?? 0 ) > 59 || ( 24 === (int) $m[1] && ( ! $ende || (int) ( $m[2] ?? 0 ) ) ) ) {
			return null;
		}
		return sprintf( '%02d:%02d', $m[1], $m[2] ?? 0 );
	};
	$out = array();
	foreach ( preg_split( '/\s*(?:,|\+|\bund\b)\s*/u', $s ) as $p ) {
		if ( preg_match( '/^ab\s+(.+)$/iu', $p, $m ) ) {
			$a = $t( $m[1], false );
			$b = '';
		} else {
			$q = preg_split( '/\s*(?:–|-|\bbis\b)\s*/u', $p );
			$a = 2 === count( $q ) ? $t( $q[0], false ) : null;
			$b = 2 === count( $q ) ? $t( $q[1], true ) : null;
		}
		if ( null === $a || null === $b || $a === $b ) {
			return null;
		}
		$out[] = array( $a, $b );
	}
	return $out;
}

function ewent_lok_uhr( $t ) {
	return str_replace( ':00', '', preg_replace( '/^0(?=\d)/', '', $t ) );
}

/** Umkehrung von ewent_lok_parse(), mit „Uhr“ für die Website. */
function ewent_lok_text( $z, $uhr = false ) {
	if ( ! $z ) {
		return $uhr ? 'geschlossen' : 'zu'; // „zu“ nur in den Feldern im WordPress
	}
	$p = array_map( function ( $r ) { return '' === $r[1] ? 'ab ' . ewent_lok_uhr( $r[0] ) : ewent_lok_uhr( $r[0] ) . '–' . ewent_lok_uhr( $r[1] ); }, $z );
	return implode( ', ', $p ) . ( $uhr ? ' Uhr' : '' );
}

/** Zeiten an einem Tag. null = Feiertag, 24. oder 31. Dezember ohne Angabe. */
function ewent_lok_day( $x, $d ) {
	if ( isset( $x['sp'][ $d ] ) ) {
		return $x['sp'][ $d ];
	}
	foreach ( $x['ur'] as $u ) {
		if ( $u[0] <= $d && $d <= $u[1] ) {
			return array();
		}
	}
	$w = $x['w'][ (int) gmdate( 'w', strtotime( $d . ' 12:00 UTC' ) ) ];
	if ( ewent_lok_halbtag( $d ) ) {
		return $w ? null : array(); // Am Ruhetag bleibt es bei „zu“.
	}
	if ( 'w' !== $x['f'] && ewent_feiertag( $d ) ) {
		return is_array( $x['f'] ) ? $x['f'] : null;
	}
	return $w;
}

/* ------------------------------------------------------------------
 * Daten
 * ------------------------------------------------------------------ */

function ewent_lok_row( $id ) {
	$m  = function ( $k ) use ( $id ) { return get_post_meta( $id, $k, true ); };
	$w  = $m( '_el_w' );
	$f  = $m( '_el_f' );
	$ur = $m( '_el_ur' );
	$sp = $m( '_el_sp' );
	$w  = is_array( $w ) ? $w : array();
	$ww = array();
	for ( $i = 0; $i < 7; $i++ ) {
		$ww[] = isset( $w[ $i ] ) && is_array( $w[ $i ] ) ? array_values( $w[ $i ] ) : array();
	}
	$min  = wp_date( 'Y-m-d', time() - DAY_IN_SECONDS );
	$alt  = wp_date( 'Y-m-d', time() - EWENT_LOK_GILT * DAY_IN_SECONDS );
	$ok   = (string) $m( '_el_ok' );
	$chk  = (string) $m( '_el_check' );
	return array(
		'n'  => html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' ),
		'u'  => get_permalink( $id ),
		'k'  => isset( EWENT_LOK_ARTEN[ $m( '_el_kind' ) ] ) ? $m( '_el_kind' ) : 'Restaurant',
		'o'  => (string) $m( '_el_town' ),
		't'  => ewent_lok_ort( $m( '_el_town' ) )[0] ?? '',
		'c'  => ewent_lok_filterort( (string) $m( '_el_town' ) ),
		'w'  => $ww,
		'f'  => is_array( $f ) ? array_values( $f ) : ( 'w' === $f ? 'w' : '' ),
		'ur' => array_values( array_filter( is_array( $ur ) ? $ur : array(), function ( $u ) use ( $min ) { return $u[1] >= $min; } ) ),
		'sp' => array_filter( is_array( $sp ) ? $sp : array(), function ( $d ) use ( $min ) { return $d >= $min; }, ARRAY_FILTER_USE_KEY ),
		// 2 = vom Lokal bestätigt, 1 = von uns geprüft, 0 = noch unbestätigt
		'g'  => $ok && $ok >= $alt ? 2 : ( $chk && $chk >= $alt ? 1 : 0 ),
		// p = Top (Platz oben), q = Titelbild, Speisekarte und Reservieren (Plus oder Top)
		'p'  => (string) $m( '_el_paid' ) >= wp_date( 'Y-m-d' ) ? 1 : 0,
		'q'  => ewent_lok_extras( $id ) ? 1 : 0,
		// h = Besucherliebling (Herz, steht ohne Standort oben)
		'h'  => '1' === (string) $m( '_el_fav' ) ? 1 : 0,
		'xy' => ewent_koord( 'l', html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' ), (string) $m( '_el_town' ) ),
	);
}

/** Alle Lokale nach Name, zwischengespeichert bis zur nächsten Änderung, höchstens bis Mitternacht. */
function ewent_lokale() {
	static $mem = null;
	if ( null !== $mem && empty( $GLOBALS['ewent_lok_neu'] ) ) {
		return $mem;
	}
	$GLOBALS['ewent_lok_neu'] = false;
	$c     = get_transient( 'ewent_lokale' );
	$stamp = EWENT_VERSION . wp_date( 'Y-m-d' );
	if ( ! is_array( $c ) || ( $c['v'] ?? '' ) !== $stamp ) {
		$out = array_map( 'ewent_lok_row', get_posts( array( 'post_type' => 'ewent_lokal', 'post_status' => 'publish', 'posts_per_page' => -1, 'fields' => 'ids', 'no_found_rows' => true ) ) );
		usort( $out, function ( $a, $b ) { return strcasecmp( remove_accents( $a['n'] ), remove_accents( $b['n'] ) ); } );
		$c = array( 'v' => $stamp, 'l' => $out );
		set_transient( 'ewent_lokale', $c, DAY_IN_SECONDS );
	}
	return $mem = $c['l'];
}

/** Für den Browser: leere Sonderzeiten müssen ein Objekt bleiben. */
function ewent_lok_js( $x ) {
	$x['sp'] = (object) $x['sp'];
	return $x;
}

/**
 * Für den Streifen auf der Startseite: pro Tag die Anzahl der Heurigen und, je Viertelstunde, der gerade offenen Lokale.
 * Eine Woche voraus, damit die Zahl auch aus dem Seiten-Cache stimmt. Ende offen wie in lokale.js: bis Mitternacht, bei spätem Beginn bis 2 Uhr.
 */
function ewent_lok_card_data( $heu ) {
	$h   = $heu ? ewent_heu_card_data()['days'] : array();
	$t   = function ( $s ) { return (int) substr( $s, 0, 2 ) * 60 + (int) substr( $s, 3 ); };
	$n   = array_fill( 0, 8 * 96, 0 );
	$out = array();
	for ( $i = -1; $i < 8; $i++ ) {
		$d = wp_date( 'Y-m-d', time() + $i * DAY_IN_SECONDS );
		foreach ( ewent_lokale() as $x ) {
			foreach ( ewent_lok_day( $x, $d ) ?: array() as $r ) {
				$a = $t( $r[0] );
				$b = '' === $r[1] ? ( $a >= 1200 ? 1560 : 1440 ) : $t( $r[1] );
				$b = $b <= $a ? $b + 1440 : $b;
				for ( $q = (int) ceil( $a / 15 ); $q * 15 < $b; $q++ ) {
					if ( isset( $n[ $i * 96 + $q ] ) ) {
						$n[ $i * 96 + $q ]++;
					}
				}
			}
		}
		if ( $i >= 0 ) {
			$out[ $d ] = array( isset( $h[ $d ] ) ? $h[ $d ][0] : 0 );
		}
	}
	foreach ( array_keys( $out ) as $i => $d ) {
		$out[ $d ][] = array_slice( $n, $i * 96, 96 );
	}
	return $out;
}

/** Event-Seite: Lokale aus derselben Gegend, die an dem Abend danach noch offen haben. */
function ewent_lok_after( $id ) {
	if ( ! function_exists( 'ewent_get_dates' ) || ! ewent_lok_visible() || ! ( $t = ewent_lok_ort( get_post_meta( $id, '_ew_town', true ) ) ) ) {
		return null;
	}
	$today = wp_date( 'Y-m-d' );
	foreach ( ewent_get_dates( $id ) as $d ) {
		if ( $d[0] < $today ) {
			continue;
		}
		$a = (string) ( $d[1] ?? '' );
		$e = (string) get_post_meta( $id, '_ew_time_end', true );
		if ( ! preg_match( '/^\d\d:\d\d$/', $a ) || '00:00' === $a ) {
			return null;
		}
		$min = (int) substr( $a, 0, 2 ) * 60 + (int) substr( $a, 3 );
		$bis = preg_match( '/^\d\d:\d\d$/', $e ) ? (int) substr( $e, 0, 2 ) * 60 + (int) substr( $e, 3 ) : $min + 120;
		$bis = $bis < $min ? $bis + 1440 : $bis;
		$l   = array_values( array_filter( ewent_lokale(), function ( $x ) use ( $d, $t ) { return $x['t'] === $t[0] && ewent_lok_day( $x, $d[0] ); } ) );
		return $l && $bis < 1440 ? array( 'd' => $d[0], 'm' => $bis, 'o' => $t[2], 'xy' => ewent_koord_ort( $t[2] ) ?? ewent_koord_ort( $t[1] ), 'l' => array_map( 'ewent_lok_js', $l ) ) : null;
	}
	return null;
}

function ewent_lok_flush() {
	delete_transient( 'ewent_lokale' );
	$GLOBALS['ewent_lok_neu'] = true;
	if ( empty( $GLOBALS['ewent_lok_import'] ) && function_exists( 'ewent_purge_page_cache' ) ) {
		ewent_purge_page_cache();
	}
}
add_action( 'save_post_ewent_lokal', 'ewent_lok_flush', 99 );

/**
 * Besucherlieblinge, einmalig gesetzt (Stand 29.12.2026). Danach nur noch über das Häkchen im Lokal.
 */
function ewent_lok_fav_start() {
	if ( get_option( 'ewent_lok_fav_v1' ) ) {
		return;
	}
	$norm = function ( $t ) {
		return preg_replace( '/[^a-z0-9]/', '', strtolower( remove_accents( (string) $t ) ) );
	};
	$fav  = array_map( $norm, array( 'Hofmeisterei Hirtzberger', 'Salzstadl', 'Wellen.Spiel', 'Poldi Fitzka', '2Stein', 'Café Wilhelm', 'Schwarze Kuchl', 'Gasthaus Jell', 'Markt.Spiel', 'Stadtcafé Ulrich', 'Landhaus Bacher', 'Wachauerstube Loiben', 'Veit Bar', 'Bar Centrale', 'Heurigenhof Bründlmayer' ) );
	$ids  = get_posts( array( 'post_type' => 'ewent_lokal', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids' ) );
	if ( ! $ids ) {
		return;
	}
	foreach ( $ids as $id ) {
		if ( in_array( $norm( get_the_title( $id ) ), $fav, true ) ) {
			update_post_meta( $id, '_el_fav', '1' );
		}
	}
	update_option( 'ewent_lok_fav_v1', 1, false );
	delete_transient( 'ewent_lokale' );
}
add_action( 'init', 'ewent_lok_fav_start', 20 );
/**
 * Lokale im Traisental, einmalig angelegt (Stand 29.12.2026, Zeiten aus Tourismusportalen und Websites, nicht „von uns geprüft“).
 * Danach nur noch von Hand im WordPress; bereits bearbeitete Lokale bleiben unberührt.
 */
function ewent_lok_trais_start() {
	if ( get_option( 'ewent_lok_trais_v1' ) ) {
		return;
	}
	$f = EWENT_DIR . 'data/lokale-traisental.json';
	if ( ! is_readable( $f ) ) {
		return;
	}
	$r = ewent_lok_import( (string) file_get_contents( $f ) );
	if ( ! $r['err'] ) {
		update_option( 'ewent_lok_trais_v1', 1, false );
	}
	delete_transient( 'ewent_lokale' );
}
add_action( 'init', 'ewent_lok_trais_start', 21 );

/** Nachträge: kleine Zusatzlisten, die nach einem Update einmal eingelesen werden (Nummer = Option). */
function ewent_lok_nachtrag_start() {
	foreach ( array( 1 ) as $n ) {
		if ( get_option( 'ewent_lok_nachtrag_' . $n ) ) {
			continue;
		}
		$f = EWENT_DIR . 'data/lokale-nachtrag-' . $n . '.json';
		if ( ! is_readable( $f ) ) {
			continue;
		}
		$r = ewent_lok_import( (string) file_get_contents( $f ) );
		if ( ! $r['err'] ) {
			update_option( 'ewent_lok_nachtrag_' . $n, 1, false );
		}
		delete_transient( 'ewent_lokale' );
	}
}
add_action( 'init', 'ewent_lok_nachtrag_start', 22 );
add_action( 'trashed_post', function ( $id ) {
	if ( 'ewent_lokal' === get_post_type( $id ) ) {
		ewent_lok_flush();
	}
} );
add_action( 'deleted_post', function ( $id, $p = null ) {
	if ( $p && 'ewent_lokal' === $p->post_type ) {
		ewent_lok_flush();
	}
}, 10, 2 );
add_action( 'update_option_ewent_lok_on', 'ewent_lok_flush' );
add_action( 'add_option_ewent_lok_on', 'ewent_lok_flush' );

/* ------------------------------------------------------------------
 * Mitgelieferte Liste (verschlüsselt, weil das Repo öffentlich ist und E-Mail-Adressen enthält)
 * ------------------------------------------------------------------ */

function ewent_lok_pack_file() {
	$f = glob( EWENT_DIR . 'data/lokale-*.enc' );
	return $f ? end( $f ) : '';
}

/** Legt fehlende Lokale an und frischt unveränderte auf. Was von Hand oder vom Wirt geändert wurde, bleibt. */
function ewent_lok_import( $json ) {
	$res = array( 'new' => 0, 'upd' => 0, 'keep' => 0, 'err' => array() );
	$p   = json_decode( $json, true );
	if ( empty( $p['l'] ) || ! is_array( $p['l'] ) ) {
		$res['err'][] = 'Die Liste ist nicht lesbar.';
		return $res;
	}
	$have = array();
	foreach ( get_posts( array( 'post_type' => 'ewent_lokal', 'post_status' => array( 'publish', 'draft', 'pending', 'private', 'trash' ), 'posts_per_page' => -1, 'fields' => 'ids' ) ) as $id ) {
		$have[ (string) get_post_meta( $id, '_el_key', true ) ] = $id;
	}
	$GLOBALS['ewent_lok_import'] = true;
	foreach ( $p['l'] as $x ) {
		$w = array();
		foreach ( $x['w'] as $i => $s ) {
			$w[ ( $i + 1 ) % 7 ] = ewent_lok_parse( $s );
		}
		ksort( $w );
		$f  = 'w' === $x['f'] || '' === $x['f'] ? $x['f'] : ewent_lok_parse( $x['f'] );
		$sp = array_map( 'ewent_lok_parse', $x['sp'] );
		if ( 7 !== count( $w ) || in_array( null, $w, true ) || null === $f || in_array( null, $sp, true ) ) {
			$res['err'][] = $x['n'] . ': Zeiten nicht lesbar, übersprungen.';
			continue;
		}
		$key = mb_strtolower( $x['n'] . '|' . $x['o'] );
		$id  = $have[ $key ] ?? 0;
		if ( $id && ( get_post_meta( $id, '_el_edit', true ) || get_post_meta( $id, '_el_ok', true ) || 'trash' === get_post_status( $id ) ) ) {
			$res['keep']++;
			continue;
		}
		if ( ! $id ) {
			$id = wp_insert_post( array( 'post_type' => 'ewent_lokal', 'post_status' => 'publish', 'post_title' => wp_slash( $x['n'] ), 'post_name' => sanitize_title( strtr( str_replace( array( '.', "'" ), array( ' ', '' ), $x['n'] ), array( 'ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'Ä' => 'Ae', 'Ö' => 'Oe', 'Ü' => 'Ue', 'ß' => 'ss' ) ) ) ), true );
			if ( is_wp_error( $id ) ) {
				$res['err'][] = $x['n'] . ': konnte nicht angelegt werden.';
				continue;
			}
			$res['new']++;
		} else {
			$res['upd']++;
		}
		foreach ( array( '_el_key' => $key, '_el_kind' => $x['k'], '_el_town' => $x['o'], '_el_addr' => $x['a'], '_el_tel' => $x['t'], '_el_mail' => $x['m'], '_el_web' => $x['u'], '_el_hint' => $x['h'], '_el_osm' => $x['osm'] ? '1' : '', '_el_check' => 's' === $x['q'] ? $p['stand'] : '', '_el_w' => $w, '_el_f' => $f, '_el_ur' => $x['ur'], '_el_sp' => $sp ) as $k => $v ) {
			update_post_meta( $id, $k, wp_slash( $v ) );
		}
	}
	$GLOBALS['ewent_lok_import'] = false;
	ewent_lok_flush();
	return $res;
}

/* ------------------------------------------------------------------
 * Admin
 * ------------------------------------------------------------------ */

add_action( 'admin_menu', function () {
	add_submenu_page( 'edit.php?post_type=ewent_event', 'Wer hat offen?', 'Wer hat offen?', 'manage_options', 'ewent-lokale', 'ewent_lok_page' );
} );

function ewent_lok_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$note = '';
	if ( isset( $_POST['ewent_lok_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ewent_lok_nonce'] ) ), 'ewent_lok' ) ) {
		if ( isset( $_POST['save'] ) ) {
			update_option( 'ewent_lok_on', empty( $_POST['on'] ) ? '' : '1' );
			$note = '<div class="notice notice-success"><p>Gespeichert.</p></div>';
		} elseif ( isset( $_POST['pack'] ) ) {
			$code = preg_replace( '/[^A-Za-z0-9]/', '', sanitize_text_field( wp_unslash( $_POST['code'] ?? '' ) ) ) ?: (string) get_option( 'ewent_lok_code', '' );
			$json = $code ? ewent_heu_unpack( $code, ewent_lok_pack_file() ) : '';
			if ( ! $json ) {
				$note = '<div class="notice notice-error"><p>Der Code stimmt nicht. Bitte nochmal prüfen.</p></div>';
			} else {
				update_option( 'ewent_lok_code', $code, false );
				$r    = ewent_lok_import( $json );
				$note = '<div class="notice notice-success"><p>' . esc_html( $r['new'] . ' Lokale neu, ' . $r['upd'] . ' aufgefrischt' . ( $r['keep'] ? ', ' . $r['keep'] . ' unverändert gelassen, weil sie schon bearbeitet wurden' : '' ) . '.' ) . '</p>' . ( $r['err'] ? '<p>' . esc_html( implode( ' ', $r['err'] ) ) . '</p>' : '' ) . '</div>';
			}
		}
	}
	$l    = ewent_lokale();
	$g    = array_count_values( array_column( $l, 'g' ) );
	$code = '' !== (string) get_option( 'ewent_lok_code', '' );
	?>
	<div class="wrap"><h1>Wer hat offen?</h1><?php echo $note; // phpcs:ignore ?>
	<?php if ( ewent_lok_pack_file() ) : ?>
	<form method="post" action="<?php echo esc_url( admin_url( 'edit.php?post_type=ewent_event&page=ewent-lokale' ) ); ?>" style="margin:16px 0 24px;padding:20px;background:#fff;border-left:4px solid #1B39E0"><?php wp_nonce_field( 'ewent_lok', 'ewent_lok_nonce' ); ?>
	<h2 style="margin-top:0">1. Lokale importieren</h2>
	<p><?php echo $l ? 'Die Lokale sind importiert. Ein weiterer Klick ergänzt neue und fehlende, deine Änderungen und die der Wirte bleiben.' : 'Ein Klick importiert alle Lokale aus Krems, der Wachau, dem Kremstal und dem Kamptal. Sichtbar wird für Besucher noch nichts.'; ?></p>
	<p id="ewpack-c"<?php echo $code ? ' hidden' : ''; ?>><label>Code<br><input type="text" name="code" class="regular-text" autocomplete="off" autocapitalize="off" spellcheck="false"></label></p>
	<button type="submit" name="pack" value="1" class="button <?php echo $l ? '' : 'button-primary'; ?>" style="min-height:52px;padding:6px 26px;font-size:17px">Alle Lokale importieren</button></form>
	<script>(function f(){if(!f.on){f.on=1;addEventListener('hashchange',f)}var m=location.hash.match(/code=([A-Za-z0-9]+)/);if(!m)return;document.querySelector('[name=code]').value=m[1];document.getElementById('ewpack-c').hidden=true;history.replaceState(null,'',location.pathname+location.search)})();</script>
	<?php endif; ?>
	<form method="post" style="margin:0 0 24px;padding:20px;background:#fff;border-left:4px solid #1B39E0"><?php wp_nonce_field( 'ewent_lok', 'ewent_lok_nonce' ); ?>
	<h2 style="margin-top:0">2. Auf der Website zeigen</h2>
	<p><label><input type="checkbox" name="on" value="1" <?php checked( ewent_lok_public() ); ?>> <b>Lokale für alle Besucher zeigen</b></label></p>
	<p>Vor dem Einschalten siehst nur du die Lokale, wenn du hier angemeldet bist<?php if ( $l ) : ?>: <a href="<?php echo esc_url( get_post_type_archive_link( 'ewent_lokal' ) ); ?>" target="_blank">Vorschau ansehen</a><?php endif; ?>.</p>
	<button type="submit" name="save" value="1" class="button button-primary" style="min-height:44px;padding:4px 22px">Speichern</button></form>
	<?php if ( $l ) : ?><p><?php echo esc_html( count( $l ) . ' Lokale: ' . ( $g[2] ?? 0 ) . ' vom Lokal bestätigt, ' . ( $g[1] ?? 0 ) . ' von uns geprüft, ' . ( $g[0] ?? 0 ) . ' noch unbestätigt.' ); ?> <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=ewent_lokal' ) ); ?>">Alle Lokale bearbeiten</a></p><?php endif; ?>
	</div>
	<?php
}

/** Datum für die Textfelder: 2027-01-06 -> 06.01.2027. */
function ewent_lok_de( $d ) {
	return implode( '.', array_reverse( explode( '-', $d ) ) );
}

add_action( 'add_meta_boxes_ewent_lokal', function () {
	add_meta_box( 'ewent_lok', 'Angaben und Öffnungszeiten', function ( $post ) {
		wp_nonce_field( 'ewent_lok_edit', 'ewent_lok_edit' );
		$m  = function ( $k ) use ( $post ) { return get_post_meta( $post->ID, $k, true ); };
		$in = function ( $k, $l, $v, $h = '', $t = 'text' ) { echo '<p><label><b>' . esc_html( $l ) . '</b><br><input type="' . esc_attr( $t ) . '" class="' . ( 'date' === $t ? '' : 'large-text' ) . '" name="' . esc_attr( $k ) . '" value="' . esc_attr( $v ) . '"></label>' . ( $h ? '<br><span class="description">' . esc_html( $h ) . '</span>' : '' ) . '</p>'; };
		$w  = is_array( $m( '_el_w' ) ) ? $m( '_el_w' ) : array();
		$f  = $m( '_el_f' );
		echo '<p><label><b>Art</b><br><select name="_el_kind">';
		foreach ( EWENT_LOK_ARTEN as $k => $l ) {
			echo '<option value="' . esc_attr( $k ) . '"' . selected( $m( '_el_kind' ), $k, false ) . '>' . esc_html( $l ) . '</option>';
		}
		echo '</select></label></p>';
		$in( '_el_town', 'Ort', $m( '_el_town' ) );
		$in( '_el_addr', 'Straße und Nummer', $m( '_el_addr' ) );
		$in( '_el_tel', 'Telefon', $m( '_el_tel' ) );
		$in( '_el_mail', 'E-Mail (nicht öffentlich)', $m( '_el_mail' ), 'An diese Adresse geht der Link, mit dem der Wirt seine Zeiten ändert.', 'email' );
		$in( '_el_mail2', 'Zweite E-Mail fürs Konto (nicht öffentlich)', $m( '_el_mail2' ), 'Nur nötig, wenn das Lokal seine Events mit einer anderen Adresse einträgt. Dann sieht es im Konto beides zusammen.', 'email' );
		$in( '_el_web', 'Website', $m( '_el_web' ) );
		$in( '_el_hint', 'Hinweis auf der Seite', $m( '_el_hint' ), 'z. B. Küche bis 21 Uhr.' );
		echo '<h3>Öffnungszeiten</h3><p class="description">So eintragen: <code>11–14:30, 17–22</code>, <code>ab 17</code> oder <code>zu</code>.</p>';
		foreach ( EWENT_LOK_WD as $i => $l ) {
			echo '<p style="margin:6px 0"><label style="display:flex;align-items:center;gap:10px"><span style="width:90px">' . esc_html( $l ) . '</span><input type="text" name="el_w[' . (int) $i . ']" value="' . esc_attr( isset( $w[ $i ] ) ? ewent_lok_text( $w[ $i ] ) : '' ) . '"></label></p>';
		}
		$in( 'el_f', 'An Feiertagen', is_array( $f ) ? ewent_lok_text( $f ) : ( 'w' === $f ? 'normal' : '' ), 'Zeiten wie oben, „zu“ oder „normal“ (wie an dem Wochentag). Leer = die Seite sagt, dass keine Feiertagszeiten vorliegen.' );
		$t = '';
		foreach ( (array) ( $m( '_el_ur' ) ?: array() ) as $u ) {
			$t .= rtrim( ewent_lok_de( $u[0] ) . ' - ' . ewent_lok_de( $u[1] ) . ' | ' . ( $u[2] ?? '' ), ' |' ) . "\n";
		}
		echo '<p><label><b>Urlaub und Pausen</b><br>Eine Zeile pro Zeitraum: <code>24.12.2026 - 06.01.2027 | Winterpause</code>. Der Text kann fehlen.<br><textarea name="el_ur" rows="3" class="large-text code">' . esc_textarea( $t ) . '</textarea></label></p>';
		$t = '';
		foreach ( (array) ( $m( '_el_sp' ) ?: array() ) as $d => $z ) {
			$t .= ewent_lok_de( $d ) . ' | ' . ewent_lok_text( $z ) . "\n";
		}
		echo '<p><label><b>Einzelne Tage</b><br>Eine Zeile pro Tag: <code>31.12.2026 | 11–14</code> oder <code>31.12.2026 | zu</code>.<br><textarea name="el_sp" rows="5" class="large-text code">' . esc_textarea( $t ) . '</textarea></label></p>';
		echo '<h3>Reihung</h3><p><label><input type="checkbox" name="el_fav" value="1"' . checked( '1' === (string) $m( '_el_fav' ), true, false ) . '> <b>Besucherliebling</b> (Herz in der Liste, steht ohne Standort oben. Alle anderen werden bei jedem Aufruf neu gemischt.)</label></p>';
		echo '<h3>Stand der Angaben</h3><p><label><input type="checkbox" name="el_check" value="1"' . checked( (bool) $m( '_el_check' ), true, false ) . '> <b>Von uns geprüft</b>' . ( $m( '_el_check' ) ? ' am ' . esc_html( ewent_lok_de( $m( '_el_check' ) ) ) : '' ) . '</label></p><p><label><input type="checkbox" name="el_ok" value="1"' . checked( (bool) $m( '_el_ok' ), true, false ) . '> <b>Vom Lokal bestätigt</b>' . ( $m( '_el_ok' ) ? ' am ' . esc_html( ewent_lok_de( $m( '_el_ok' ) ) ) : '' ) . '</label></p><p><label><input type="checkbox" name="el_heute" value="1"> Datum auf heute setzen</label></p><p class="description">Beides gilt drei Monate, danach steht auf der Seite wieder „bitte kurz anrufen“.</p>';
		echo '<h3>Pakete</h3>';
		$in( '_el_plus', 'Plus bis', $m( '_el_plus' ), 'Titelbild, Speisekarte und Reservierung. Wird bei einem Kauf automatisch gesetzt.', 'date' );
		$in( '_el_paid', 'Top bis', $m( '_el_paid' ), 'Wie Plus, dazu als Anzeige oben in der Liste. Wird bei einem Kauf automatisch gesetzt.', 'date' );
		$in( '_el_book', 'Reservierung', $m( '_el_book' ), 'Link zur Online-Buchung oder eine E-Mail-Adresse.' );
		$in( '_el_menu', 'Speisekarte', $m( '_el_menu' ), 'Link zur Speisekarte.' );
		if ( 'publish' === $post->post_status && ewent_lok_public() ) {
			echo '<h3>Link für den Wirt</h3><p>Damit kann das Lokal die Zeiten ohne Login ändern. Nur an das Lokal weitergeben, gilt 30 Tage.<br><input type="text" readonly class="large-text code" onclick="this.select()" value="' . esc_attr( ewent_lok_link( $post->ID, 30 ) ) . '"></p>';
		}
	}, 'ewent_lokal', 'normal', 'high' );
} );

add_action( 'save_post_ewent_lokal', function ( $id ) {
	if ( ! isset( $_POST['ewent_lok_edit'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ewent_lok_edit'] ) ), 'ewent_lok_edit' ) || ! current_user_can( 'edit_post', $id ) || wp_is_post_autosave( $id ) ) {
		return;
	}
	$p   = wp_unslash( $_POST );
	$s   = function ( $k ) use ( $p ) { return sanitize_text_field( is_string( $p[ $k ] ?? null ) ? $p[ $k ] : '' ); };
	$set = function ( $k, $v ) use ( $id ) { update_post_meta( $id, $k, wp_slash( $v ) ); };
	$bad = array();
	foreach ( array( '_el_town', '_el_addr', '_el_hint' ) as $k ) {
		$set( $k, $s( $k ) );
	}
	$set( '_el_kind', isset( EWENT_LOK_ARTEN[ $s( '_el_kind' ) ] ) ? $s( '_el_kind' ) : 'Restaurant' );
	$set( '_el_tel', ewent_heu_tel( $s( '_el_tel' ) ) );
	$set( '_el_mail', sanitize_email( $s( '_el_mail' ) ) );
	$set( '_el_mail2', sanitize_email( $s( '_el_mail2' ) ) );
	$set( '_el_web', preg_replace( '#^https?://(www\.)?|/$#i', '', $s( '_el_web' ) ) );
	$set( '_el_plus', ewent_heu_date( $s( '_el_plus' ) ) );
	$set( '_el_paid', ewent_heu_date( $s( '_el_paid' ) ) );
	$set( '_el_book', is_email( $s( '_el_book' ) ) ? sanitize_email( $s( '_el_book' ) ) : esc_url_raw( $s( '_el_book' ) ) );
	$set( '_el_menu', esc_url_raw( $s( '_el_menu' ) ) );
	$w = array();
	$o = get_post_meta( $id, '_el_w', true );
	for ( $i = 0; $i < 7; $i++ ) {
		$z = ewent_lok_parse( sanitize_text_field( $p['el_w'][ $i ] ?? '' ) );
		if ( null === $z ) {
			$bad[] = EWENT_LOK_WD[ $i ];
			$z     = $o[ $i ] ?? array();
		}
		$w[ $i ] = $z;
	}
	$set( '_el_w', $w );
	$f = $s( 'el_f' );
	$z = '' === $f ? '' : ( 0 === strcasecmp( $f, 'normal' ) ? 'w' : ewent_lok_parse( $f ) );
	if ( null === $z ) {
		$bad[] = 'An Feiertagen';
	} else {
		$set( '_el_f', $z );
	}
	$ur = array();
	$sp = array();
	foreach ( array( 'el_ur', 'el_sp' ) as $k ) {
		foreach ( preg_split( '/\r?\n/', sanitize_textarea_field( is_string( $p[ $k ] ?? null ) ? $p[ $k ] : '' ) ) as $l ) {
			if ( '' === trim( $l ) ) {
				continue;
			}
			$q = array_map( 'trim', explode( '|', $l, 2 ) );
			if ( 'el_ur' === $k ) {
				$d = preg_split( '/\s*[-–]\s*/u', $q[0] );
				$a = ewent_heu_date( $d[0] );
				$b = ewent_heu_date( $d[1] ?? $d[0] );
				if ( $a && $b && $b >= $a ) {
					$ur[] = array( $a, $b, $q[1] ?? '' );
					continue;
				}
			} else {
				$a = ewent_heu_date( $q[0] );
				$z = isset( $q[1] ) ? ewent_lok_parse( $q[1] ) : null;
				if ( $a && null !== $z ) {
					$sp[ $a ] = $z;
					continue;
				}
			}
			$bad[] = $l;
		}
	}
	sort( $ur );
	ksort( $sp );
	$set( '_el_ur', $ur );
	$set( '_el_sp', $sp );
	foreach ( array( '_el_check' => 'el_check', '_el_ok' => 'el_ok' ) as $k => $n ) {
		$alt = (string) get_post_meta( $id, $k, true );
		$set( $k, empty( $p[ $n ] ) ? '' : ( $alt && empty( $p['el_heute'] ) ? $alt : wp_date( 'Y-m-d' ) ) );
	}
	$set( '_el_fav', empty( $p['el_fav'] ) ? '' : '1' );
	$set( '_el_edit', '1' );
	if ( $bad ) {
		set_transient( 'ewent_lok_bad_' . get_current_user_id(), $bad, 60 );
	}
} );
add_action( 'admin_notices', function () {
	$k = 'ewent_lok_bad_' . get_current_user_id();
	$b = get_transient( $k );
	if ( $b ) {
		delete_transient( $k );
		echo '<div class="notice notice-error"><p>' . esc_html( 'Nicht übernommen, weil nicht lesbar: ' . implode( ' / ', (array) $b ) ) . '</p></div>';
	}
} );

/** Übersicht im Admin: Ort, Art und Stand auf einen Blick. */
add_filter( 'manage_ewent_lokal_posts_columns', function ( $c ) {
	unset( $c['date'] );
	return $c + array( 'el_art' => 'Art', 'el_ort' => 'Ort', 'el_stand' => 'Stand', 'el_mail' => 'E-Mail' );
} );
add_action( 'manage_ewent_lokal_posts_custom_column', function ( $c, $id ) {
	if ( 'el_stand' === $c ) {
		$x = ewent_lok_row( $id );
		echo esc_html( array( 'Noch unbestätigt', 'Von uns geprüft', 'Vom Lokal bestätigt' )[ $x['g'] ] . ( $x['p'] ? ', hervorgehoben' : '' ) );
	} elseif ( in_array( $c, array( 'el_art', 'el_ort', 'el_mail' ), true ) ) {
		echo esc_html( (string) get_post_meta( $id, array( 'el_art' => '_el_kind', 'el_ort' => '_el_town', 'el_mail' => '_el_mail' )[ $c ], true ) ?: '–' );
	}
}, 10, 2 );

/* ------------------------------------------------------------------
 * Wirt: Zeiten ändern ohne Login, über einen Link an die hinterlegte E-Mail. Änderungen sind sofort online.
 * ------------------------------------------------------------------ */

function ewent_lok_sig( $id, $exp ) {
	return substr( hash_hmac( 'sha256', 'lokal|' . $id . '|' . $exp . '|' . strtolower( (string) get_post_meta( $id, '_el_mail', true ) ) . rtrim( '|' . strtolower( (string) get_post_meta( $id, '_el_mail2', true ) ), '|' ), wp_salt( 'auth' ) ), 0, 32 );
}
function ewent_lok_link( $id, $days = 7 ) {
	$exp = time() + $days * DAY_IN_SECONDS;
	return add_query_arg( 'wirt', $exp . '-' . ewent_lok_sig( $id, $exp ), get_permalink( $id ) );
}
function ewent_lok_token_ok( $id, $t ) {
	return is_string( $t ) && preg_match( '/^(\d{9,12})-([a-f0-9]{32})$/', $t, $m ) && (int) $m[1] > time() && hash_equals( ewent_lok_sig( $id, $m[1] ), $m[2] );
}

/** Alle Lokale zu einer E-Mail, für das gemeinsame Konto. */
function ewent_owner_lokale( $mail ) {
	return $mail && ewent_lok_public() ? get_posts( array(
		'post_type'      => 'ewent_lokal',
		'post_status'    => 'publish',
		'posts_per_page' => 50,
		'orderby'        => 'title',
		'order'          => 'ASC',
		'no_found_rows'  => true,
		'meta_query'     => array( 'relation' => 'OR', array( 'key' => '_el_mail', 'value' => $mail ), array( 'key' => '_el_mail2', 'value' => $mail ) ),
	) ) : array();
}
function ewent_owns_lokal( $id, $mail ) {
	return $mail && 'ewent_lokal' === get_post_type( $id ) && in_array( strtolower( $mail ), array( strtolower( (string) get_post_meta( $id, '_el_mail', true ) ), strtolower( (string) get_post_meta( $id, '_el_mail2', true ) ) ), true );
}

/** Kurzer Stand für das Konto: Zeiten heute, laufender oder nächster Urlaub, Bestätigung. */
function ewent_lok_stand( $id ) {
	$x = ewent_lok_row( $id );
	$t = wp_date( 'Y-m-d' );
	$k = function ( $d ) { return wp_date( 'j. M', strtotime( $d . ' 12:00' ) ); };
	$z = ewent_lok_day( $x, $t );
	$h = null === $z ? 'Heute keine Zeiten eingetragen' : ( $z ? 'Heute ' . ewent_lok_text( $z, true ) : 'Heute geschlossen' );
	foreach ( $x['ur'] as $u ) {
		if ( $u[0] <= $t && $t <= $u[1] && ! isset( $x['sp'][ $t ] ) ) {
			$h = ( ! empty( $u[2] ) ? $u[2] : 'Betriebsurlaub' ) . ' bis ' . $k( $u[1] );
		}
	}
	$ok = 2 === $x['g'];
	return array( 'k' => $x['k'], 'o' => $x['o'], 'heute' => $h, 'ok' => $ok, 'stand' => $ok ? 'Bestätigt bis ' . $k( wp_date( 'Y-m-d', strtotime( get_post_meta( $id, '_el_ok', true ) . ' 12:00' ) + EWENT_LOK_GILT * DAY_IN_SECONDS ) ) : 'Bitte Zeiten bestätigen' );
}
function ewent_lok_bild( $art ) {
	$m = array( 'Restaurant' => 'M-900 150H173C213 150 241 124 241 88H105C105 124 133 150 173 150H1300M151 68C139 56 163 44 151 32M195 68C183 56 207 44 195 32', 'Café' => 'M-900 150H168C130 150 114 134 114 108V80H214V108C214 134 198 150 160 150H1300M214 88H226C250 88 250 124 226 124H211M146 62C134 50 158 38 146 26M182 62C170 50 194 38 182 26', 'Bar' => 'M-900 150H140C158 150 164 144 164 130V108C140 104 132 84 134 42H212C214 84 206 104 182 108V130C182 144 188 150 206 150H1300M136 70H210' );
	return '<svg viewBox="85 10 176 165" aria-hidden="true"><path d="' . ( $m[ $art ] ?? reset( $m ) ) . '"/></svg>';
}

/**
 * Neue E-Mail: gilt erst, wenn der Link in der Mail an die neue Adresse angetippt wurde. Die alte bekommt eine Info,
 * denn an der E-Mail hängt der ganze Zugang.
 */
function ewent_lok_mailsig( $id, $exp, $neu ) {
	return substr( hash_hmac( 'sha256', 'lokalmail|' . $id . '|' . $exp . '|' . strtolower( $neu ), wp_salt( 'auth' ) ), 0, 32 );
}
function ewent_lok_mail_neu( $id, $neu ) {
	$alt  = (string) get_post_meta( $id, '_el_mail', true );
	$name = html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' );
	$n    = (int) get_transient( 'ewent_lok_mailneu_' . $id );
	if ( $n >= 3 ) {
		return false;
	}
	$exp = time() + 3 * DAY_IN_SECONDS;
	if ( ! ewent_mail( $neu, 'Neue E-Mail bestätigen: ' . $name, 'Neue E-Mail bestätigen', "Hallo,\n\ndiese Adresse soll ab jetzt für „{$name}“ auf ewent.at gelten. Tippe zum Bestätigen auf den Link:\n\n" . add_query_arg( 'mailneu', $exp . '-' . ewent_lok_mailsig( $id, $exp, $neu ), get_permalink( $id ) ) . "\n\nEr gilt drei Tage. Bis dahin bleibt die bisherige Adresse.\n\nDu hast das nicht angefordert? Dann lösch diese Mail einfach, es ändert sich nichts.", 'E-Mail bestätigen' ) ) {
		return false;
	}
	set_transient( 'ewent_lok_mailneu_' . $id, $n + 1, DAY_IN_SECONDS );
	update_post_meta( $id, '_el_mailneu', $neu );
	if ( is_email( $alt ) ) {
		ewent_mail( $alt, 'E-Mail wird geändert: ' . $name, 'E-Mail wird geändert', "Hallo,\n\nfür „{$name}“ auf ewent.at wurde eine neue E-Mail eingetragen: {$neu}\n\nSie gilt, sobald sie dort bestätigt wird. Warst du das nicht? Dann schreib uns bitte gleich an info@ewent.at." );
	}
	return true;
}
add_action( 'template_redirect', function () {
	if ( ! is_singular( 'ewent_lokal' ) || ! isset( $_GET['mailneu'] ) ) {
		return;
	}
	nocache_headers();
	$id  = get_queried_object_id();
	$neu = (string) get_post_meta( $id, '_el_mailneu', true );
	if ( $neu && preg_match( '/^(\d{9,12})-([a-f0-9]{32})$/', sanitize_text_field( wp_unslash( (string) $_GET['mailneu'] ) ), $m ) && (int) $m[1] > time() && hash_equals( ewent_lok_mailsig( $id, $m[1], $neu ), $m[2] ) ) {
		$alt = (string) get_post_meta( $id, '_el_mail', true );
		update_post_meta( $id, '_el_mail', $neu );
		delete_post_meta( $id, '_el_mailneu' );
		ewent_lok_merk( $id, '_el_mail', 'E-Mail: ' . $neu . ( $alt ? ' (vorher ' . $alt . ')' : '' ) );
		wp_safe_redirect( ewent_lok_link( $id, 7 ) );
	} else {
		wp_safe_redirect( add_query_arg( 'wirt', 'alt', get_permalink( $id ) ) );
	}
	exit;
}, 2 );

/** Zustand der Seite: '' = normal, 'ja' = Wirt mit gültigem Link, 'alt' = Link abgelaufen. */
function ewent_lok_wirt_mode() {
	if ( ! is_singular( 'ewent_lokal' ) || ! isset( $_GET['wirt'] ) ) {
		return '';
	}
	return ewent_lok_token_ok( get_queried_object_id(), sanitize_text_field( wp_unslash( (string) $_GET['wirt'] ) ) ) ? 'ja' : 'alt';
}
add_action( 'send_headers', function () {
	if ( isset( $_GET['wirt'] ) ) {
		nocache_headers();
		header( 'Referrer-Policy: no-referrer' );
	}
} );
add_filter( 'wp_robots', function ( $r ) {
	return isset( $_GET['wirt'] ) && is_singular( 'ewent_lokal' ) ? array( 'noindex' => true, 'nofollow' => true ) : $r;
}, 99 );

/** „office@lokal.at“ -> „of…@lokal.at“ */
function ewent_lok_mask( $m ) {
	return is_email( $m ) ? preg_replace( '/^(.{1,2}).*@/u', '$1…@', $m ) : '';
}

/** Alles, was die Seite des Wirts braucht. */
function ewent_lok_wirt_data( $id ) {
	$x       = ewent_lok_js( ewent_lok_row( $id ) );
	$x['id'] = $id;
	$x['ok'] = (string) get_post_meta( $id, '_el_ok', true );
	$x['tel'] = (string) get_post_meta( $id, '_el_tel', true );
	$x['web'] = (string) get_post_meta( $id, '_el_web', true );
	$x['hin'] = (string) get_post_meta( $id, '_el_hint', true );
	$x['adr'] = (string) get_post_meta( $id, '_el_addr', true );
	$x['mail'] = (string) get_post_meta( $id, '_el_mail', true );
	$x['neu'] = (string) get_post_meta( $id, '_el_mailneu', true );
	$x['orte'] = array_map( 'array_keys', EWENT_LOK_ORTE );
	$x['book'] = (string) get_post_meta( $id, '_el_book', true );
	$x['menu'] = (string) get_post_meta( $id, '_el_menu', true );
	$x['bild'] = (string) get_the_post_thumbnail_url( $id, 'large' );
	$x['kauf'] = ewent_lok_paid_on() ? ewent_lok_pack_url( $id ) : '';
	$x['bis']  = array( (string) get_post_meta( $id, '_el_plus', true ), (string) get_post_meta( $id, '_el_paid', true ) );
	return $x;
}

add_action( 'rest_api_init', function () {
	foreach ( array( 'lokal-link' => 'ewent_rest_lok_link', 'lokal' => 'ewent_rest_lok_save' ) as $r => $cb ) {
		register_rest_route( 'ewent/v1', '/' . $r, array( 'methods' => 'POST', 'permission_callback' => '__return_true', 'callback' => $cb ) );
	}
} );

function ewent_lok_err( $t, $s = 400 ) {
	return new WP_Error( 'ewent_invalid', $t, array( 'status' => $s ) );
}

function ewent_rest_lok_link( WP_REST_Request $r ) {
	$p  = (array) $r->get_json_params();
	$id = (int) ( $p['id'] ?? 0 );
	if ( ! empty( $p['website'] ) ) {
		return rest_ensure_response( array( 'ok' => true ) );
	}
	if ( 'ewent_lokal' !== get_post_type( $id ) || 'publish' !== get_post_status( $id ) || ! ewent_lok_public() ) {
		return ewent_lok_err( 'Dieses Lokal gibt es nicht mehr.', 404 );
	}
	$mail = (string) get_post_meta( $id, '_el_mail', true );
	if ( ! is_email( $mail ) ) {
		return ewent_lok_err( 'Für dieses Lokal haben wir noch keine E-Mail-Adresse. Schreib uns bitte an info@ewent.at.' );
	}
	if ( ewent_rate_limited( 'lokal_link', 6 ) ) {
		return ewent_lok_err( 'Zu viele Anfragen. Bitte versuch es später nochmal.', 429 );
	}
	// Höchstens ein Link alle zehn Minuten und drei am Tag pro Lokal, damit niemand ein Postfach füllt.
	$n = (array) ( get_transient( 'ewent_lok_link_' . $id ) ?: array() );
	if ( $n && time() - end( $n ) < 600 ) {
		return rest_ensure_response( array( 'ok' => true ) );
	}
	if ( count( $n ) >= 3 ) {
		return ewent_lok_err( 'Heute haben wir schon mehrere Links geschickt. Schau bitte auch im Spam nach oder schreib an info@ewent.at.', 429 );
	}
	$name = html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' );
	$sent = ewent_mail( $mail, 'Deine Öffnungszeiten auf ewent.', 'Deine Öffnungszeiten', "Hallo,\n\nmit diesem Link bearbeitest du die Öffnungszeiten von „{$name}“ auf ewent.at. Du brauchst kein Passwort:\n\n" . ewent_lok_link( $id, 7 ) . "\n\nDer Link gilt 7 Tage. Änderungen sind sofort online.\n\nMachst du auch Events? In deinem Konto siehst du alles zusammen: " . ewent_account_url() . "\n\nDu hast das nicht angefordert? Dann kannst du diese Mail einfach löschen, es ändert sich nichts.\n\newent. ist der Veranstaltungskalender für die Region Krems.", 'Zeiten bearbeiten' );
	if ( ! $sent ) {
		return ewent_lok_err( 'Die Mail ging leider nicht hinaus. Bitte versuch es später nochmal.', 500 );
	}
	$n[] = time();
	set_transient( 'ewent_lok_link_' . $id, $n, DAY_IN_SECONDS );
	return rest_ensure_response( array( 'ok' => true ) );
}

/**
 * Änderungen eines Lokals sammeln: eine Mail an ewent., sobald 20 Minuten nichts mehr geändert wurde.
 * Je Eintrag zählt der letzte Stand. Was in dieser Zeit eingetragen und wieder gelöscht wurde, fällt weg.
 */
function ewent_lok_merk( $id, $key, $info, $weg = false ) {
	$log = get_post_meta( $id, '_el_log', true ) ?: array();
	$neu = $weg && ! empty( $log[ $key ]['neu'] );
	unset( $log[ $key ] );
	if ( ! $neu ) {
		$log[ $key ] = array( 't' => $info, 'neu' => ! $weg );
	}
	update_post_meta( $id, '_el_log', wp_slash( $log ) );
	wp_clear_scheduled_hook( 'ewent_lok_melden', array( $id ) );
	if ( $log ) {
		wp_schedule_single_event( time() + 20 * MINUTE_IN_SECONDS, 'ewent_lok_melden', array( $id ) );
	}
}
add_action( 'ewent_lok_melden', function ( $id ) {
	$log = get_post_meta( $id, '_el_log', true );
	if ( ! $log || ! is_array( $log ) || 'publish' !== get_post_status( $id ) ) {
		return;
	}
	delete_post_meta( $id, '_el_log' );
	$name = html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' );
	wp_mail( ewent_notify_email(), 'Lokal geändert: ' . $name, "{$name} hat die Angaben selbst geändert. Das ist schon online, du musst nichts tun.\n\n" . implode( "\n", wp_list_pluck( $log, 't' ) ) . "\n\n" . get_permalink( $id ) );
} );

function ewent_rest_lok_save( WP_REST_Request $r ) {
	$p  = (array) $r->get_json_params();
	$id = (int) ( $p['id'] ?? 0 );
	if ( 'ewent_lokal' !== get_post_type( $id ) || 'publish' !== get_post_status( $id ) || ! ewent_lok_public() ) {
		return ewent_lok_err( 'Dieses Lokal gibt es nicht mehr.', 404 );
	}
	if ( ! ewent_lok_token_ok( $id, $p['t'] ?? '' ) ) {
		return ewent_lok_err( 'Dein Link ist abgelaufen. Auf der Seite deines Lokals kannst du einen neuen anfordern.', 403 );
	}
	if ( ewent_rate_limited( 'lokal_save', 60 ) ) {
		return ewent_lok_err( 'Zu viele Änderungen auf einmal. Bitte versuch es später nochmal.', 429 );
	}
	$today = wp_date( 'Y-m-d' );
	$max   = ( (int) wp_date( 'Y' ) + 2 ) . '-12-31';
	$date  = function ( $s, $min ) use ( $max ) {
		$d = is_string( $s ) ? ewent_heu_date( $s ) : '';
		return $d >= $min && $d <= $max ? $d : '';
	};
	$zeit = function ( $z ) {
		$out = array();
		foreach ( array_slice( is_array( $z ) ? $z : array( 'x' ), 0, 2 ) as $q ) {
			if ( ! is_array( $q ) || ! is_string( $q[0] ?? null ) || ! is_string( $q[1] ?? null ) || ! preg_match( '/^([01]\d|2[0-3]):[0-5]\d$/', $q[0] ) || ! preg_match( '/^((([01]\d|2[0-3]):[0-5]\d)|24:00)?$/', $q[1] ) || $q[0] === $q[1] ) {
				return null;
			}
			$out[] = array( $q[0], '00:00' === $q[1] ? '24:00' : $q[1] );
		}
		sort( $out );
		return count( $out ) > 1 && ( '' === $out[0][1] || $out[0][1] > $out[1][0] || $out[0][1] < $out[0][0] ) ? null : $out;
	};
	$str = function ( $k ) use ( $p ) { return is_string( $p[ $k ] ?? null ) ? sanitize_text_field( $p[ $k ] ) : ''; };

	/* Zuerst alles prüfen, erst danach speichern. */
	$w = array();
	for ( $i = 0; $i < 7; $i++ ) {
		$w[ $i ] = $zeit( $p['w'][ $i ] ?? null );
		if ( null === $w[ $i ] ) {
			return ewent_lok_err( 'Am ' . EWENT_LOK_WD[ $i ] . ' stimmen die Zeiten nicht.' );
		}
	}
	if ( ! array_filter( $w ) ) {
		return ewent_lok_err( 'So hättest du nie offen.' );
	}
	$f = 'w' === ( $p['f'] ?? null ) ? 'w' : ( is_array( $p['f'] ?? null ) ? $zeit( $p['f'] ) : '' );
	if ( null === $f ) {
		return ewent_lok_err( 'Bei den Feiertagen stimmen die Zeiten nicht.' );
	}
	$ur = array();
	foreach ( array_slice( is_array( $p['ur'] ?? null ) ? $p['ur'] : array(), 0, 40 ) as $u ) {
		$a = $date( $u[0] ?? '', wp_date( 'Y-m-d', time() - 400 * DAY_IN_SECONDS ) ); // Laufender Urlaub hat schon begonnen.
		$b = $date( $u[1] ?? '', $today );
		if ( ! $a || ! $b || $b < $a ) {
			return ewent_lok_err( 'Beim Urlaub stimmen Von und Bis nicht.' );
		}
		$ur[ $a . $b ] = array( $a, $b, mb_substr( sanitize_text_field( is_string( $u[2] ?? null ) ? $u[2] : '' ), 0, 40 ) );
	}
	$alt = ewent_lok_row( $id );
	$sp  = array_filter( $alt['sp'], function ( $d ) use ( $today ) { return $d < $today; }, ARRAY_FILTER_USE_KEY ); // Gestern gilt noch bis nach Mitternacht.
	foreach ( array_slice( is_array( $p['sp'] ?? null ) ? $p['sp'] : array(), 0, 200 ) as $t ) {
		$a = $date( $t[0] ?? '', $today );
		$z = $zeit( $t[1] ?? null );
		if ( ! $a || null === $z ) {
			return ewent_lok_err( 'Bei einem einzelnen Tag stimmt etwas nicht.' );
		}
		$sp[ $a ] = $z;
	}
	$h   = $str( 'h' );
	$tel = $str( 'tel' );
	$web = preg_replace( '#^https?://(www\.)?|^www\.|/$#i', '', $str( 'web' ) );
	if ( mb_strlen( $h ) > 160 ) {
		return ewent_lok_err( 'Der Hinweis ist zu lang, höchstens 160 Zeichen.' );
	}
	if ( '' !== $tel && ! preg_match( '#^[\d\s+()/.-]{5,30}$#', $tel ) ) {
		return ewent_lok_err( 'Bitte schau die Telefonnummer nochmal an.' );
	}
	if ( '' !== $web && ( strlen( $web ) > 120 || ! preg_match( '#^([\p{L}\d]([\p{L}\d-]*[\p{L}\d])?\.)+[a-z]{2,20}(/[^\s<>"\'@]*)?$#iu', $web ) ) ) {
		return ewent_lok_err( 'Bitte schau die Website nochmal an, zum Beispiel deinlokal.at.' );
	}
	$art  = $str( 'k' );
	$adr  = $str( 'adr' );
	$ort  = $str( 'o' );
	$mail = $str( 'mail' );
	$malt = (string) get_post_meta( $id, '_el_mail', true );
	if ( ! isset( EWENT_LOK_ARTEN[ $art ] ) ) {
		return ewent_lok_err( 'Bitte wähl die Art aus.' );
	}
	if ( mb_strlen( $adr ) > 100 || ( '' === $adr && get_post_meta( $id, '_el_addr', true ) ) ) {
		return ewent_lok_err( 'Bitte schau die Adresse nochmal an.' );
	}
	if ( $ort !== $alt['o'] && ! in_array( $ort, array_merge( ...array_values( array_map( 'array_keys', EWENT_LOK_ORTE ) ) ), true ) ) {
		return ewent_lok_err( 'Bitte wähl den Ort aus.' );
	}
	/* Titelbild, Speisekarte und Reservierung nur mit Paket. Fehlen die Felder, bleibt alles, wie es ist. */
	$ex   = ewent_lok_extras( $id ) && array_key_exists( 'book', $p );
	$book = trim( $str( 'book' ) );
	$menu = trim( $str( 'menu' ) );
	$bild = is_string( $p['bild'] ?? null ) ? $p['bild'] : '';
	if ( $ex ) {
		foreach ( array( 'book' => 'Reservierung', 'menu' => 'Speisekarte' ) as $k => $l ) {
			$v = $$k;
			if ( '' === $v || ( 'book' === $k && is_email( $v ) ) ) {
				continue;
			}
			$v = preg_match( '#^https?://#i', $v ) ? $v : 'https://' . $v;
			if ( strlen( $v ) > 300 || ! filter_var( $v, FILTER_VALIDATE_URL ) || ! strpos( (string) wp_parse_url( $v, PHP_URL_HOST ), '.' ) ) {
				return ewent_lok_err( 'Bitte schau den Link bei „' . $l . '“ nochmal an.' );
			}
			$$k = esc_url_raw( $v );
		}
		if ( '' !== $bild && 'weg' !== $bild && ! ewent_valid_submitted_image( $bild ) ) {
			return ewent_lok_err( 'Das Bild passt nicht (JPG, PNG oder WebP, höchstens 4 MB).' );
		}
	}
	$mneu = strtolower( $mail ) !== strtolower( $malt );
	if ( $mneu && ( ! is_email( $mail ) || ewent_disposable_mail( $mail ) ) ) {
		return ewent_lok_err( 'Bitte gib eine gültige E-Mail an.' );
	}
	if ( $mneu && ! ewent_lok_mail_neu( $id, $mail ) ) {
		return ewent_lok_err( 'Die Mail an die neue Adresse ging nicht hinaus. Bitte versuch es später nochmal.', 500 );
	}
	$tel = ewent_heu_tel( $tel );
	$ur  = array_values( $ur );
	sort( $ur );
	ksort( $sp );

	/* Was sich geändert hat, kommt gesammelt per Mail zu ewent. */
	foreach ( EWENT_LOK_WD as $i => $l ) {
		if ( $w[ $i ] !== $alt['w'][ $i ] ) {
			ewent_lok_merk( $id, 'w' . $i, $l . ': ' . ewent_lok_text( $w[ $i ], true ) );
		}
	}
	if ( $f !== $alt['f'] ) {
		ewent_lok_merk( $id, 'feiertag', 'An Feiertagen: ' . ( 'w' === $f ? 'wie gewohnt' : ( is_array( $f ) ? ewent_lok_text( $f, true ) : 'bitte nachfragen' ) ) );
	}
	$liste = function ( $ur, $sp ) use ( $today ) {
		$o = array();
		foreach ( $ur as $u ) {
			if ( $u[1] >= $today ) {
				$o[ $u[0] . '_' . $u[1] ] = ( $u[2] ?: 'Urlaub' ) . ' ' . ewent_lok_de( $u[0] ) . ' bis ' . ewent_lok_de( $u[1] );
			}
		}
		foreach ( $sp as $d => $z ) {
			if ( $d >= $today ) {
				$o[ $d ] = ewent_lok_de( $d ) . ': ' . ewent_lok_text( $z, true );
			}
		}
		return $o;
	};
	$vor  = $liste( $alt['ur'], $alt['sp'] );
	$nach = $liste( $ur, $sp );
	foreach ( array_diff_key( $vor, $nach ) as $k => $t ) {
		ewent_lok_merk( $id, $k, 'Gelöscht: ' . $t, true );
	}
	foreach ( array_diff_assoc( $nach, $vor ) as $k => $t ) {
		ewent_lok_merk( $id, $k, $t );
	}
	foreach ( array( '_el_kind' => array( $art, 'Art' ), '_el_addr' => array( $adr, 'Adresse' ), '_el_town' => array( $ort, 'Ort' ), '_el_hint' => array( $h, 'Hinweis' ), '_el_tel' => array( $tel, 'Telefon' ), '_el_web' => array( $web, 'Website' ) ) as $k => $v ) {
		if ( $v[0] !== (string) get_post_meta( $id, $k, true ) ) {
			update_post_meta( $id, $k, wp_slash( $v[0] ) );
			ewent_lok_merk( $id, $k, $v[1] . ': ' . ( $v[0] ?: 'gelöscht' ) );
		}
	}
	if ( $ex ) {
		foreach ( array( '_el_book' => array( $book, 'Reservierung' ), '_el_menu' => array( $menu, 'Speisekarte' ) ) as $k => $v ) {
			if ( $v[0] !== (string) get_post_meta( $id, $k, true ) ) {
				update_post_meta( $id, $k, wp_slash( $v[0] ) );
				ewent_lok_merk( $id, $k, $v[1] . ': ' . ( $v[0] ?: 'gelöscht' ) );
			}
		}
		if ( 'weg' === $bild ) {
			delete_post_thumbnail( $id );
			ewent_lok_merk( $id, 'bild', 'Titelbild entfernt' );
		} elseif ( '' !== $bild ) {
			ewent_attach_submitted_image( $id, $bild, $alt['n'] );
			ewent_lok_merk( $id, 'bild', 'Neues Titelbild' );
		}
	}
	update_post_meta( $id, '_el_w', $w );
	update_post_meta( $id, '_el_f', $f );
	update_post_meta( $id, '_el_ur', wp_slash( $ur ) );
	update_post_meta( $id, '_el_sp', $sp );
	update_post_meta( $id, '_el_ok', $today ); // Einmal speichern bestätigt alles.
	update_post_meta( $id, '_el_edit', '1' );
	ewent_lok_flush();
	return rest_ensure_response( array( 'ok' => true, 'x' => ewent_lok_wirt_data( $id ) ) );
}
