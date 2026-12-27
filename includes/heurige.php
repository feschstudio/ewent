<?php
/**
 * Heurigenkalender: eigener Inhaltstyp neben den Events, Befüllung einmal im Jahr per CSV.
 * Sichtbar wird der Bereich erst, wenn er unter ewent. > Heurigenkalender eingeschaltet ist.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const EWENT_VALLEYS = array( 'Wachau', 'Kremstal', 'Kamptal', 'Traisental' );
const EWENT_HEU_VALLEY = array(
	'Weißenkirchen in der Wachau' => 'Wachau', 'Rossatz-Arnsdorf' => 'Wachau', 'Dürnstein' => 'Wachau', 'Spitz' => 'Wachau', 'Mautern an der Donau' => 'Wachau', 'Bergern im Dunkelsteinerwald' => 'Wachau',
	'Krems an der Donau' => 'Kremstal', 'Furth bei Göttweig' => 'Kremstal', 'Gedersdorf' => 'Kremstal', 'Rohrendorf bei Krems' => 'Kremstal', 'Paudorf' => 'Kremstal', 'Senftenberg' => 'Kremstal', 'Stratzing' => 'Kremstal', 'Lengenfeld' => 'Kremstal', 'Droß' => 'Kremstal',
	'Langenlois' => 'Kamptal', 'Straß im Straßertale' => 'Kamptal', 'Grafenegg' => 'Kamptal', 'Schönberg am Kamp' => 'Kamptal', 'Hadersdorf-Kammern' => 'Kamptal',
	'Traismauer' => 'Traisental', 'Nußdorf ob der Traisen' => 'Traisental', 'Statzendorf' => 'Traisental', 'Herzogenburg' => 'Traisental', 'Inzersdorf-Getzersdorf' => 'Traisental', 'Wölbling' => 'Traisental',
);

function ewent_heu_register() {
	register_post_type( 'ewent_heuriger', array(
		'labels'              => array( 'name' => 'Heurige', 'singular_name' => 'Heuriger', 'add_new_item' => 'Heurigen hinzufügen', 'edit_item' => 'Heurigen bearbeiten', 'menu_name' => 'Heurige', 'all_items' => 'Heurige' ),
		'public'              => true,
		'exclude_from_search' => true,
		'show_in_rest'        => false,
		'show_in_nav_menus'   => false,
		'show_in_menu'        => 'edit.php?post_type=ewent_event',
		'supports'            => array( 'title' ),
		'has_archive'         => 'heurige',
		'rewrite'             => array( 'slug' => 'heurige', 'with_front' => false, 'feeds' => false ),
		'capability_type'     => 'post',
	) );
	if ( get_option( 'ewent_heu_rewrite' ) !== '1' ) {
		update_option( 'ewent_heu_rewrite', '1' );
		add_action( 'wp_loaded', 'flush_rewrite_rules' );
	}
}
add_action( 'init', 'ewent_heu_register' );

/* ------------------------------------------------------------------
 * Sichtbarkeit
 * ------------------------------------------------------------------ */

function ewent_heu_public() {
	return '1' === get_option( 'ewent_heu_on', '' );
}

/** Für Besucher nur eingeschaltet, für Admins immer (Vorschau), sofern Daten da sind. */
function ewent_heu_visible() {
	return ( ewent_heu_public() || current_user_can( 'manage_options' ) ) && (bool) ewent_heurige();
}

function ewent_heu_hidden_towns() {
	return array_map( 'strval', (array) get_option( 'ewent_heu_hide', array() ) );
}

function ewent_is_heurige() {
	return is_post_type_archive( 'ewent_heuriger' ) || is_singular( 'ewent_heuriger' );
}

add_action( 'template_redirect', function () {
	// Vorschau eines Admins darf nie im Seiten-Cache für alle landen.
	if ( ! ewent_heu_public() && current_user_can( 'manage_options' ) && ! defined( 'DONOTCACHEPAGE' ) ) {
		define( 'DONOTCACHEPAGE', true );
	}
	if ( ! ewent_is_heurige() ) {
		return;
	}
	$hidden = is_singular() && in_array( (string) get_post_meta( get_queried_object_id(), '_eh_muni', true ), ewent_heu_hidden_towns(), true );
	if ( ! ewent_heu_visible() || $hidden ) {
		global $wp_query;
		$wp_query->set_404();
		status_header( 404 );
		nocache_headers();
	}
}, 1 );

add_filter( 'wp_sitemaps_post_types', function ( $t ) {
	if ( ! ewent_heu_public() ) {
		unset( $t['ewent_heuriger'] );
	}
	return $t;
} );
add_filter( 'wp_sitemaps_posts_query_args', function ( $args, $type ) {
	if ( 'ewent_heuriger' === $type && ewent_heu_hidden_towns() ) {
		$args['meta_query'] = array( array( 'key' => '_eh_muni', 'value' => ewent_heu_hidden_towns(), 'compare' => 'NOT IN' ) );
	}
	return $args;
}, 10, 2 );

/* ------------------------------------------------------------------
 * Daten
 * ------------------------------------------------------------------ */

/** Zeiträume eines Heurigen: Liste aus [von, bis, Uhrzeit, Hinweis], aufsteigend. */
function ewent_heu_runs( $id ) {
	$r = get_post_meta( $id, '_eh_runs', true );
	return is_array( $r ) ? $r : array();
}

function ewent_heu_row( $id ) {
	$m = function ( $k ) use ( $id ) { return trim( (string) get_post_meta( $id, $k, true ) ); };
	$n = html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' );
	return array( 'n' => $n, 'xy' => ewent_koord( 'h', $n, $m( '_eh_town' ), $m( '_eh_muni' ) ), 'u' => get_permalink( $id ), 'o' => $m( '_eh_town' ), 'g' => $m( '_eh_muni' ), 't' => $m( '_eh_valley' ), 'r' => ewent_heu_runs( $id ) );
}

/** Alle sichtbaren Heurigen mit Terminen, nach Ort und Name. Zwischengespeichert bis zur nächsten Änderung. */
function ewent_heurige() {
	static $mem = null;
	if ( null !== $mem ) {
		return $mem;
	}
	$c = get_transient( 'ewent_heurige' );
	if ( ! is_array( $c ) || ( $c['v'] ?? '' ) !== EWENT_VERSION ) {
		$hide = ewent_heu_hidden_towns();
		$out  = array();
		foreach ( get_posts( array( 'post_type' => 'ewent_heuriger', 'post_status' => 'publish', 'posts_per_page' => -1, 'fields' => 'ids', 'no_found_rows' => true ) ) as $id ) {
			$h = ewent_heu_row( $id );
			if ( $h['r'] && ! in_array( $h['g'], $hide, true ) ) {
				$out[] = $h;
			}
		}
		usort( $out, function ( $a, $b ) { return strcasecmp( remove_accents( $a['o'] . ' ' . $a['n'] ), remove_accents( $b['o'] . ' ' . $b['n'] ) ); } );
		$c = array( 'v' => EWENT_VERSION, 'h' => $out );
		set_transient( 'ewent_heurige', $c, DAY_IN_SECONDS );
	}
	return $mem = $c['h'];
}

/** Daten für die Übersicht: ohne vergangene Zeiträume. */
function ewent_heu_list_data() {
	$min = wp_date( 'Y-m-d', time() - DAY_IN_SECONDS );
	$out = array();
	foreach ( ewent_heurige() as $h ) {
		$h['r'] = array_values( array_filter( $h['r'], function ( $r ) use ( $min ) { return $r[1] >= $min; } ) );
		if ( $h['r'] ) {
			$out[] = $h;
		}
	}
	return $out;
}

/** Orte der Region, von denen noch keine Termine da sind. Aktualisiert sich mit jedem Import von selbst. */
function ewent_heu_missing() {
	$y    = wp_date( 'Y' );
	$have = array();
	$pau  = false;
	foreach ( ewent_heurige() as $h ) {
		if ( end( $h['r'] )[1] >= $y . '-01-01' ) {
			$have[ $h['g'] ] = 1;
			$pau             = $pau || ( 'Paudorf' === $h['g'] && 'Krustetten' !== $h['o'] );
		}
	}
	$out = array();
	foreach ( array_keys( EWENT_HEU_VALLEY ) as $g ) {
		if ( 'Paudorf' === $g ) { // Krustetten hat einen eigenen Kalender, Paudorf und Höbenbach zählen extra.
			if ( ! $pau ) {
				$out[] = isset( $have[ $g ] ) ? 'Paudorf (außer Krustetten)' : $g;
			}
		} elseif ( ! isset( $have[ $g ] ) ) {
			$out[] = $g;
		}
	}
	usort( $out, function ( $a, $b ) { return strcasecmp( remove_accents( $a ), remove_accents( $b ) ); } );
	return $out;
}

/** Für die Karte auf der Startseite: pro Tag Anzahl und Täler, zwei Wochen voraus, dazu der nächste offene Tag. */
function ewent_heu_card_data() {
	$days = array();
	$all  = ewent_heurige();
	$on   = function ( $d ) use ( $all ) {
		$n = 0;
		$t = array();
		foreach ( $all as $h ) {
			foreach ( $h['r'] as $r ) {
				if ( $r[0] <= $d && $d <= $r[1] ) {
					$n++;
					$t[ $h['t'] ] = 1;
					break;
				}
			}
		}
		return array( $n, array_values( array_filter( EWENT_VALLEYS, function ( $v ) use ( $t ) { return isset( $t[ $v ] ); } ) ) );
	};
	for ( $i = 0; $i < 15; $i++ ) {
		$d          = wp_date( 'Y-m-d', time() + $i * DAY_IN_SECONDS );
		$days[ $d ] = $on( $d );
	}
	$today = wp_date( 'Y-m-d' );
	$next  = '';
	foreach ( $all as $h ) {
		foreach ( $h['r'] as $r ) {
			if ( $r[0] > $today && ( '' === $next || $r[0] < $next ) ) {
				$next = $r[0];
			}
		}
	}
	return array( 'days' => $days, 'next' => $next, 'nextn' => $next ? $on( $next )[0] : 0 );
}

function ewent_heu_flush() {
	delete_transient( 'ewent_heurige' );
	if ( empty( $GLOBALS['ewent_heu_import'] ) && function_exists( 'ewent_purge_page_cache' ) ) {
		ewent_purge_page_cache();
	}
}
add_action( 'save_post_ewent_heuriger', 'ewent_heu_flush', 99 );
add_action( 'deleted_post', function ( $id, $p = null ) {
	if ( $p && 'ewent_heuriger' === $p->post_type ) {
		ewent_heu_flush();
	}
}, 10, 2 );
add_action( 'trashed_post', function ( $id ) {
	if ( 'ewent_heuriger' === get_post_type( $id ) ) {
		ewent_heu_flush();
	}
} );
foreach ( array( 'ewent_heu_on', 'ewent_heu_hide' ) as $ewent_opt ) {
	add_action( 'update_option_' . $ewent_opt, 'ewent_heu_flush' );
	add_action( 'add_option_' . $ewent_opt, 'ewent_heu_flush' );
}
unset( $ewent_opt );

/** „29.01.2027“ oder „2027-01-29“ -> 2027-01-29, sonst leer. */
function ewent_heu_date( $s ) {
	$s = trim( (string) $s );
	if ( preg_match( '/^(\d{4})-(\d{1,2})-(\d{1,2})(?:[ T].*)?$/', $s, $m ) ) {
		$p = array( (int) $m[1], (int) $m[2], (int) $m[3] );
	} elseif ( preg_match( '/^(\d{1,2})\.\s?(\d{1,2})\.\s?(\d{4})$/', $s, $m ) ) {
		$p = array( (int) $m[3], (int) $m[2], (int) $m[1] );
	} else {
		return '';
	}
	return checkdate( $p[1], $p[2], $p[0] ) ? sprintf( '%04d-%02d-%02d', $p[0], $p[1], $p[2] ) : '';
}

/** Telefon einheitlich: „'0650/2161015“ und „+43 650 2161015“ -> „0650 2161015“. */
function ewent_heu_tel( $s ) {
	$s = trim( ltrim( trim( (string) $s ), "'" ) );
	return trim( str_replace( '/', ' ', preg_replace( '/^(\+|00)43\s?(\(0\))?/', '0', $s ) ) );
}

/** Quelle: Link oder Text wie „Gedruckter Heurigenkalender“. Aus Text darf kein Link werden, auch nicht aus schon gespeichertem „http://Gedruckter%20…“. */
function ewent_heu_src( $s ) {
	$s = trim( (string) $s );
	if ( preg_match( '#^https?://[^/\s%]+\.[a-z]{2,}(?:[/:?\#]|$)#i', $s ) ) {
		return esc_url_raw( $s );
	}
	return trim( rawurldecode( preg_replace( '#^https?://#i', '', $s ) ) );
}

function ewent_heu_sort( $runs ) {
	usort( $runs, function ( $a, $b ) { return strcmp( $a[0] . $a[1], $b[0] . $b[1] ); } );
	return $runs;
}

/* ------------------------------------------------------------------
 * CSV-Import
 * ------------------------------------------------------------------ */

/**
 * Liest die Liste ein. Pro Zeitraum eine Zeile; Spalten über die Kopfzeile: Name, Ort, von, bis, Uhrzeit, Hinweis, Adresse, Telefon, Gemeinde, Quelle, Tal (optional).
 * Bei Heurigen in der Datei werden die Termine der enthaltenen Jahre ersetzt. Alle anderen bleiben unverändert.
 */
function ewent_heu_import( $csv ) {
	$res = array( 'new' => 0, 'upd' => 0, 'runs' => 0, 'wirt' => 0, 'err' => array() );
	$csv = ltrim( preg_replace( '/^\xEF\xBB\xBF/', '', $csv ) );
	if ( ! mb_check_encoding( $csv, 'UTF-8' ) ) {
		$csv = mb_convert_encoding( $csv, 'UTF-8', 'Windows-1252' );
	}
	$first = strtok( $csv, "\r\n" );
	$sep   = ';';
	foreach ( array( ',', "\t" ) as $s ) { // Tabulator: aus Excel, Numbers oder Sheets kopiert
		if ( substr_count( (string) $first, $s ) > substr_count( (string) $first, $sep ) ) {
			$sep = $s;
		}
	}
	$fh    = fopen( 'php://temp', 'r+' );
	fwrite( $fh, $csv );
	rewind( $fh );
	$head = array_map( function ( $h ) { return mb_strtolower( trim( (string) $h ) ); }, (array) fgetcsv( $fh, 0, $sep, '"', '' ) );
	$col  = array_flip( $head );
	foreach ( array( 'name', 'ort', 'von', 'bis', 'gemeinde' ) as $need ) {
		if ( ! isset( $col[ $need ] ) ) {
			$res['err'][] = 'Spalte „' . ucfirst( $need ) . '“ fehlt. Es wurde nichts importiert.';
		}
	}
	if ( $res['err'] ) {
		return $res;
	}
	$list = array();
	$line = 1;
	while ( false !== ( $row = fgetcsv( $fh, 0, $sep, '"', '' ) ) ) {
		$line++;
		$g = function ( $k ) use ( $row, $col ) { return isset( $col[ $k ], $row[ $col[ $k ] ] ) ? sanitize_text_field( $row[ $col[ $k ] ] ) : ''; };
		if ( '' === implode( '', array_map( 'trim', array_map( 'strval', $row ) ) ) ) {
			continue;
		}
		$name = $g( 'name' );
		$muni = $g( 'gemeinde' );
		$a    = ewent_heu_date( $g( 'von' ) );
		$b    = ewent_heu_date( $g( 'bis' ) );
		$tal  = $g( 'tal' ) ?: ( EWENT_HEU_VALLEY[ $muni ] ?? '' );
		if ( '' === $name || '' === $g( 'ort' ) || ! $a || ! $b || $b < $a ) {
			$res['err'][] = 'Zeile ' . $line . ': Name, Ort oder Datum stimmt nicht, übersprungen.';
			continue;
		}
		if ( ! in_array( $tal, EWENT_VALLEYS, true ) ) {
			$res['err'][] = 'Zeile ' . $line . ': Für „' . $muni . '“ ist kein Tal hinterlegt (Spalte „Tal“ ergänzen), übersprungen.';
			continue;
		}
		$key = mb_strtolower( $name . '|' . $muni );
		if ( ! isset( $list[ $key ] ) ) {
			$list[ $key ] = array( 'name' => $name, 'meta' => array( '_eh_town' => $g( 'ort' ), '_eh_muni' => $muni, '_eh_valley' => $tal, '_eh_addr' => $g( 'adresse' ), '_eh_tel' => ewent_heu_tel( $g( 'telefon' ) ), '_eh_source' => ewent_heu_src( $g( 'quelle' ) ) ), 'runs' => array() );
		}
		$list[ $key ]['runs'][ $a . $b ] = array( $a, $b, $g( 'uhrzeit' ), $g( 'hinweis' ) );
	}
	fclose( $fh );

	$have = array();
	foreach ( get_posts( array( 'post_type' => 'ewent_heuriger', 'post_status' => array( 'publish', 'draft', 'pending', 'private' ), 'posts_per_page' => -1, 'fields' => 'ids' ) ) as $id ) {
		$have[ mb_strtolower( html_entity_decode( get_post_field( 'post_title', $id ), ENT_QUOTES, 'UTF-8' ) . '|' . get_post_meta( $id, '_eh_muni', true ) ) ] = $id;
	}
	$GLOBALS['ewent_heu_import'] = true;
	foreach ( $list as $key => $h ) {
		$runs = array_values( $h['runs'] );
		if ( isset( $have[ $key ] ) ) {
			$id = $have[ $key ];
			$res['upd']++;
			// Vom Betrieb geänderte Jahre bleiben, wie sie sind.
			$wirt  = array_filter( (array) get_post_meta( $id, '_eh_wirt', true ) );
			$n     = count( $runs );
			$runs  = array_values( array_filter( $runs, function ( $r ) use ( $wirt ) { return ! in_array( substr( $r[0], 0, 4 ), $wirt, true ); } ) );
			if ( count( $runs ) < $n ) {
				$res['wirt']++;
			}
			$years = array_unique( array_map( function ( $r ) { return substr( $r[0], 0, 4 ); }, $runs ) );
			foreach ( ewent_heu_runs( $id ) as $r ) {
				if ( ! in_array( substr( $r[0], 0, 4 ), $years, true ) ) {
					$runs[] = $r;
				}
			}
		} else {
			$id = wp_insert_post( array( 'post_type' => 'ewent_heuriger', 'post_status' => 'publish', 'post_title' => wp_slash( $h['name'] ), 'post_name' => sanitize_title( strtr( $h['name'] . ' ' . $h['meta']['_eh_town'], array( 'ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'Ä' => 'Ae', 'Ö' => 'Oe', 'Ü' => 'Ue', 'ß' => 'ss' ) ) ) ), true );
			if ( is_wp_error( $id ) ) {
				$res['err'][] = $h['name'] . ': konnte nicht angelegt werden.';
				continue;
			}
			$res['new']++;
		}
		foreach ( $h['meta'] as $k => $v ) {
			if ( '' !== $v || ! isset( $have[ $key ] ) ) {
				update_post_meta( $id, $k, wp_slash( $v ) );
			}
		}
		update_post_meta( $id, '_eh_runs', wp_slash( ewent_heu_sort( $runs ) ) );
		$res['runs'] += count( $h['runs'] );
	}
	$GLOBALS['ewent_heu_import'] = false;
	ewent_heu_flush();
	return $res;
}

/**
 * Mitgelieferte Termine: verschlüsselt, weil das Repo öffentlich ist. Der Schlüssel steht nirgends im Code,
 * er kommt einmal über den Import-Link (#code=...) oder das Feld und bleibt danach in den Einstellungen.
 */
function ewent_heu_pack_file() {
	$f = glob( EWENT_DIR . 'data/heurige-*.enc' );
	return $f ? end( $f ) : '';
}

function ewent_heu_unpack( $code, $f = '' ) {
	$f   = $f ?: ewent_heu_pack_file();
	$raw = $f ? base64_decode( (string) file_get_contents( $f ), true ) : '';
	if ( ! $raw || strlen( $raw ) < 45 || ! function_exists( 'openssl_decrypt' ) ) {
		return '';
	}
	$key = hash_pbkdf2( 'sha256', $code, substr( $raw, 0, 16 ), 100000, 32, true );
	$out = openssl_decrypt( substr( $raw, 44 ), 'aes-256-gcm', $key, OPENSSL_RAW_DATA, substr( $raw, 16, 12 ), substr( $raw, 28, 16 ) );
	return false === $out ? '' : (string) gzdecode( $out );
}

/* ------------------------------------------------------------------
 * Admin
 * ------------------------------------------------------------------ */

add_action( 'admin_menu', function () {
	add_submenu_page( 'edit.php?post_type=ewent_event', 'Heurigenkalender', 'Heurigenkalender', 'manage_options', 'ewent-heurige', 'ewent_heu_page' );
} );

function ewent_heu_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$note = '';
	if ( isset( $_POST['ewent_heu_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ewent_heu_nonce'] ) ), 'ewent_heu' ) ) {
		if ( isset( $_POST['save'] ) ) {
			update_option( 'ewent_heu_on', empty( $_POST['on'] ) ? '' : '1' );
			update_option( 'ewent_heu_hide', array_values( array_map( 'sanitize_text_field', wp_unslash( (array) ( $_POST['hide'] ?? array() ) ) ) ) );
			$note = '<div class="notice notice-success"><p>Gespeichert.</p></div>';
		} elseif ( isset( $_POST['pack'] ) ) {
			$code = isset( $_POST['code'] ) ? sanitize_text_field( wp_unslash( $_POST['code'] ) ) : '';
			$code = '' !== $code ? $code : (string) get_option( 'ewent_heu_code', '' );
			$text = ewent_heu_unpack( $code );
			if ( '' === $text ) {
				$note = '<div class="notice notice-error"><p>' . ( function_exists( 'openssl_decrypt' ) ? 'Der Code fehlt oder stimmt nicht. Bitte den Import-Link noch einmal öffnen.' : 'Dem Server fehlt die Erweiterung OpenSSL. Bitte die Liste unten einfügen.' ) . '</p></div>';
			} else {
				if ( function_exists( 'set_time_limit' ) ) {
					@set_time_limit( 300 );
				}
				update_option( 'ewent_heu_code', $code, false );
				$extra = '';
				if ( ! ewent_heu_public() && ! get_posts( array( 'post_type' => 'ewent_heuriger', 'post_status' => 'any', 'posts_per_page' => 1, 'fields' => 'ids' ) ) ) {
					update_option( 'ewent_heu_hide', array( 'Langenlois' ) );
					$extra = ' Langenlois ist vorerst ausgeblendet, bis die Freigabe da ist.';
				}
				$r    = ewent_heu_import( $text );
				$note = '<div class="notice notice-success"><p><b>' . esc_html( 'Fertig: ' . ( $r['new'] + $r['upd'] ) . ' Heurige mit ' . $r['runs'] . ' Zeiträumen importiert.' . ( $r['wirt'] ? ' Bei ' . $r['wirt'] . ' davon blieben die Termine, weil sie der Betrieb selbst geändert hat.' : '' ) . $extra ) . '</b></p></div>';
			}
		} elseif ( isset( $_POST['import'] ) ) {
			$f    = isset( $_FILES['csv'] ) ? $_FILES['csv'] : null;
			$text = isset( $_POST['liste'] ) ? trim( (string) wp_unslash( $_POST['liste'] ) ) : ''; // Felder werden beim Einlesen einzeln bereinigt
			if ( $f && UPLOAD_ERR_OK === (int) $f['error'] && is_uploaded_file( $f['tmp_name'] ) && $f['size'] <= 5 * MB_IN_BYTES ) {
				$text = (string) file_get_contents( $f['tmp_name'] );
			}
			if ( '' === $text ) {
				$note = '<div class="notice notice-error"><p>Bitte eine CSV-Datei bis 5 MB auswählen oder die Liste einfügen.</p></div>';
			} elseif ( 0 === strpos( $text, 'PK' ) ) {
				$note = '<div class="notice notice-error"><p>Das ist eine Excel- oder Numbers-Datei. Bitte als CSV speichern oder die Zeilen kopieren und unten einfügen.</p></div>';
			} else {
				if ( function_exists( 'set_time_limit' ) ) {
					@set_time_limit( 300 );
				}
				$r    = ewent_heu_import( $text );
				$note = '<div class="notice notice-' . ( $r['runs'] ? 'success' : 'error' ) . '"><p>' . esc_html( $r['new'] . ' Heurige neu, ' . $r['upd'] . ' aktualisiert, ' . $r['runs'] . ' Zeiträume übernommen.' . ( $r['wirt'] ? ' Bei ' . $r['wirt'] . ' davon blieben die Termine, weil sie der Betrieb selbst geändert hat.' : '' ) ) . '</p>' . ( $r['err'] ? '<ul style="list-style:disc;padding-left:20px"><li>' . implode( '</li><li>', array_map( 'esc_html', array_slice( $r['err'], 0, 30 ) ) ) . '</li></ul>' : '' ) . '</div>';
			}
		}
	}
	$towns = array();
	$last  = '';
	foreach ( get_posts( array( 'post_type' => 'ewent_heuriger', 'post_status' => 'publish', 'posts_per_page' => -1, 'fields' => 'ids' ) ) as $id ) {
		$g           = (string) get_post_meta( $id, '_eh_muni', true );
		$towns[ $g ] = ( $towns[ $g ] ?? 0 ) + 1;
		foreach ( ewent_heu_runs( $id ) as $r ) {
			$last = max( $last, $r[1] );
		}
	}
	ksort( $towns );
	$hide = ewent_heu_hidden_towns();
	?>
	<div class="wrap"><h1>Heurigenkalender</h1><?php echo $note; // phpcs:ignore ?>
	<?php if ( ewent_heu_pack_file() ) : $saved = '' !== (string) get_option( 'ewent_heu_code', '' ); ?>
	<form method="post" action="<?php echo esc_url( admin_url( 'edit.php?post_type=ewent_event&page=ewent-heurige' ) ); ?>" style="margin:16px 0 24px;padding:20px;background:#fff;border-left:4px solid #1B39E0"><?php wp_nonce_field( 'ewent_heu', 'ewent_heu_nonce' ); ?>
	<h2 style="margin-top:0">Heurigentermine 2027</h2>
	<p id="ewpack-t"><?php echo $towns ? 'Die Termine sind importiert. Ein weiterer Klick setzt sie auf den mitgelieferten Stand zurück.' : 'Ein Klick importiert alle Termine. Sichtbar wird für Besucher noch nichts.'; ?></p>
	<p id="ewpack-c"<?php echo $saved ? ' hidden' : ''; ?>><label>Code<br><input type="text" name="code" class="regular-text" autocomplete="off" autocapitalize="off" spellcheck="false"></label></p>
	<button type="submit" name="pack" value="1" class="button <?php echo $towns ? '' : 'button-primary'; ?>" style="min-height:52px;padding:6px 26px;font-size:17px">Alle Termine importieren</button></form>
	<script>(function f(){if(!f.on){f.on=1;addEventListener('hashchange',f)}var m=location.hash.match(/code=([A-Za-z0-9]+)/);if(!m)return;document.querySelector('[name=code]').value=m[1];document.getElementById('ewpack-c').hidden=true;history.replaceState(null,'',location.pathname+location.search)})();</script>
	<?php endif; ?>
	<p><?php echo $towns ? esc_html( array_sum( $towns ) . ' Heurige aus ' . count( $towns ) . ' Gemeinden, Termine bis ' . wp_date( 'j. n. Y', strtotime( $last ) ) . '.' ) : 'Noch keine Heurigen importiert.'; ?>
	<?php if ( $towns ) : ?> <a href="<?php echo esc_url( get_post_type_archive_link( 'ewent_heuriger' ) ); ?>" target="_blank">Ansehen</a> (vor dem Einschalten siehst nur du ihn)<?php endif; ?></p>
	<?php if ( $towns && ewent_heu_missing() ) : ?><p>Noch ohne Termine: <?php echo esc_html( implode( ', ', ewent_heu_missing() ) ); ?>. Dieser Hinweis steht klein im Heurigenkalender und aktualisiert sich mit jedem Import.</p><?php endif; ?>
	<form method="post"><?php wp_nonce_field( 'ewent_heu', 'ewent_heu_nonce' ); ?>
	<h2>Sichtbarkeit</h2>
	<p><label><input type="checkbox" name="on" value="1" <?php checked( ewent_heu_public() ); ?>> <b>Heurigenkalender auf der Website zeigen</b></label><br>Eingeschaltet erscheinen der Knopf im Kopf, die Karte auf der Startseite und alle Heurigen-Seiten.</p>
	<?php if ( $towns ) : ?><h3>Gemeinden ausblenden</h3><p>Angehakte Gemeinden bleiben gespeichert, erscheinen aber nicht, z. B. solange die Freigabe der Daten fehlt.</p><p>
	<?php foreach ( $towns as $t => $n ) : ?><label style="display:block;margin:4px 0"><input type="checkbox" name="hide[]" value="<?php echo esc_attr( $t ); ?>" <?php checked( in_array( (string) $t, $hide, true ) ); ?>> <?php echo esc_html( $t . ' (' . $n . ')' ); ?></label><?php endforeach; ?></p><?php endif; ?>
	<?php submit_button( 'Speichern', 'primary', 'save' ); ?></form>
	<hr><form method="post" enctype="multipart/form-data"><?php wp_nonce_field( 'ewent_heu', 'ewent_heu_nonce' ); ?>
	<h2>Termine importieren</h2>
	<p>CSV mit einer Zeile pro Zeitraum. Spalten: <code>Name, Ort, von, bis, Uhrzeit, Hinweis, Adresse, Telefon, Gemeinde, Quelle</code>.<br>Bei Heurigen in der Datei werden die Termine des enthaltenen Jahres ersetzt. Alle anderen bleiben unverändert.</p>
	<p><label><b>Datei auswählen</b><br><input type="file" name="csv" style="max-width:100%;padding:10px 0"></label></p>
	<p><label><b>Oder Liste hier einfügen</b><br>Alles samt Kopfzeile kopieren, aus der CSV-Datei oder direkt aus der Tabelle.<br><textarea name="liste" rows="6" class="large-text code" placeholder="Name;Ort;von;bis;Uhrzeit;Hinweis;Adresse;Telefon;Gemeinde;Quelle"></textarea></label></p>
	<?php submit_button( 'Importieren', 'secondary', 'import' ); ?></form></div>
	<?php
}

/* Einzelnen Heurigen bearbeiten */
add_action( 'add_meta_boxes_ewent_heuriger', function () {
	add_meta_box( 'ewent_heu', 'Angaben und Termine', function ( $post ) {
		wp_nonce_field( 'ewent_heu_edit', 'ewent_heu_edit' );
		$m = function ( $k ) use ( $post ) { return (string) get_post_meta( $post->ID, $k, true ); };
		foreach ( array( '_eh_town' => 'Ort', '_eh_muni' => 'Gemeinde', '_eh_addr' => 'Adresse', '_eh_tel' => 'Telefon', '_eh_source' => 'Quelle (Link oder Text)' ) as $k => $l ) {
			echo '<p><label><b>' . esc_html( $l ) . '</b><br><input type="text" class="large-text" name="' . esc_attr( $k ) . '" value="' . esc_attr( $m( $k ) ) . '"></label></p>';
		}
		echo '<p><label><b>Tal</b><br><select name="_eh_valley">';
		foreach ( EWENT_VALLEYS as $v ) {
			echo '<option' . selected( $m( '_eh_valley' ), $v, false ) . '>' . esc_html( $v ) . '</option>';
		}
		echo '</select></label></p>';
		$t = '';
		foreach ( ewent_heu_runs( $post->ID ) as $r ) {
			$t .= rtrim( implode( '.', array_reverse( explode( '-', $r[0] ) ) ) . ' - ' . implode( '.', array_reverse( explode( '-', $r[1] ) ) ) . ' | ' . $r[2] . ' | ' . $r[3], ' |' ) . "\n";
		}
		echo '<p><label><b>Ausg’steckt</b><br>Eine Zeile pro Zeitraum: <code>29.01.2027 - 14.02.2027 | ab 15 Uhr | Hinweis</code>. Uhrzeit und Hinweis können fehlen.<br><textarea name="eh_runs" rows="14" class="large-text code">' . esc_textarea( $t ) . '</textarea></label></p>';
		$w = array_filter( (array) get_post_meta( $post->ID, '_eh_wirt', true ) );
		if ( $w ) {
			echo '<p><label><input type="checkbox" name="eh_wirt" value="1" checked> <b>Termine ' . esc_html( implode( ', ', $w ) ) . ' vom Betrieb geändert</b></label><br>Solange das angehakt ist, überschreibt sie kein Import.</p>';
		}
	}, 'ewent_heuriger', 'normal', 'high' );
} );

add_action( 'save_post_ewent_heuriger', function ( $id ) {
	if ( ! isset( $_POST['ewent_heu_edit'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ewent_heu_edit'] ) ), 'ewent_heu_edit' ) || ! current_user_can( 'edit_post', $id ) || wp_is_post_autosave( $id ) ) {
		return;
	}
	foreach ( array( '_eh_town', '_eh_muni', '_eh_addr' ) as $k ) {
		update_post_meta( $id, $k, sanitize_text_field( $_POST[ $k ] ?? '' ) );
	}
	update_post_meta( $id, '_eh_tel', wp_slash( ewent_heu_tel( sanitize_text_field( wp_unslash( $_POST['_eh_tel'] ?? '' ) ) ) ) );
	update_post_meta( $id, '_eh_source', wp_slash( ewent_heu_src( sanitize_text_field( wp_unslash( $_POST['_eh_source'] ?? '' ) ) ) ) );
	$v = sanitize_text_field( wp_unslash( $_POST['_eh_valley'] ?? '' ) );
	update_post_meta( $id, '_eh_valley', in_array( $v, EWENT_VALLEYS, true ) ? $v : 'Kremstal' );
	if ( empty( $_POST['eh_wirt'] ) ) {
		delete_post_meta( $id, '_eh_wirt' );
	}
	$runs = array();
	$bad  = 0;
	foreach ( preg_split( '/\r?\n/', sanitize_textarea_field( wp_unslash( $_POST['eh_runs'] ?? '' ) ) ) as $l ) {
		if ( '' === trim( $l ) ) {
			continue;
		}
		$p = array_map( 'trim', explode( '|', $l, 3 ) );
		$d = preg_split( '/\s+[-–]\s+/u', $p[0] );
		$a = ewent_heu_date( $d[0] );
		$b = ewent_heu_date( $d[1] ?? $d[0] );
		if ( $a && $b && $b >= $a ) {
			$runs[] = array( $a, $b, $p[1] ?? '', $p[2] ?? '' );
		} else {
			$bad++;
		}
	}
	update_post_meta( $id, '_eh_runs', wp_slash( ewent_heu_sort( $runs ) ) );
	if ( $bad ) {
		set_transient( 'ewent_heu_bad_' . get_current_user_id(), $bad, 60 );
	}
} );
add_action( 'admin_notices', function () {
	$k = 'ewent_heu_bad_' . get_current_user_id();
	$n = (int) get_transient( $k );
	if ( $n ) {
		delete_transient( $k );
		echo '<div class="notice notice-warning"><p>' . esc_html( $n . ' Zeile(n) mit unlesbarem Datum wurden nicht übernommen.' ) . '</p></div>';
	}
} );

add_filter( 'manage_ewent_heuriger_posts_columns', function ( $c ) {
	return array( 'cb' => $c['cb'], 'title' => 'Name', 'eh_town' => 'Ort', 'eh_muni' => 'Gemeinde', 'eh_next' => 'Nächster Termin' );
} );
add_action( 'manage_ewent_heuriger_posts_custom_column', function ( $col, $id ) {
	if ( 'eh_next' === $col ) {
		$t = wp_date( 'Y-m-d' );
		foreach ( ewent_heu_runs( $id ) as $r ) {
			if ( $r[1] >= $t ) {
				echo esc_html( wp_date( 'j. M Y', strtotime( $r[0] . ' 12:00' ) ) . ' – ' . wp_date( 'j. M', strtotime( $r[1] . ' 12:00' ) ) );
				return;
			}
		}
		echo '–';
	} else {
		echo esc_html( get_post_meta( $id, '_' . $col, true ) );
	}
}, 10, 2 );
