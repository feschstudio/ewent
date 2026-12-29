<?php
/**
 * Suchmaschinen: Vergangene Events bekommen noindex und fliegen aus der Sitemap.
 * Ein Event gilt als vorbei, wenn sein letzter Termin vor heute liegt. Die Seite selbst bleibt erreichbar.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Ist das Event vorbei (letzter Termin liegt vor heute)? Events ohne Termin gelten nie als vorbei. */
function ewent_event_is_over( $post_id ) {
	$dates = function_exists( 'ewent_get_dates' ) ? ewent_get_dates( $post_id ) : array();
	if ( ! $dates ) {
		return false;
	}
	$last = end( $dates );
	return $last[0] < wp_date( 'Y-m-d' );
}

add_filter( 'wp_robots', function ( $r ) {
	if ( is_singular( 'ewent_event' ) && ewent_event_is_over( get_queried_object_id() ) ) {
		$r['noindex'] = true;
		$r['follow']  = true;
		unset( $r['max-image-preview'] );
	}
	return $r;
} );

/** IDs aller vergangenen Events, eine Stunde zwischengespeichert. */
function ewent_over_ids() {
	$cached = get_transient( 'ewent_over_ids' );
	if ( is_array( $cached ) ) {
		return $cached;
	}
	$ids  = get_posts( array(
		'post_type'      => 'ewent_event',
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'fields'         => 'ids',
		'no_found_rows'  => true,
	) );
	$over = array();
	foreach ( $ids as $id ) {
		if ( ewent_event_is_over( $id ) ) {
			$over[] = (int) $id;
		}
	}
	set_transient( 'ewent_over_ids', $over, HOUR_IN_SECONDS );
	return $over;
}

add_action( 'save_post_ewent_event', function () {
	delete_transient( 'ewent_over_ids' );
}, 99 );

add_filter( 'wp_sitemaps_posts_query_args', function ( $args, $post_type ) {
	if ( 'ewent_event' === $post_type ) {
		$over = ewent_over_ids();
		if ( $over ) {
			$args['post__not_in'] = array_merge( isset( $args['post__not_in'] ) ? (array) $args['post__not_in'] : array(), $over );
		}
	}
	return $args;
}, 10, 2 );

/* ------------------------------------------------------------------
 * Titel, Beschreibung, Canonical, Open Graph und Strukturdaten
 * ------------------------------------------------------------------ */

function ewent_seo_is_home() {
	return ! get_query_var( 'ewent_konto' ) && ( is_front_page() || is_post_type_archive( 'ewent_event' ) );
}

/** Kurzes Datum wie "3. Dez 2026". */
function ewent_seo_date( $ymd ) {
	$mon = array( 'Jän', 'Feb', 'Mär', 'Apr', 'Mai', 'Jun', 'Jul', 'Aug', 'Sep', 'Okt', 'Nov', 'Dez' );
	$t   = strtotime( $ymd . ' 12:00' );
	return (int) gmdate( 'j', $t ) . '. ' . $mon[ (int) gmdate( 'n', $t ) - 1 ] . ' ' . gmdate( 'Y', $t );
}

/** Nächster Termin ab heute, sonst der erste. */
function ewent_seo_next_date( $post_id ) {
	$dates = ewent_get_dates( $post_id );
	if ( ! $dates ) {
		return '';
	}
	$today = wp_date( 'Y-m-d' );
	foreach ( $dates as $d ) {
		if ( $d[0] >= $today ) {
			return $d[0];
		}
	}
	return $dates[0][0];
}

function ewent_seo_home_desc() {
	return 'Veranstaltungen in der Region Krems: Märkte, Konzerte, Kulinarik und Sport in Wachau, Kremstal, Kamptal und Traisental. Von uns gesammelt, von Veranstaltern ergänzt.';
}

function ewent_seo_event_desc( $post_id ) {
	$txt = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( get_post_field( 'post_content', $post_id ) ) ) );
	if ( $txt ) {
		$txt = wp_trim_words( $txt, 26, '…' );
		return mb_strlen( $txt ) > 158 ? rtrim( mb_substr( $txt, 0, 155 ) ) . '…' : $txt;
	}
	$cat   = (string) get_post_meta( $post_id, '_ew_cat', true );
	$place = trim( get_post_meta( $post_id, '_ew_place', true ) . ', ' . get_post_meta( $post_id, '_ew_town', true ), ', ' );
	$d     = ewent_seo_next_date( $post_id );
	return trim( ( $cat ?: 'Veranstaltung' ) . ( $place ? ' in ' . $place : '' ) . ( $d ? ', ' . ewent_seo_date( $d ) : '' ) ) . '. Alle Infos auf ewent., dem Veranstaltungskalender der Region Krems.';
}

add_filter( 'pre_get_document_title', function ( $t ) {
	if ( get_query_var( 'ewent_konto' ) ) {
		return $t;
	}
	if ( ewent_seo_is_home() && ! is_post_type_archive( 'ewent_event' ) ) {
		return 'ewent. – Veranstaltungen in der Region Krems';
	}
	if ( is_post_type_archive( 'ewent_heuriger' ) && ! is_404() ) {
		return 'Heurigenkalender Region Krems: Wer hat heute ausg’steckt? | ewent.';
	}
	if ( is_post_type_archive( 'ewent_lokal' ) && ! is_404() ) {
		return 'Wer hat jetzt offen? Restaurants, Cafés und Bars in Krems und der Wachau | ewent.';
	}
	if ( is_singular( 'ewent_lokal' ) && ! is_404() ) {
		$id = get_queried_object_id();
		return html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' ) . ', ' . get_post_meta( $id, '_el_town', true ) . ': Öffnungszeiten | ewent.';
	}
	if ( is_singular( 'ewent_heuriger' ) && ! is_404() ) {
		$id = get_queried_object_id();
		return html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' ) . ', ' . get_post_meta( $id, '_eh_town', true ) . ': Heurigentermine | ewent.';
	}
	if ( is_singular( 'ewent_event' ) ) {
		$id    = get_queried_object_id();
		$place = trim( (string) get_post_meta( $id, '_ew_town', true ) );
		$d     = ewent_seo_next_date( $id );
		$extra = trim( $place . ( $d ? ( $place ? ', ' : '' ) . ewent_seo_date( $d ) : '' ) );
		return html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' ) . ( $extra ? ' – ' . $extra : '' ) . ' | ewent.';
	}
	return $t;
}, 20 );

/** ISO-Datum mit Uhrzeit und Zeitzone (oder nur Datum, wenn keine Uhrzeit). */
function ewent_seo_iso( $date, $time ) {
	if ( ! $time || '00:00' === $time ) {
		return $date;
	}
	try {
		return ( new DateTimeImmutable( $date . ' ' . $time, wp_timezone() ) )->format( 'c' );
	} catch ( Exception $e ) {
		return $date;
	}
}

function ewent_seo_event_schema( $id ) {
	$dates = ewent_get_dates( $id );
	if ( ! $dates ) {
		return null;
	}
	$first = $dates[0];
	$last  = $dates[ count( $dates ) - 1 ];
	$tend  = (string) get_post_meta( $id, '_ew_time_end', true );
	$m     = function ( $k ) use ( $id ) { return trim( (string) get_post_meta( $id, $k, true ) ); };
	$place = $m( '_ew_place' );
	$town  = $m( '_ew_town' );
	$org   = $m( '_ew_org' );
	$link  = $m( '_ew_link' );
	$price = ewent_price_label( $m( '_ew_price' ) );
	$img   = get_the_post_thumbnail_url( $id, 'large' );

	$ld = array(
		'@context'            => 'https://schema.org',
		'@type'               => 'Event',
		'name'                => html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' ),
		'startDate'           => ewent_seo_iso( $first[0], $first[1] ),
		'eventStatus'         => 'https://schema.org/EventScheduled',
		'eventAttendanceMode' => 'https://schema.org/OfflineEventAttendanceMode',
		'url'                 => get_permalink( $id ),
		'description'         => ewent_seo_event_desc( $id ),
	);
	$end_date = $last[0];
	$end_time = ( $first[0] === $last[0] && $tend ) ? $tend : ( ( $first[0] !== $last[0] ) ? $last[1] : '' );
	if ( $first[0] !== $last[0] || $tend ) {
		$ld['endDate'] = ewent_seo_iso( $end_date, $end_time );
	}
	$addr = array( '@type' => 'PostalAddress', 'addressCountry' => 'AT' );
	if ( $town ) {
		$addr['addressLocality'] = $town;
	}
	$ld['location'] = array( '@type' => 'Place', 'name' => $place ?: ( $town ?: 'Region Krems' ), 'address' => $addr );
	if ( $img ) {
		$ld['image'] = array( $img );
	}
	if ( $org ) {
		$ld['organizer'] = array( '@type' => 'Organization', 'name' => $org );
	}
	$amount = null;
	if ( '' === $price || preg_match( '/^frei$|gratis|frei(er)? eintritt|kostenlos/i', $price ) ) {
		$amount = 0;
	} elseif ( preg_match( '/\d+(?:[.,]\d{1,2})?/', $price, $mm ) ) {
		$amount = (float) str_replace( ',', '.', $mm[0] );
	}
	if ( null !== $amount ) {
		$ld['offers'] = array(
			'@type'         => 'Offer',
			'url'           => $link ?: get_permalink( $id ),
			'price'         => $amount,
			'priceCurrency' => 'EUR',
			'availability'  => 'https://schema.org/InStock',
		);
	}
	return $ld;
}

function ewent_seo_lokal_schema( $id ) {
	$m  = function ( $k ) use ( $id ) { return trim( (string) get_post_meta( $id, $k, true ) ); };
	$x  = ewent_lok_row( $id );
	$ty = array( 'Restaurant' => 'Restaurant', 'Café' => 'CafeOrCoffeeShop', 'Bar' => 'BarOrPub' );
	$ld = array(
		'@context' => 'https://schema.org',
		'@type'    => $ty[ $x['k'] ],
		'name'     => $x['n'],
		'url'      => $m( '_el_web' ) ? 'https://' . $m( '_el_web' ) : $x['u'],
		'address'  => array( '@type' => 'PostalAddress', 'streetAddress' => $m( '_el_addr' ), 'addressLocality' => ewent_lok_ort( $x['o'] )[1] ?? $x['o'], 'addressCountry' => 'AT' ),
	);
	if ( $m( '_el_tel' ) ) {
		$ld['telephone'] = preg_replace( '/^0/', '+43 ', $m( '_el_tel' ) );
	}
	$en = array( 'Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday' );
	$oh = array();
	foreach ( $x['w'] as $i => $z ) {
		foreach ( $z as $r ) {
			if ( '' !== $r[1] ) {
				$oh[ $r[0] . $r[1] ]['d'][] = $en[ $i ];
				$oh[ $r[0] . $r[1] ]['r']   = $r;
			}
		}
	}
	foreach ( $oh as $o ) {
		$ld['openingHoursSpecification'][] = array( '@type' => 'OpeningHoursSpecification', 'dayOfWeek' => $o['d'], 'opens' => $o['r'][0], 'closes' => '24:00' === $o['r'][1] ? '23:59' : $o['r'][1] );
	}
	return $ld;
}

function ewent_seo_ld( $data ) {
	echo '<script type="application/ld+json">' . wp_json_encode( $data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP ) . "</script>\n";
}

/** Gibt alle Meta-Tags für Suchmaschinen und soziale Netzwerke aus. */
function ewent_seo_meta() {
	if ( get_query_var( 'ewent_konto' ) ) {
		return;
	}
	$icons  = get_template_directory_uri() . '/assets/icons/';
	$og_img = $icons . 'og-image.png?ver=' . EWENT_VERSION;
	$title  = wp_get_document_title();
	$url    = '';
	$desc   = '';
	$type   = 'website';

	if ( ewent_seo_is_home() ) {
		$url  = home_url( '/' );
		$desc = ewent_seo_home_desc();
		echo '<link rel="canonical" href="' . esc_url( $url ) . '">' . "\n";
	} elseif ( is_singular( 'ewent_event' ) ) {
		$pid  = get_queried_object_id();
		$url  = get_permalink( $pid );
		$desc = ewent_seo_event_desc( $pid );
		$type = 'article';
		$big  = get_the_post_thumbnail_url( $pid, 'large' );
		if ( $big ) {
			$og_img = $big;
		}
	} elseif ( is_404() ) {
		$url = '';
	} elseif ( is_post_type_archive( 'ewent_heuriger' ) ) {
		$url  = get_post_type_archive_link( 'ewent_heuriger' );
		$desc = 'Welcher Heurige hat heute offen? Alle Ausstecktermine in Wachau, Kremstal, Kamptal und Traisental nach Tag und Ort, mit Uhrzeit, Adresse und Telefon.';
		echo '<link rel="canonical" href="' . esc_url( $url ) . '">' . "\n";
	} elseif ( is_singular( 'ewent_heuriger' ) ) {
		$pid  = get_queried_object_id();
		$url  = get_permalink( $pid );
		$desc = html_entity_decode( get_the_title( $pid ), ENT_QUOTES, 'UTF-8' ) . ' in ' . get_post_meta( $pid, '_eh_town', true ) . ' (' . get_post_meta( $pid, '_eh_valley', true ) . '): Wann ist ausg’steckt? Alle Termine, Uhrzeiten, Adresse und Anfahrt.';
	} elseif ( is_post_type_archive( 'ewent_lokal' ) ) {
		$url  = get_post_type_archive_link( 'ewent_lokal' );
		$desc = 'Welches Lokal hat jetzt offen? Öffnungszeiten von Restaurants, Cafés und Bars in Krems, Wachau, Kremstal, Kamptal und Traisental, für jetzt oder jede andere Uhrzeit, auch an Feiertagen.';
		echo '<link rel="canonical" href="' . esc_url( $url ) . '">' . "\n";
	} elseif ( is_singular( 'ewent_lokal' ) ) {
		$pid  = get_queried_object_id();
		$url  = get_permalink( $pid );
		$desc = html_entity_decode( get_the_title( $pid ), ENT_QUOTES, 'UTF-8' ) . ' in ' . get_post_meta( $pid, '_el_town', true ) . ': Hat das Lokal heute offen? Öffnungszeiten, Feiertage, Urlaub, Adresse und Telefon.';
	} elseif ( is_singular() ) {
		$url = get_permalink( get_queried_object_id() );
	}

	if ( $desc ) {
		echo '<meta name="description" content="' . esc_attr( $desc ) . '">' . "\n";
	}
	echo '<meta property="og:locale" content="de_AT">' . "\n";
	echo '<meta property="og:type" content="' . esc_attr( $type ) . '">' . "\n";
	echo '<meta property="og:site_name" content="ewent.">' . "\n";
	echo '<meta property="og:title" content="' . esc_attr( $title ) . '">' . "\n";
	if ( $desc ) {
		echo '<meta property="og:description" content="' . esc_attr( $desc ) . '">' . "\n";
	}
	if ( $url ) {
		echo '<meta property="og:url" content="' . esc_url( $url ) . '">' . "\n";
	}
	echo '<meta property="og:image" content="' . esc_url( $og_img ) . '">' . "\n";
	echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
	echo '<meta name="twitter:title" content="' . esc_attr( $title ) . '">' . "\n";
	if ( $desc ) {
		echo '<meta name="twitter:description" content="' . esc_attr( $desc ) . '">' . "\n";
	}
	echo '<meta name="twitter:image" content="' . esc_url( $og_img ) . '">' . "\n";

	if ( ewent_seo_is_home() && is_front_page() ) {
		ewent_seo_ld( array(
			'@context' => 'https://schema.org',
			'@graph'   => array(
				array( '@type' => 'WebSite', '@id' => home_url( '/#website' ), 'url' => home_url( '/' ), 'name' => 'ewent.', 'description' => ewent_seo_home_desc(), 'inLanguage' => 'de-AT' ),
				array( '@type' => 'Organization', '@id' => home_url( '/#org' ), 'name' => 'ewent.', 'url' => home_url( '/' ), 'logo' => $icons . 'icon-512.png?ver=' . EWENT_VERSION, 'email' => 'info@ewent.at', 'sameAs' => array_values( array_filter( array( ( function_exists( 'ewent_ig_url' ) ? ewent_ig_url() : get_option( 'ewent_ig', 'https://www.instagram.com/ewent.krems' ) ), get_option( 'ewent_fb', 'https://www.facebook.com/share/1JnMTqeywW/' ) ) ) ) ),
			),
		) );
	} elseif ( is_singular( 'ewent_heuriger' ) && ! is_404() ) {
		$pid = get_queried_object_id();
		$m   = function ( $k ) use ( $pid ) { return trim( (string) get_post_meta( $pid, $k, true ) ); };
		$ad  = array( '@type' => 'PostalAddress', 'addressLocality' => $m( '_eh_town' ), 'addressCountry' => 'AT' );
		if ( preg_match( '/^(.+), (?:(\d{4}) )?[^,]+$/u', $m( '_eh_addr' ), $x ) ) {
			$ad['streetAddress'] = $x[1];
			if ( ! empty( $x[2] ) ) {
				$ad['postalCode'] = $x[2];
			}
		}
		$ld = array( '@context' => 'https://schema.org', '@type' => 'FoodEstablishment', 'name' => html_entity_decode( get_the_title( $pid ), ENT_QUOTES, 'UTF-8' ), 'servesCuisine' => 'Heuriger', 'address' => $ad );
		if ( $m( '_eh_tel' ) ) {
			$ld['telephone'] = preg_replace( '/^0/', '+43 ', $m( '_eh_tel' ) );
		}
		ewent_seo_ld( $ld );
	} elseif ( is_singular( 'ewent_lokal' ) && ! is_404() && ! isset( $_GET['wirt'] ) ) {
		ewent_seo_ld( ewent_seo_lokal_schema( get_queried_object_id() ) );
	} elseif ( is_singular( 'ewent_event' ) ) {
		$ld = ewent_seo_event_schema( get_queried_object_id() );
		if ( $ld ) {
			ewent_seo_ld( $ld );
		}
	}
}
add_action( 'wp_head', 'ewent_seo_meta', 2 );

/** Google Search Console: Bestätigung der Inhaberschaft (nur auf der Startseite nötig). */
add_action( 'wp_head', function () {
	if ( is_front_page() ) {
		echo '<meta name="google-site-verification" content="HVAy-hizdppBXXr9bbDUJBaIyv0ItmBfLhfPemG0q40" />' . "\n";
	}
}, 1 );

/** Benutzernamen nicht öffentlich zeigen: keine Autoren in der Sitemap, Autorenseiten und ?author=1 enden in „nicht gefunden“. */
add_filter( 'wp_sitemaps_add_provider', function ( $provider, $name ) {
	return 'users' === $name ? false : $provider;
}, 10, 2 );
add_action( 'template_redirect', function () {
	if ( ! is_author() ) {
		return;
	}
	remove_action( 'template_redirect', 'redirect_canonical' );
	global $wp_query;
	$wp_query->set_404();
	status_header( 404 );
	nocache_headers();
}, 1 );
