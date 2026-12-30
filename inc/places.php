<?php
/**
 * HT Neon – "therapy + county" landing pages, e.g. /therapies/reiki/cork/.
 *
 * Self-contained: new URLs only. Existing pages get nothing but a short list of links
 * (category and county archives). A pair gets a page when it has at least HTN_PLACES_MIN
 * published listings. Counselling and Psychotherapist share one page.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'HTN_PLACES_MIN', 5 );
define( 'HTN_PLACES_BASE', 'therapies' );
define( 'HTN_PLACES_CACHE', 'htn_places_index_v1' );

/* ------------------------------------------------------------------ *
 * Static data
 * ------------------------------------------------------------------ */

/** Irish counties (slug => name). */
function htn_places_counties() {
	return array(
		'antrim' => 'Antrim', 'armagh' => 'Armagh', 'carlow' => 'Carlow', 'cavan' => 'Cavan', 'clare' => 'Clare',
		'cork' => 'Cork', 'derry' => 'Derry', 'donegal' => 'Donegal', 'down' => 'Down', 'dublin' => 'Dublin',
		'fermanagh' => 'Fermanagh', 'galway' => 'Galway', 'kerry' => 'Kerry', 'kildare' => 'Kildare',
		'kilkenny' => 'Kilkenny', 'laois' => 'Laois', 'leitrim' => 'Leitrim', 'limerick' => 'Limerick',
		'longford' => 'Longford', 'louth' => 'Louth', 'mayo' => 'Mayo', 'meath' => 'Meath',
		'monaghan' => 'Monaghan', 'offaly' => 'Offaly', 'roscommon' => 'Roscommon', 'sligo' => 'Sligo',
		'tipperary' => 'Tipperary', 'tyrone' => 'Tyrone', 'waterford' => 'Waterford', 'westmeath' => 'Westmeath',
		'wexford' => 'Wexford', 'wicklow' => 'Wicklow',
	);
}

/** Town-level location terms and the county they belong to. */
function htn_places_town_terms() {
	return array(
		'ballincollig' => 'cork', 'glanmire' => 'cork', 'naas' => 'kildare', 'newbridge' => 'kildare',
		'moycullen' => 'galway', 'shannon' => 'clare', 'belfast' => 'antrim', 'avoca' => 'wicklow',
		'glendalough' => 'wicklow', 'laragh' => 'wicklow', 'roundwood' => 'wicklow', 'brockagh' => 'wicklow',
	);
}

/** Neighbouring counties, for "Reiki in nearby counties". */
function htn_places_neighbours() {
	return array(
		'antrim' => array( 'derry', 'tyrone', 'armagh', 'down' ),
		'armagh' => array( 'antrim', 'down', 'tyrone', 'monaghan', 'louth' ),
		'carlow' => array( 'kildare', 'wicklow', 'wexford', 'kilkenny', 'laois' ),
		'cavan' => array( 'monaghan', 'meath', 'westmeath', 'longford', 'leitrim', 'fermanagh' ),
		'clare' => array( 'galway', 'tipperary', 'limerick' ),
		'cork' => array( 'kerry', 'limerick', 'tipperary', 'waterford' ),
		'derry' => array( 'donegal', 'tyrone', 'antrim' ),
		'donegal' => array( 'derry', 'tyrone', 'fermanagh', 'leitrim', 'sligo' ),
		'down' => array( 'antrim', 'armagh', 'louth' ),
		'dublin' => array( 'meath', 'kildare', 'wicklow' ),
		'fermanagh' => array( 'tyrone', 'monaghan', 'cavan', 'leitrim', 'donegal' ),
		'galway' => array( 'mayo', 'roscommon', 'offaly', 'tipperary', 'clare' ),
		'kerry' => array( 'cork', 'limerick' ),
		'kildare' => array( 'dublin', 'meath', 'offaly', 'laois', 'carlow', 'wicklow' ),
		'kilkenny' => array( 'laois', 'carlow', 'wexford', 'waterford', 'tipperary' ),
		'laois' => array( 'offaly', 'kildare', 'carlow', 'kilkenny', 'tipperary' ),
		'leitrim' => array( 'donegal', 'fermanagh', 'cavan', 'longford', 'roscommon', 'sligo' ),
		'limerick' => array( 'clare', 'tipperary', 'cork', 'kerry' ),
		'longford' => array( 'leitrim', 'cavan', 'westmeath', 'roscommon' ),
		'louth' => array( 'meath', 'monaghan', 'armagh', 'down' ),
		'mayo' => array( 'sligo', 'roscommon', 'galway' ),
		'meath' => array( 'louth', 'monaghan', 'cavan', 'westmeath', 'offaly', 'kildare', 'dublin' ),
		'monaghan' => array( 'armagh', 'louth', 'meath', 'cavan', 'fermanagh', 'tyrone' ),
		'offaly' => array( 'westmeath', 'meath', 'kildare', 'laois', 'tipperary', 'galway', 'roscommon' ),
		'roscommon' => array( 'sligo', 'leitrim', 'longford', 'westmeath', 'offaly', 'galway', 'mayo' ),
		'sligo' => array( 'leitrim', 'roscommon', 'mayo', 'donegal' ),
		'tipperary' => array( 'offaly', 'laois', 'kilkenny', 'waterford', 'cork', 'limerick', 'clare', 'galway' ),
		'tyrone' => array( 'derry', 'antrim', 'armagh', 'monaghan', 'fermanagh', 'donegal' ),
		'waterford' => array( 'kilkenny', 'tipperary', 'cork', 'wexford' ),
		'westmeath' => array( 'longford', 'cavan', 'meath', 'offaly', 'roscommon' ),
		'wexford' => array( 'wicklow', 'carlow', 'kilkenny', 'waterford' ),
		'wicklow' => array( 'dublin', 'kildare', 'carlow', 'wexford' ),
	);
}

/** Categories that never get a page (shop types, empty or generic terms). */
function htn_places_skip_categories() {
	return array( 'therapist', 'gym', 'freelance', 'shops', 'health', 'book_store', 'home_goods_store', 'jewelry_store', 'store', 'abundance', 'spa' );
}

/** Category slugs that share one page, and that page's key. */
function htn_places_merged() {
	return array(
		'counselling'     => 'counselling-psychotherapy',
		'psychotherapist' => 'counselling-psychotherapy',
	);
}

/** Display names used in headings ("Reiki in Cork"). */
function htn_places_label( $key, $fallback = '' ) {
	$labels = array(
		'counselling-psychotherapy' => 'Counselling & Psychotherapy',
		'hypnotherapist'            => 'Hypnotherapy',
		'bio-energy'                => 'Bio-Energy Healing',
		'beauty-spa'                => 'Holistic Beauty & Spa',
		'wellness-centers'          => 'Wellness Centres',
		'card-readings'             => 'Card Readings',
		'angels-healing'            => 'Angel Healing',
		'birth-pregnancy'           => 'Pregnancy & Birth Support',
		'craniosacral'              => 'CranioSacral Therapy',
	);
	if ( isset( $labels[ $key ] ) ) {
		return $labels[ $key ];
	}
	return '' !== $fallback ? $fallback : ucwords( str_replace( '-', ' ', $key ) );
}

/** Noun for the practitioners ("38 Reiki practitioners"). */
function htn_places_people( $key, $n ) {
	$one  = array(
		'counselling-psychotherapy' => array( 'counsellor or psychotherapist', 'counsellors and psychotherapists' ),
		'yoga'                      => array( 'yoga teacher or studio', 'yoga teachers and studios' ),
		'wellness-centers'          => array( 'wellness centre', 'wellness centres' ),
		'beauty-spa'                => array( 'holistic beauty therapist or spa', 'holistic beauty therapists and spas' ),
		'meditation'                => array( 'meditation teacher', 'meditation teachers' ),
		'coaching'                  => array( 'coach', 'coaches' ),
		'massage'                   => array( 'massage therapist', 'massage therapists' ),
		'reflexology'               => array( 'reflexologist', 'reflexologists' ),
		'acupuncture'               => array( 'acupuncturist', 'acupuncturists' ),
		'kinesiology'               => array( 'kinesiologist', 'kinesiologists' ),
		'hypnotherapist'            => array( 'hypnotherapist', 'hypnotherapists' ),
		'homeopathy'                => array( 'homeopath', 'homeopaths' ),
		'herbalist'                 => array( 'herbalist', 'herbalists' ),
		'aromatherapy'              => array( 'aromatherapist', 'aromatherapists' ),
		'naturopathy'               => array( 'naturopath', 'naturopaths' ),
		'nutrition'                 => array( 'nutrition practitioner', 'nutrition practitioners' ),
		'mediumship'                => array( 'medium', 'mediums' ),
	);
	if ( isset( $one[ $key ] ) ) {
		return 1 === (int) $n ? $one[ $key ][0] : $one[ $key ][1];
	}
	return htn_places_label( $key ) . ( 1 === (int) $n ? ' practitioner' : ' practitioners' );
}

/* ------------------------------------------------------------------ *
 * Index: which pairs exist and which listings belong to each
 * ------------------------------------------------------------------ */

/**
 * Builds (and caches for 12 hours) the index:
 *   pairs[key][county] = array of listing IDs (>= HTN_PLACES_MIN)
 *   names[key]         = category display name
 *   terms[key]         = array of category term IDs
 *   loc_terms[county]  = array of location term IDs
 */
function htn_places_index() {
	static $index = null;
	if ( null !== $index ) {
		return $index;
	}
	$cached = get_transient( HTN_PLACES_CACHE );
	if ( is_array( $cached ) && isset( $cached['pairs'] ) ) {
		$index = $cached;
		return $index;
	}
	$index = array( 'pairs' => array(), 'names' => array(), 'terms' => array(), 'loc_terms' => array(), 'built' => time() );

	global $wpdb;
	$rows = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		"SELECT tr.object_id AS id, tt.taxonomy AS tax, t.slug AS slug, t.term_id AS term_id, t.name AS name
		FROM {$wpdb->term_relationships} tr
		INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id
		INNER JOIN {$wpdb->terms} t ON t.term_id = tt.term_id
		INNER JOIN {$wpdb->posts} p ON p.ID = tr.object_id
		WHERE p.post_type = 'listing' AND p.post_status = 'publish' AND tt.taxonomy IN ('listing-category','location')"
	);
	if ( ! $rows ) {
		set_transient( HTN_PLACES_CACHE, $index, HOUR_IN_SECONDS );
		return $index;
	}

	$counties = htn_places_counties();
	$towns    = htn_places_town_terms();
	$merged   = htn_places_merged();
	$skip     = htn_places_skip_categories();
	$cats     = array();
	$locs     = array();

	foreach ( $rows as $r ) {
		$id = (int) $r->id;
		if ( 'location' === $r->tax ) {
			$county = isset( $counties[ $r->slug ] ) ? $r->slug : ( isset( $towns[ $r->slug ] ) ? $towns[ $r->slug ] : '' );
			if ( '' === $county ) {
				continue;
			}
			$locs[ $id ][ $county ]                         = true;
			$index['loc_terms'][ $county ][ (int) $r->term_id ] = (int) $r->term_id;
		} else {
			if ( in_array( $r->slug, $skip, true ) ) {
				continue;
			}
			$key                                   = isset( $merged[ $r->slug ] ) ? $merged[ $r->slug ] : $r->slug;
			$cats[ $id ][ $key ]                   = true;
			$index['terms'][ $key ][ (int) $r->term_id ] = (int) $r->term_id;
			if ( ! isset( $index['names'][ $key ] ) ) {
				$index['names'][ $key ] = html_entity_decode( $r->name, ENT_QUOTES, 'UTF-8' );
			}
		}
	}

	$pairs = array();
	foreach ( $cats as $id => $keys ) {
		if ( empty( $locs[ $id ] ) ) {
			continue;
		}
		foreach ( array_keys( $keys ) as $key ) {
			foreach ( array_keys( $locs[ $id ] ) as $county ) {
				$pairs[ $key ][ $county ][] = $id;
			}
		}
	}
	foreach ( $pairs as $key => $by_county ) {
		foreach ( $by_county as $county => $ids ) {
			if ( count( $ids ) < HTN_PLACES_MIN ) {
				unset( $pairs[ $key ][ $county ] );
			}
		}
		if ( empty( $pairs[ $key ] ) ) {
			unset( $pairs[ $key ] );
		} else {
			uksort(
				$pairs[ $key ],
				function ( $a, $b ) use ( $pairs, $key ) {
					return count( $pairs[ $key ][ $b ] ) - count( $pairs[ $key ][ $a ] );
				}
			);
		}
	}
	$index['pairs'] = $pairs;
	set_transient( HTN_PLACES_CACHE, $index, 12 * HOUR_IN_SECONDS );
	return $index;
}

/** Drop the cached index when listings or their terms change. */
function htn_places_flush_cache() {
	delete_transient( HTN_PLACES_CACHE );
}
add_action(
	'set_object_terms',
	function ( $object_id, $terms, $tt_ids, $taxonomy ) {
		if ( in_array( $taxonomy, array( 'listing-category', 'location' ), true ) ) {
			htn_places_flush_cache();
		}
	},
	10,
	4
);
add_action(
	'transition_post_status',
	function ( $new, $old, $post ) {
		if ( $post && 'listing' === $post->post_type && ( 'publish' === $new || 'publish' === $old ) && $new !== $old ) {
			htn_places_flush_cache();
		}
	},
	10,
	3
);

function htn_places_url( $key = '', $county = '' ) {
	$path = '/' . HTN_PLACES_BASE . '/';
	if ( '' !== $key ) {
		$path .= $key . '/';
		if ( '' !== $county ) {
			$path .= $county . '/';
		}
	}
	return home_url( $path );
}

function htn_places_has( $key, $county ) {
	$i = htn_places_index();
	return ! empty( $i['pairs'][ $key ][ $county ] );
}

function htn_places_count( $key, $county ) {
	$i = htn_places_index();
	return empty( $i['pairs'][ $key ][ $county ] ) ? 0 : count( $i['pairs'][ $key ][ $county ] );
}

function htn_places_name( $key ) {
	$i = htn_places_index();
	return htn_places_label( $key, isset( $i['names'][ $key ] ) ? $i['names'][ $key ] : '' );
}

/* ------------------------------------------------------------------ *
 * Routing
 * ------------------------------------------------------------------ */

add_filter(
	'query_vars',
	function ( $vars ) {
		$vars[] = 'htn_places';
		$vars[] = 'htn_pk';
		$vars[] = 'htn_pc';
		return $vars;
	}
);

add_action(
	'init',
	function () {
		$b = HTN_PLACES_BASE;
		add_rewrite_rule( '^' . $b . '/sitemap\.xml$', 'index.php?htn_places=sitemap', 'top' );
		add_rewrite_rule( '^' . $b . '/?$', 'index.php?htn_places=hub', 'top' );
		add_rewrite_rule( '^' . $b . '/([a-z0-9-]+)/([a-z0-9-]+)/?$', 'index.php?htn_places=page&htn_pk=$matches[1]&htn_pc=$matches[2]', 'top' );
		add_rewrite_rule( '^' . $b . '/([a-z0-9-]+)/?$', 'index.php?htn_places=therapy&htn_pk=$matches[1]', 'top' );
		if ( get_option( 'htn_places_rules' ) !== HTN_VERSION ) {
			flush_rewrite_rules( false );
			update_option( 'htn_places_rules', HTN_VERSION, true );
		}
	},
	20
);

/** Current request: array( type, key, county ) or null. */
function htn_places_request() {
	static $req = false;
	if ( false !== $req ) {
		return $req;
	}
	$req  = null;
	$type = get_query_var( 'htn_places' );
	if ( ! $type ) {
		return $req;
	}
	$req = array(
		'type'   => (string) $type,
		'key'    => sanitize_title( (string) get_query_var( 'htn_pk' ) ),
		'county' => sanitize_title( (string) get_query_var( 'htn_pc' ) ),
	);
	return $req;
}

function htn_is_places() {
	$r = htn_places_request();
	return $r && in_array( $r['type'], array( 'hub', 'page', 'therapy' ), true ) && empty( $GLOBALS['htn_places_404'] );
}

/* Keep the main query cheap and out of the way (no blog posts are loaded). */
add_action(
	'pre_get_posts',
	function ( $q ) {
		if ( is_admin() || ! $q->is_main_query() || ! $q->get( 'htn_places' ) ) {
			return;
		}
		$q->set( 'post_type', 'page' );
		$q->set( 'post__in', array( 0 ) );
		$q->set( 'posts_per_page', 1 );
		$q->set( 'no_found_rows', true );
		$q->set( 'ignore_sticky_posts', true );
	},
	1
);

/* Decide what to show: sitemap, page, redirect or 404. Runs before the HT Neon page buffer starts. */
add_action(
	'template_redirect',
	function () {
		$r = htn_places_request();
		if ( ! $r ) {
			return;
		}
		global $wp_query;
		if ( 'sitemap' === $r['type'] ) {
			htn_places_sitemap();
			exit;
		}
		$merged = htn_places_merged();
		if ( '' !== $r['key'] && isset( $merged[ $r['key'] ] ) ) {
			wp_safe_redirect( htn_places_url( $merged[ $r['key'] ], $r['county'] ), 301 );
			exit;
		}
		$i  = htn_places_index();
		$ok = 'hub' === $r['type']
			|| ( 'therapy' === $r['type'] && ! empty( $i['pairs'][ $r['key'] ] ) )
			|| ( 'page' === $r['type'] && htn_places_has( $r['key'], $r['county'] ) );
		if ( ! $ok ) {
			$GLOBALS['htn_places_404'] = true;
			$wp_query->set_404();
			status_header( 404 );
			nocache_headers();
			return;
		}
		$wp_query->is_404      = false;
		$wp_query->is_home     = false;
		$wp_query->is_page     = false;
		$wp_query->is_singular = false;
		status_header( 200 );
	},
	-5
);

add_filter(
	'template_include',
	function ( $template ) {
		if ( htn_is_places() ) {
			$file = HTN_PATH . 'templates/place-natural.php';
			if ( file_exists( $file ) ) {
				$GLOBALS['htn_home_template'] = true; // single H1 (ours)
				$GLOBALS['htn_ev_template']   = true; // hide the theme's page title band
				return $file;
			}
		}
		return $template;
	},
	1000
);

/* WordPress would call an empty main query a 404; our template_redirect decides instead. */
add_filter(
	'pre_handle_404',
	function ( $handled, $q ) {
		return ( $q && $q->get( 'htn_places' ) ) ? true : $handled;
	},
	10,
	2
);

/* No "guess the nearest URL" redirect for our 404s. */
add_filter(
	'redirect_canonical',
	function ( $redirect ) {
		return htn_places_request() ? false : $redirect;
	}
);

/* ------------------------------------------------------------------ *
 * Page data
 * ------------------------------------------------------------------ */

/** Town (or first useful part) of a ListingPro address. */
function htn_places_town( $address, $county_name ) {
	$parts = array_map( 'trim', explode( ',', (string) $address ) );
	$bad   = '/\d|street|\bst\b|road|\brd\b|avenue|lane|park|house|centre|center|unit|square|court|drive|terrace|place|hill|quay|estate|business|floor|suite|clinic|building|ireland|irlandia|eircode|^co\.?\s|county/i';
	$best  = '';
	foreach ( $parts as $p ) {
		$p = trim( preg_replace( '/\s+/', ' ', $p ) );
		if ( '' === $p || mb_strlen( $p ) > 30 || preg_match( $bad, $p ) ) {
			continue;
		}
		if ( 0 === strcasecmp( $p, $county_name ) || 0 === strcasecmp( $p, 'Co ' . $county_name ) ) {
			continue;
		}
		if ( ! preg_match( '/^\p{Lu}[\p{L}\'’.\- ]+$/u', $p ) ) {
			continue;
		}
		$best = $p; // keep the last match: addresses run from street to town
	}
	return $best;
}

/** Listing cards for one page, best first (claimed, with photo, newest). */
function htn_places_listings( $ids, $county, $key = '' ) {
	if ( ! $ids ) {
		return array();
	}
	$q = new WP_Query(
		array(
			'post_type'           => 'listing',
			'post_status'         => 'publish',
			'post__in'            => array_map( 'intval', $ids ),
			'posts_per_page'      => count( $ids ),
			'no_found_rows'       => true,
			'ignore_sticky_posts' => true,
			'orderby'             => 'date',
			'order'               => 'DESC',
		)
	);
	$counties = htn_places_counties();
	$cname    = isset( $counties[ $county ] ) ? $counties[ $county ] : '';
	$out      = array();
	foreach ( $q->posts as $p ) {
		$o     = get_post_meta( $p->ID, 'lp_listingpro_options', true );
		$o     = is_array( $o ) ? $o : array();
		$addr  = isset( $o['gAddress'] ) && is_string( $o['gAddress'] ) ? wp_strip_all_tags( $o['gAddress'] ) : '';
		$lat   = isset( $o['latitude'] ) ? $o['latitude'] : '';
		$lng   = isset( $o['longitude'] ) ? $o['longitude'] : '';
		$geo   = ( is_numeric( $lat ) && is_numeric( $lng ) && ( 0.0 !== (float) $lat || 0.0 !== (float) $lng ) ) ? array( (float) $lat, (float) $lng ) : null;
		$img   = get_the_post_thumbnail_url( $p->ID, 'medium_large' );
		$cats  = get_the_terms( $p->ID, 'listing-category' );
		$cat   = '';
		$want  = isset( $GLOBALS['htn_places_want_terms'] ) ? $GLOBALS['htn_places_want_terms'] : array();
		if ( $cats && ! is_wp_error( $cats ) ) {
			foreach ( $cats as $c ) {
				if ( in_array( (int) $c->term_id, $want, true ) ) {
					$cat = html_entity_decode( $c->name, ENT_QUOTES, 'UTF-8' );
					break;
				}
			}
			if ( '' === $cat ) {
				foreach ( $cats as $c ) {
					if ( 'therapist' !== $c->slug ) {
						$cat = html_entity_decode( $c->name, ENT_QUOTES, 'UTF-8' );
						break;
					}
				}
			}
		}
		$claimed = '1' === (string) get_post_meta( $p->ID, 'claimed', true );
		$out[]   = array(
			'id'      => $p->ID,
			'title'   => html_entity_decode( get_the_title( $p ), ENT_QUOTES, 'UTF-8' ),
			'link'    => get_permalink( $p ),
			'img'     => $img ? $img : '',
			'cat'     => $cat,
			'town'    => htn_places_town( $addr, $cname ),
			'geo'     => $geo,
			'rank'    => ( $claimed ? 2 : 0 ) + ( $img ? 1 : 0 ),
			'date'    => $p->post_date,
		);
	}
	usort(
		$out,
		function ( $a, $b ) {
			if ( $a['rank'] !== $b['rank'] ) {
				return $b['rank'] - $a['rank'];
			}
			return strcmp( $b['date'], $a['date'] );
		}
	);
	return $out;
}

/** The most common towns among the listings (for the intro). */
function htn_places_top_towns( $items, $limit = 5 ) {
	$c = array();
	foreach ( $items as $it ) {
		if ( '' !== $it['town'] ) {
			$k       = mb_strtolower( $it['town'] );
			$c[ $k ] = array( 'name' => $it['town'], 'n' => ( isset( $c[ $k ] ) ? $c[ $k ]['n'] : 0 ) + 1 );
		}
	}
	uasort(
		$c,
		function ( $a, $b ) {
			return $b['n'] - $a['n'];
		}
	);
	return array_slice( wp_list_pluck( $c, 'name' ), 0, $limit );
}

function htn_places_list_words( $words ) {
	$words = array_values( $words );
	if ( count( $words ) < 2 ) {
		return implode( '', $words );
	}
	$last = array_pop( $words );
	return implode( ', ', $words ) . ' and ' . $last;
}

/** Intro paragraphs for a page. */
function htn_places_intro( $key, $county, $items ) {
	$counties = htn_places_counties();
	$cname    = $counties[ $county ];
	$where    = 'Dublin' === $cname ? 'Dublin' : 'County ' . $cname;
	$n        = count( $items );
	$intros   = function_exists( 'htn_tax_intros' ) ? htn_tax_intros() : array();
	$src_key  = 'counselling-psychotherapy' === $key ? 'counselling' : $key;
	$base     = isset( $intros[ $src_key ] ) ? $intros[ $src_key ] : '';
	if ( 'counselling-psychotherapy' === $key ) {
		$base = 'Find counsellors and psychotherapists for one-to-one support with anxiety, stress, grief, trauma, relationships and life changes. Compare approaches, read about each practitioner and contact them directly.';
	}
	$p1 = $base
		? preg_replace( '/\bacross Ireland\b/', 'in ' . $where, $base, 1 )
		: 'Find ' . htn_places_people( $key, 2 ) . ' in ' . $where . '. Browse profiles, compare services and contact practitioners directly.';
	if ( false === strpos( $p1, $where ) ) {
		$p1 = preg_replace( '/^Find (.+?)\./', 'Find $1 in ' . $where . '.', $p1, 1 );
	}
	$towns = htn_places_top_towns( $items );
	$p2    = sprintf(
		'%d %s %s listed in %s',
		$n,
		htn_places_people( $key, $n ),
		1 === $n ? 'is' : 'are',
		$where
	);
	$p2 .= $towns ? ', including in ' . htn_places_list_words( $towns ) . '.' : '.';
	$p2 .= ' Each profile shows the services offered, contact details and where to find them, so you can compare and get in touch directly – there are no booking fees.';
	return array( $p1, $p2 );
}

/** Other therapies in the same county (valid pages only). */
function htn_places_other_therapies( $key, $county, $limit = 14 ) {
	$i   = htn_places_index();
	$out = array();
	foreach ( $i['pairs'] as $k => $by_county ) {
		if ( $k !== $key && ! empty( $by_county[ $county ] ) ) {
			$out[ $k ] = count( $by_county[ $county ] );
		}
	}
	arsort( $out );
	return array_slice( $out, 0, $limit, true );
}

/** Same therapy in other counties: neighbours first, then the largest. */
function htn_places_other_counties( $key, $county, $limit = 10 ) {
	$i = htn_places_index();
	if ( empty( $i['pairs'][ $key ] ) ) {
		return array();
	}
	$all = array();
	foreach ( $i['pairs'][ $key ] as $c => $ids ) {
		if ( $c !== $county ) {
			$all[ $c ] = count( $ids );
		}
	}
	$nb  = htn_places_neighbours();
	$out = array();
	foreach ( isset( $nb[ $county ] ) ? $nb[ $county ] : array() as $c ) {
		if ( isset( $all[ $c ] ) ) {
			$out[ $c ] = $all[ $c ];
		}
	}
	arsort( $all );
	foreach ( $all as $c => $n ) {
		if ( count( $out ) >= $limit ) {
			break;
		}
		if ( ! isset( $out[ $c ] ) ) {
			$out[ $c ] = $n;
		}
	}
	return $out;
}

function htn_places_county_link( $county ) {
	$t = get_term_by( 'slug', $county, 'location' );
	if ( $t && ! is_wp_error( $t ) ) {
		$l = get_term_link( $t );
		return is_wp_error( $l ) ? '' : $l;
	}
	return '';
}

function htn_places_category_link( $key ) {
	$slug = 'counselling-psychotherapy' === $key ? 'counselling' : $key;
	$t    = get_term_by( 'slug', $slug, 'listing-category' );
	if ( $t && ! is_wp_error( $t ) ) {
		$l = get_term_link( $t );
		return is_wp_error( $l ) ? '' : $l;
	}
	return '';
}

/** Everything the template and the SEO filters need, computed once. */
function htn_places_context() {
	static $ctx = null;
	if ( null !== $ctx ) {
		return $ctx;
	}
	$r        = htn_places_request();
	$counties = htn_places_counties();
	$i        = htn_places_index();
	$ctx      = array( 'type' => $r ? $r['type'] : '' );
	if ( ! $r ) {
		return $ctx;
	}
	if ( 'page' === $r['type'] && htn_places_has( $r['key'], $r['county'] ) ) {
		$key    = $r['key'];
		$county = $r['county'];
		$GLOBALS['htn_places_want_terms'] = isset( $i['terms'][ $key ] ) ? array_values( array_map( 'intval', $i['terms'][ $key ] ) ) : array();
		$items  = htn_places_listings( $i['pairs'][ $key ][ $county ], $county, $key );
		$label  = htn_places_name( $key );
		$cname  = $counties[ $county ];
		$ctx   += array(
			'key'      => $key,
			'county'   => $county,
			'label'    => $label,
			'cname'    => $cname,
			'items'    => $items,
			'h1'       => $label . ' in ' . $cname,
			'intro'    => htn_places_intro( $key, $county, $items ),
			'url'      => htn_places_url( $key, $county ),
			'title'    => $label . ' in ' . $cname . ' – ' . count( $items ) . ' Practitioners | Holistic Therapists Ireland',
			'desc'     => 'Find ' . count( $items ) . ' ' . htn_places_people( $key, count( $items ) ) . ' in ' . ( 'Dublin' === $cname ? 'Dublin' : 'County ' . $cname )
				. ( htn_places_top_towns( $items, 3 ) ? ', including ' . htn_places_list_words( htn_places_top_towns( $items, 3 ) ) : '' )
				. '. Compare profiles, services and contact details.',
			'others'   => htn_places_other_therapies( $key, $county ),
			'nearby'   => htn_places_other_counties( $key, $county ),
			'cat_link' => htn_places_category_link( $key ),
			'loc_link' => htn_places_county_link( $county ),
		);
	} elseif ( 'therapy' === $r['type'] && ! empty( $i['pairs'][ $r['key'] ] ) ) {
		$key   = $r['key'];
		$label = htn_places_name( $key );
		$list  = array();
		foreach ( $i['pairs'][ $key ] as $c => $ids ) {
			$list[ $c ] = count( $ids );
		}
		$ctx += array(
			'key'      => $key,
			'label'    => $label,
			'list'     => $list,
			'h1'       => $label . ' in Ireland by County',
			'url'      => htn_places_url( $key ),
			'title'    => $label . ' in Ireland by County | Holistic Therapists Ireland',
			'desc'     => 'Find ' . htn_places_people( $key, 2 ) . ' by county: ' . htn_places_list_words( array_slice( array_map( function ( $c ) use ( $counties ) {
				return $counties[ $c ];
			}, array_keys( $list ) ), 0, 5 ) ) . ' and more. Compare local practitioners on Holistic Therapists Ireland.',
			'cat_link' => htn_places_category_link( $key ),
		);
	} elseif ( 'hub' === $r['type'] ) {
		$by_county = array();
		foreach ( $i['pairs'] as $k => $cs ) {
			foreach ( $cs as $c => $ids ) {
				$by_county[ $c ][ $k ] = count( $ids );
			}
		}
		ksort( $by_county );
		foreach ( $by_county as $c => $ks ) {
			arsort( $ks );
			$by_county[ $c ] = $ks;
		}
		$ctx += array(
			'by_county' => $by_county,
			'h1'        => 'Holistic Therapies by County',
			'url'       => htn_places_url(),
			'title'     => 'Holistic Therapies by County in Ireland | Holistic Therapists Ireland',
			'desc'      => 'Browse holistic therapists by county and therapy – Reiki, massage, reflexology, counselling, yoga and more in Dublin, Cork, Galway and across Ireland.',
		);
	}
	return $ctx;
}

/* ------------------------------------------------------------------ *
 * SEO: title, description, canonical, robots, schema
 * ------------------------------------------------------------------ */

function htn_places_meta( $field, $value ) {
	if ( ! htn_is_places() ) {
		return $value;
	}
	$c = htn_places_context();
	return isset( $c[ $field ] ) ? $c[ $field ] : $value;
}

add_filter( 'rank_math/frontend/title', function ( $t ) { return htn_places_meta( 'title', $t ); }, 30 );
add_filter( 'pre_get_document_title', function ( $t ) { return htn_places_meta( 'title', $t ); }, 30 );
add_filter( 'rank_math/frontend/description', function ( $d ) { return htn_places_meta( 'desc', $d ); }, 30 );
add_filter( 'rank_math/frontend/canonical', function ( $u ) { return htn_places_meta( 'url', $u ); }, 30 );
add_filter( 'rank_math/opengraph/url', function ( $u ) { return htn_places_meta( 'url', $u ); }, 30 );
add_filter( 'rank_math/opengraph/facebook/og_title', function ( $t ) { return htn_places_meta( 'h1', $t ); }, 30 );
add_filter( 'rank_math/opengraph/twitter/twitter_title', function ( $t ) { return htn_places_meta( 'h1', $t ); }, 30 );
add_filter( 'rank_math/opengraph/facebook/og_description', function ( $d ) { return htn_places_meta( 'desc', $d ); }, 30 );
add_filter( 'rank_math/opengraph/twitter/twitter_description', function ( $d ) { return htn_places_meta( 'desc', $d ); }, 30 );
add_filter(
	'rank_math/frontend/robots',
	function ( $robots ) {
		if ( htn_is_places() ) {
			return array( 'index' => 'index', 'follow' => 'follow', 'max-snippet' => 'max-snippet:-1', 'max-image-preview' => 'max-image-preview:large' );
		}
		return $robots;
	},
	30
);
/* Rank Math's own breadcrumb/page entities would describe the wrong page; ours are printed in the template. */
add_filter(
	'rank_math/json_ld',
	function ( $data ) {
		if ( htn_is_places() && is_array( $data ) ) {
			foreach ( $data as $k => $entity ) {
				$type = is_array( $entity ) && isset( $entity['@type'] ) ? (array) $entity['@type'] : array();
				if ( array_intersect( $type, array( 'BreadcrumbList', 'CollectionPage', 'WebPage', 'ItemList' ) ) ) {
					unset( $data[ $k ] );
				}
			}
		}
		return $data;
	},
	99
);
/* Without Rank Math: a plain canonical and description. */
add_action(
	'wp_head',
	function () {
		if ( htn_is_places() && ! defined( 'RANK_MATH_VERSION' ) ) {
			$c = htn_places_context();
			echo '<link rel="canonical" href="' . esc_url( $c['url'] ) . '">' . "\n";
			echo '<meta name="description" content="' . esc_attr( $c['desc'] ) . '">' . "\n";
		}
	},
	1
);

function htn_places_schema() {
	$c     = htn_places_context();
	$home  = home_url( '/' );
	$crumb = array( array( 'Home', $home ), array( 'Therapies by County', htn_places_url() ) );
	if ( ! empty( $c['key'] ) ) {
		$crumb[] = array( $c['label'], htn_places_url( $c['key'] ) );
	}
	if ( ! empty( $c['county'] ) ) {
		$crumb[] = array( $c['cname'], $c['url'] );
	}
	$items = array();
	foreach ( $crumb as $n => $cr ) {
		$items[] = array( '@type' => 'ListItem', 'position' => $n + 1, 'name' => $cr[0], 'item' => $cr[1] );
	}
	$graph = array(
		array( '@type' => 'BreadcrumbList', '@id' => $c['url'] . '#breadcrumb', 'itemListElement' => $items ),
		array(
			'@type'       => 'CollectionPage',
			'@id'         => $c['url'] . '#webpage',
			'url'         => $c['url'],
			'name'        => $c['h1'],
			'description' => $c['desc'],
			'breadcrumb'  => array( '@id' => $c['url'] . '#breadcrumb' ),
			'isPartOf'    => array( '@type' => 'WebSite', 'url' => $home, 'name' => 'Holistic Therapists Ireland' ),
		),
	);
	if ( ! empty( $c['items'] ) ) {
		$list = array();
		foreach ( array_slice( $c['items'], 0, 100 ) as $n => $it ) {
			$list[] = array( '@type' => 'ListItem', 'position' => $n + 1, 'url' => $it['link'], 'name' => $it['title'] );
		}
		$graph[] = array( '@type' => 'ItemList', '@id' => $c['url'] . '#list', 'name' => $c['h1'], 'numberOfItems' => count( $c['items'] ), 'itemListElement' => $list );
	}
	return wp_json_encode( array( '@context' => 'https://schema.org', '@graph' => $graph ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG );
}

add_action(
	'wp_head',
	function () {
		if ( htn_is_places() ) {
			echo '<script type="application/ld+json">' . htn_places_schema() . '</script>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput
		}
	},
	30
);

/* Share image: Rank Math has none for these routes. */
add_action(
	'wp_head',
	function () {
		if ( htn_is_places() ) {
			$img = esc_url( HTN_URL . 'assets/img/og-default.jpg' );
			echo '<meta property="og:image" content="' . $img . '" />' . "\n" . '<meta property="og:image:width" content="1200" />' . "\n" . '<meta property="og:image:height" content="630" />' . "\n" . '<meta name="twitter:image" content="' . $img . '" />' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput
		}
	},
	31
);

add_action(
	'wp_enqueue_scripts',
	function () {
		if ( htn_is_places() ) {
			$c = htn_places_context();
			if ( ! empty( $c['items'] ) ) {
				wp_enqueue_style( 'htn-leaflet', HTN_URL . 'assets/vendor/leaflet/leaflet.css', array(), '1.9.4' );
				wp_enqueue_script( 'htn-leaflet', HTN_URL . 'assets/vendor/leaflet/leaflet.js', array(), '1.9.4', true );
			}
		}
	},
	10000
);

/* ------------------------------------------------------------------ *
 * Sitemap (/therapies/sitemap.xml), listed in Rank Math's index and robots.txt
 * ------------------------------------------------------------------ */

function htn_places_sitemap() {
	$i    = htn_places_index();
	$urls = array( htn_places_url() );
	foreach ( $i['pairs'] as $k => $cs ) {
		$urls[] = htn_places_url( $k );
		foreach ( array_keys( $cs ) as $c ) {
			$urls[] = htn_places_url( $k, $c );
		}
	}
	$mod = gmdate( 'c', isset( $i['built'] ) ? (int) $i['built'] : time() );
	status_header( 200 );
	header( 'Content-Type: application/xml; charset=UTF-8' );
	header( 'X-Robots-Tag: noindex, follow', true );
	echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
	foreach ( $urls as $u ) {
		echo "\t<url><loc>" . esc_url( $u ) . '</loc><lastmod>' . esc_html( $mod ) . "</lastmod></url>\n";
	}
	echo '</urlset>';
}

add_filter(
	'rank_math/sitemap/index',
	function ( $xml ) {
		$i = htn_places_index();
		if ( empty( $i['pairs'] ) ) {
			return $xml;
		}
		return $xml . "\t<sitemap>\n\t\t<loc>" . esc_url( htn_places_url() . 'sitemap.xml' ) . "</loc>\n\t\t<lastmod>" . esc_html( gmdate( 'c', (int) $i['built'] ) ) . "</lastmod>\n\t</sitemap>\n";
	}
);

add_filter(
	'robots_txt',
	function ( $out, $public ) {
		if ( $public ) {
			$out = rtrim( (string) $out ) . "\nSitemap: " . htn_places_url() . "sitemap.xml\n";
		}
		return $out;
	},
	99,
	2
);

/* ------------------------------------------------------------------ *
 * Links from the existing category and county archives
 * ------------------------------------------------------------------ */

/** HTML block of links for a category or location archive term (empty if none). */
function htn_places_links_for_term( $term ) {
	if ( ! $term || empty( $term->taxonomy ) ) {
		return '';
	}
	$i        = htn_places_index();
	$counties = htn_places_counties();
	$links    = array();
	if ( 'listing-category' === $term->taxonomy ) {
		$merged = htn_places_merged();
		$key    = isset( $merged[ $term->slug ] ) ? $merged[ $term->slug ] : $term->slug;
		if ( empty( $i['pairs'][ $key ] ) ) {
			return '';
		}
		$title = htn_places_name( $key ) . ' by county';
		foreach ( $i['pairs'][ $key ] as $c => $ids ) {
			$links[] = array( $counties[ $c ], htn_places_url( $key, $c ), count( $ids ) );
		}
		$all = array( 'All counties', htn_places_url( $key ) );
	} elseif ( 'location' === $term->taxonomy && isset( $counties[ $term->slug ] ) ) {
		$c   = $term->slug;
		$ks  = array();
		foreach ( $i['pairs'] as $k => $cs ) {
			if ( ! empty( $cs[ $c ] ) ) {
				$ks[ $k ] = count( $cs[ $c ] );
			}
		}
		if ( ! $ks ) {
			return '';
		}
		arsort( $ks );
		$title = 'Therapies in ' . $counties[ $c ];
		foreach ( $ks as $k => $n ) {
			$links[] = array( htn_places_name( $k ), htn_places_url( $k, $c ), $n );
		}
		$all = array( 'All therapies by county', htn_places_url() );
	} else {
		return '';
	}
	$html = '<nav class="htn-pl-links" aria-label="' . esc_attr( $title ) . '"><p class="htn-pl-links__title">' . esc_html( $title ) . '</p><ul>';
	foreach ( $links as $l ) {
		$html .= '<li><a href="' . esc_url( $l[1] ) . '">' . esc_html( $l[0] ) . ' <span>' . (int) $l[2] . '</span></a></li>';
	}
	$html .= '<li class="htn-pl-links__all"><a href="' . esc_url( $all[1] ) . '">' . esc_html( $all[0] ) . ' &rarr;</a></li></ul></nav>';
	return $html;
}

/* Small inline styles for the link block on archive pages (the full page CSS lives in natural-pages.css). */
add_action(
	'wp_head',
	function () {
		if ( function_exists( 'htn_is_dir_tax' ) && htn_is_dir_tax() ) {
			echo '<style id="htn-pl-links-css">.htn-pl-links{margin:14px 0 4px}.htn-pl-links__title{font-weight:600;margin:0 0 8px;color:#2f5f2c}.htn-pl-links ul{list-style:none;margin:0;padding:0;display:flex;flex-wrap:wrap;gap:8px}.htn-pl-links li a{display:inline-block;padding:5px 12px;border:1px solid rgba(63,122,58,.35);border-radius:999px;background:#fff;color:#2f5f2c;font-size:14px;text-decoration:none;line-height:1.4}.htn-pl-links li a:hover{background:#2f5f2c;color:#fff}.htn-pl-links li a span{opacity:.65;font-size:12px;margin-left:2px}.htn-pl-links__all a{border-style:dashed!important}</style>' . "\n";
		}
	},
	99
);
