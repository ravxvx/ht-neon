<?php
/**
 * Plugin Name: HT Neon
 * Description: Ciemny, fioletowo-różowy wygląd holistictherapists.ie nakładany na motyw ListingPro: własny nagłówek z logo, nowa strona główna (baner z wyszukiwarką, kategorie, zachęta do rejestracji, liczniki) i odświeżone podstrony. Tryb podglądu pokazuje zmiany tylko administratorom. Wyłączenie wtyczki przywraca poprzedni wygląd.
 * Version: 3.50.0
 * Author: Holistic Therapists Ireland
 * License: GPL-2.0-or-later
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Text Domain: ht-neon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'HTN_VERSION', '3.50.0' );
define( 'HTN_OPTION', 'htn_settings' );
define( 'HTN_URL', plugin_dir_url( __FILE__ ) );
define( 'HTN_PATH', plugin_dir_path( __FILE__ ) );

/* Therapy + county landing pages (/therapies/…). */
if ( file_exists( HTN_PATH . 'inc/places.php' ) ) {
	require_once HTN_PATH . 'inc/places.php';
}

/* ------------------------------------------------------------------ *
 * Settings
 * ------------------------------------------------------------------ */

function htn_defaults() {
	return array(
		'mode'       => 'preview', // off | preview | live
		'theme'      => 'natural', // neon | natural
		'home'       => 1,
		'header'     => 1,
		'footer'     => 1,
		'dark'       => 1,
		'events'     => 1,
		'blog'       => 1,
		'favicon'    => 1,
		'cta_band'   => 1,
		'cta_bar'    => 0,
		'stats'      => 1,
		'join_url'   => '/pricing-plan/',
		'join_label' => 'Join as a Therapist',
		'hero_image' => '',
	);
}

function htn_settings() {
	$saved = get_option( HTN_OPTION, array() );
	if ( ! is_array( $saved ) ) {
		$saved = array();
	}
	return wp_parse_args( $saved, htn_defaults() );
}

function htn_theme() {
	$s = htn_settings();
	return 'neon' === $s['theme'] ? 'neon' : 'natural';
}

function htn_is_natural() {
	return 'natural' === htn_theme();
}

function htn_is_listingpro() {
	return 'listingpro' === get_template();
}

/** Should the new look be shown for the current request? */
function htn_is_active() {
	if ( is_admin() || ! htn_is_listingpro() ) {
		return false;
	}
	$s = htn_settings();
	if ( 'live' === $s['mode'] ) {
		return true;
	}
	if ( 'preview' === $s['mode'] ) {
		if ( isset( $_GET['ht_preview'] ) && '1' === $_GET['ht_preview'] ) { // phpcs:ignore WordPress.Security.NonceVerification
			return true;
		}
		return is_user_logged_in() && current_user_can( 'manage_options' );
	}
	return false;
}

function htn_is_dashboard() {
	return is_page_template( 'template-dashboard.php' );
}

function htn_use_header() {
	$s = htn_settings();
	return htn_is_active() && ! empty( $s['header'] ) && ! htn_is_dashboard();
}

function htn_use_home() {
	$s = htn_settings();
	return htn_is_active() && ! empty( $s['home'] ) && is_front_page();
}

function htn_use_footer() {
	$s = htn_settings();
	if ( ! htn_is_active() || empty( $s['footer'] ) || htn_is_dashboard() ) {
		return false;
	}
	return ! htn_is_map_archive();
}

/** ListingPro drops its footer on half-map archive layouts; follow the same rule. */
function htn_is_map_archive() {
	if ( is_tax( array( 'location', 'listing-category', 'list-tags', 'features' ) ) || is_search() ) {
		$style = function_exists( 'lp_theme_option' ) ? (string) lp_theme_option( 'listing_style' ) : '';
		if ( isset( $_GET['list-style'] ) && '' !== $_GET['list-style'] ) { // phpcs:ignore WordPress.Security.NonceVerification
			$style = sanitize_text_field( wp_unslash( $_GET['list-style'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
		}
		return in_array( $style, array( '2', '3', '5', '6' ), true );
	}
	return false;
}

function htn_use_dark() {
	$s = htn_settings();
	return htn_is_active() && ! htn_is_natural() && ! empty( $s['dark'] ) && ! htn_is_dashboard();
}

function htn_url( $path ) {
	$path = (string) $path;
	return ( 0 === strpos( $path, '/' ) ) ? home_url( $path ) : $path;
}

function htn_join_url() {
	$s      = htn_settings();
	$target = htn_url( $s['join_url'] );
	if ( is_user_logged_in() || ! get_option( 'users_can_register' ) ) {
		return $target;
	}
	// Guests see the plans first; the pricing page has its own "Get started" (registration) buttons.
	$pricing = get_page_by_path( 'pricing-plan' );
	if ( $pricing && 'publish' === $pricing->post_status ) {
		return get_permalink( $pricing );
	}
	return add_query_arg( 'redirect_to', rawurlencode( $target ), wp_registration_url() );
}

function htn_login_url() {
	$dash = get_page_by_path( 'listing-author' );
	$to   = ( $dash && 'publish' === $dash->post_status ) ? get_permalink( $dash ) : home_url( '/' );
	return wp_login_url( $to );
}

function htn_search_url() {
	return add_query_arg(
		array(
			's'         => 'home',
			'post_type' => 'listing',
		),
		home_url( '/' )
	);
}

/* ------------------------------------------------------------------ *
 * Assets + body classes
 * ------------------------------------------------------------------ */

add_action( 'wp_enqueue_scripts', 'htn_enqueue', 9999 );
function htn_enqueue() {
	if ( ! htn_is_active() ) {
		return;
	}
	if ( htn_is_natural() ) {
		wp_enqueue_style( 'htn-fonts', 'https://fonts.googleapis.com/css2?family=Cabin:wght@400;500;600;700&family=Lora:ital,wght@0,400;0,500;0,600;1,400&display=swap', array(), null ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters
		wp_enqueue_style( 'htn-colors', HTN_URL . 'assets/css/colors.css', array(), HTN_VERSION );
		wp_enqueue_style( 'htn-skin', HTN_URL . 'assets/css/skin.css', array( 'htn-colors' ), HTN_VERSION );
		wp_enqueue_style( 'htn-neon', HTN_URL . 'assets/css/neon.css', array( 'htn-skin' ), HTN_VERSION );
		wp_enqueue_style( 'htn-natural', HTN_URL . 'assets/css/natural.css', array( 'htn-neon' ), HTN_VERSION );
		wp_enqueue_style( 'htn-natural-pages', HTN_URL . 'assets/css/natural-pages.css', array( 'htn-natural' ), HTN_VERSION );
		if ( is_singular( 'listing' ) ) {
			wp_enqueue_script( 'htn-listing', HTN_URL . 'assets/js/listing.js', array(), HTN_VERSION, true );
			wp_add_inline_script(
				'htn-listing',
				'window.htnListing=' . wp_json_encode(
					array(
						'loggedIn'    => is_user_logged_in(),
						'loginUrl'    => wp_login_url( get_permalink() . '#htn-booking' ),
						'registerUrl' => add_query_arg( 'redirect_to', rawurlencode( get_permalink() . '#htn-booking' ), wp_registration_url() ),
					)
				) . ';',
				'before'
			);
		}
		if ( htn_is_dashboard() ) {
			wp_enqueue_style( 'htn-dashboard', HTN_URL . 'assets/css/dashboard.css', array( 'htn-natural' ), HTN_VERSION );
			wp_enqueue_style( 'htn-natural-dashboard', HTN_URL . 'assets/css/natural-dashboard.css', array( 'htn-dashboard' ), HTN_VERSION );
			wp_enqueue_script( 'htn-dashboard', HTN_URL . 'assets/js/dashboard.js', array(), HTN_VERSION, true );
			wp_add_inline_script( 'htn-dashboard', 'document.body.setAttribute("data-htn-home",' . wp_json_encode( home_url( '/' ) ) . ');', 'before' );
		}
		wp_enqueue_script( 'htn-neon', HTN_URL . 'assets/js/neon.js', array(), HTN_VERSION, true );
		wp_enqueue_script( 'htn-preloader', HTN_URL . 'assets/js/preloader.js', array(), HTN_VERSION, false );
		return;
	}
	wp_enqueue_style( 'htn-fonts', 'https://fonts.googleapis.com/css2?family=Cabin:wght@400;500;600;700&family=Lora:wght@400;500;600&display=swap', array(), null ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters
	wp_enqueue_style( 'htn-colors', HTN_URL . 'assets/css/colors.css', array(), HTN_VERSION );
	$skin_deps = array( 'htn-colors' );
	if ( htn_use_dark() ) {
		wp_enqueue_style( 'htn-dark-auto', HTN_URL . 'assets/css/dark-auto.css', array( 'htn-colors' ), HTN_VERSION );
		$skin_deps[] = 'htn-dark-auto';
	}
	wp_enqueue_style( 'htn-skin', HTN_URL . 'assets/css/skin.css', $skin_deps, HTN_VERSION );
	if ( htn_use_dark() ) {
		wp_enqueue_style( 'htn-dark', HTN_URL . 'assets/css/dark.css', array( 'htn-skin' ), HTN_VERSION );
		wp_enqueue_style( 'htn-pages', HTN_URL . 'assets/css/pages.css', array( 'htn-dark' ), HTN_VERSION );
	}
	wp_enqueue_style( 'htn-neon', HTN_URL . 'assets/css/neon.css', array( 'htn-skin' ), HTN_VERSION );
	if ( htn_is_dashboard() ) {
		wp_enqueue_style( 'htn-dashboard', HTN_URL . 'assets/css/dashboard.css', array( 'htn-neon' ), HTN_VERSION );
		wp_enqueue_script( 'htn-dashboard', HTN_URL . 'assets/js/dashboard.js', array(), HTN_VERSION, true );
		wp_add_inline_script( 'htn-dashboard', 'document.body.setAttribute("data-htn-home",' . wp_json_encode( home_url( '/' ) ) . ');', 'before' );
	}
	wp_enqueue_script( 'htn-neon', HTN_URL . 'assets/js/neon.js', array(), HTN_VERSION, true );
	wp_enqueue_script( 'htn-preloader', HTN_URL . 'assets/js/preloader.js', array(), HTN_VERSION, false );
}

add_filter( 'body_class', 'htn_body_class' );
function htn_body_class( $classes ) {
	if ( htn_is_active() ) {
		$classes[] = 'htn';
		$classes[] = htn_is_natural() ? 'htn-natural' : 'htn-neon';
		if ( htn_use_header() ) {
			$classes[] = 'htn-has-header';
		}
		if ( htn_use_home() ) {
			$classes[] = 'htn-home';
		}
		if ( htn_use_footer() ) {
			$classes[] = 'htn-has-footer';
		}
		if ( htn_use_dark() ) {
			$classes[] = 'htn-dark';
		}
		if ( ! empty( $GLOBALS['htn_ev_template'] ) ) {
			$classes[] = 'htn-evtpl';
		}
	}
	return $classes;
}

/* ------------------------------------------------------------------ *
 * Logo + icons (inline SVG)
 * ------------------------------------------------------------------ */

function htn_lotus_svg( $size = 56 ) {
	$id = 'htn-lg-' . wp_rand( 1000, 9999 );
	return '<svg class="htn-lotus" width="' . (int) $size . '" height="' . (int) round( $size * 0.72 ) . '" viewBox="0 0 100 72" fill="none" aria-hidden="true" focusable="false">'
		. '<defs><linearGradient id="' . $id . '" x1="0" y1="0" x2="100" y2="72" gradientUnits="userSpaceOnUse"><stop stop-color="#ff5cc4"/><stop offset="1" stop-color="#e21a93"/></linearGradient></defs>'
		. '<g stroke="url(#' . $id . ')" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round">'
		. '<path d="M50 4c-9 10-13 22-13 32 0 11 5 20 13 27 8-7 13-16 13-27 0-10-4-22-13-32z"/>'
		. '<path d="M38 24c-8-5-16-7-22-7-1 13 3 25 11 33 6 6 14 10 23 13"/>'
		. '<path d="M62 24c8-5 16-7 22-7 1 13-3 25-11 33-6 6-14 10-23 13"/>'
		. '<path d="M19 38c-6-1-11 0-16 2 4 10 12 17 22 21 8 3 17 3 25 2"/>'
		. '<path d="M81 38c6-1 11 0 16 2-4 10-12 17-22 21-8 3-17 3-25 2"/>'
		. '<path d="M30 69c13 2 27 2 40 0"/>'
		. '</g></svg>';
}

function htn_natural_lotus_svg( $size = 64 ) {
	$id = 'htn-nl-' . wp_rand( 1000, 9999 );
	return '<svg class="htn-lotus htn-lotus--natural" width="' . (int) $size . '" height="' . (int) round( $size * 0.78 ) . '" viewBox="0 0 100 78" fill="none" aria-hidden="true" focusable="false">'
		. '<defs><linearGradient id="' . $id . '" x1="20" y1="6" x2="80" y2="60" gradientUnits="userSpaceOnUse"><stop stop-color="#e2b45a"/><stop offset="1" stop-color="#b8862c"/></linearGradient></defs>'
		. '<g stroke="url(#' . $id . ')" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round">'
		. '<path d="M50 6c-8 9-12 19-12 29 0 10 5 18 12 24 7-6 12-14 12-24 0-10-4-20-12-29z"/>'
		. '<path d="M39 25c-7-4-14-6-20-6 0 12 4 22 11 29 5 5 12 9 20 11"/>'
		. '<path d="M61 25c7-4 14-6 20-6 0 12-4 22-11 29-5 5-12 9-20 11"/>'
		. '<path d="M22 40c-6-1-11 0-16 2 4 9 11 15 20 19 7 3 15 3 24 2"/>'
		. '<path d="M78 40c6-1 11 0 16 2-4 9-11 15-20 19-7 3-15 3-24 2"/>'
		. '</g>'
		. '<path d="M30 68c6 6 14 8 20 8s14-2 20-8c-6-4-14-6-20-6s-14 2-20 6z" fill="#3f7a3a"/>'
		. '<path d="M30 68c12 2 28 2 40 0" stroke="#2f5f2c" stroke-width="1.6" stroke-linecap="round"/>'
		. '</svg>';
}

function htn_natural_logo() {
	return '<a class="htn-logo htn-logo--natural" href="' . esc_url( home_url( '/' ) ) . '" aria-label="' . esc_attr( get_bloginfo( 'name' ) ) . '">'
		. htn_natural_lotus_svg( 64 )
		. '<span class="htn-logo__text"><span class="htn-logo__name">Holistic Therapists<br>Ireland</span><i class="htn-logo__rule"></i></span>'
		. '</a>';
}

function htn_logo() {
	return '<a class="htn-logo" href="' . esc_url( home_url( '/' ) ) . '" aria-label="' . esc_attr( get_bloginfo( 'name' ) ) . '">'
		. htn_lotus_svg( 78 )
		. '<span class="htn-logo__text"><span class="htn-logo__name">Holistic Therapists</span><span class="htn-logo__sub"><i></i>Ireland<i></i></span></span>'
		. '</a>';
}

function htn_icon( $name ) {
	$paths = array(
		'search' => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.6-3.6"/>',
		'pin'    => '<path d="M12 21s-7-6.2-7-11.5a7 7 0 0 1 14 0C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/>',
		'shield' => '<path d="M12 3 4.5 6v5.5c0 4.6 3.1 8.2 7.5 9.5 4.4-1.300 7.5-4.900 7.500-9.500V6L12 3z"/><path d="m8.800 12 2.300 2.300 4.200-4.500"/>',
		'leaf'   => '<path d="M5 19c0-8 5-13.500 15-14-.5 10-6 15-14 15"/><path d="M5 19c2.500-5 6-8 10.500-10"/><path d="M3 21l2-2"/>',
		'heart'  => '<path d="M12 20.500S3.500 15.300 3.500 9.300A4.600 4.600 0 0 1 12 6.800a4.600 4.600 0 0 1 8.500 2.500c0 6-8.500 11.200-8.500 11.200z"/>',
		'users'  => '<circle cx="9" cy="8" r="3.300"/><path d="M2.800 19.500c.4-3.400 3-5.500 6.200-5.500s5.800 2.100 6.200 5.500z"/><circle cx="17.200" cy="8.800" r="2.600"/><path d="M17.500 14c2.300.2 3.900 1.900 4.200 4.500h-3"/>',
		'spark'  => '<path d="M12 3c.6 4.800 2.200 7.400 9 9-6.800 1.600-8.400 4.200-9 9-.6-4.800-2.200-7.400-9-9 6.800-1.600 8.400-4.200 9-9z"/>',
		'user'   => '<circle cx="12" cy="8.500" r="3.500"/><path d="M5 20c.5-3.800 3.300-6 7-6s6.500 2.200 7 6"/>',
		'arrow'  => '<path d="M5 12h14"/><path d="m13 6 6 6-6 6"/>',
		'chev'   => '<path d="m6 9 6 6 6-6"/>',
		'menu'   => '<path d="M4 7h16M4 12h16M4 17h16"/>',
		'close'  => '<path d="m6 6 12 12M18 6 6 18"/>',
		'calendar' => '<rect x="3.5" y="5" width="17" height="15.5" rx="2.5"/><path d="M3.5 10h17M8 3v4M16 3v4"/>',
		'leaf2'    => '<path d="M4 20c0-9 5-14 16-15-.5 10-6 15-16 15z"/><path d="M4 20c3-5 7-8 11-10"/>',
		'lotus'    => '<path d="M12 3.5c-2.5 2.6-3.6 5.4-3.6 8 0 2.8 1.4 5 3.6 6.6 2.2-1.6 3.6-3.8 3.6-6.6 0-2.6-1.1-5.4-3.6-8z"/><path d="M8.8 9.2C6.6 8 4.6 7.6 3 7.6c0 3.4 1.2 6.4 3.2 8.3 1.6 1.5 3.6 2.4 6 3"/><path d="M15.2 9.2c2.2-1.2 4.2-1.6 5.8-1.6 0 3.4-1.2 6.4-3.2 8.3-1.6 1.5-3.6 2.4-6 3"/>',
		'stones'   => '<ellipse cx="12" cy="18" rx="8" ry="2.6"/><ellipse cx="12" cy="13" rx="6" ry="2.3"/><ellipse cx="12" cy="8.5" rx="4" ry="1.9"/>',
		'infinity' => '<path d="M8 12c0-2.2 1.5-3.5 3-3.5 2.2 0 3 2.5 4 3.5 1 1 1.8 2 3 2 1.8 0 3-1.5 3-3.5S19.8 7 18 7c-1.2 0-2 1-3 2-1 1-1.8 3.5-4 3.5-1.5 0-3-1.3-3-3.5z"/>',
		'compass'  => '<circle cx="12" cy="12" r="8.5"/><path d="m15.5 8.5-2 5-5 2 2-5z"/>',
		'yoga'     => '<circle cx="12" cy="5" r="2"/><path d="M12 8v5m0 0-5 4m5-4 5 4M5 13h14"/>',
		'mountain' => '<path d="m3 18 6-9 4 6 2-3 6 6z"/><path d="M3 18h18"/>',
		'grid'     => '<circle cx="6" cy="6" r="1.3"/><circle cx="12" cy="6" r="1.3"/><circle cx="18" cy="6" r="1.3"/><circle cx="6" cy="12" r="1.3"/><circle cx="12" cy="12" r="1.3"/><circle cx="18" cy="12" r="1.3"/><circle cx="6" cy="18" r="1.3"/><circle cx="12" cy="18" r="1.3"/><circle cx="18" cy="18" r="1.3"/>',
		'hands'    => '<path d="M7 11V6.5a1.5 1.5 0 0 1 3 0V11m0-2V5a1.5 1.5 0 0 1 3 0v4m0-1.5V6a1.5 1.5 0 0 1 3 0v7a6 6 0 0 1-6 6h-.5a5.5 5.5 0 0 1-5.5-5.5V12a1.5 1.5 0 0 1 3 0"/>',
		'arrowl'   => '<path d="M19 12H5"/><path d="m11 6-6 6 6 6"/>',
		'chevl'    => '<path d="m15 6-6 6 6 6"/>',
		'chevr'    => '<path d="m9 6 6 6-6 6"/>',
		'heart2'   => '<path d="M12 20.5S3.5 15.3 3.5 9.3A4.6 4.6 0 0 1 12 6.8a4.6 4.6 0 0 1 8.5 2.5c0 6-8.5 11.2-8.5 11.2z"/>',
	);
	if ( ! isset( $paths[ $name ] ) ) {
		return '';
	}
	return '<svg class="htn-ico htn-ico--' . esc_attr( $name ) . '" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $paths[ $name ] . '</svg>';
}

/* ------------------------------------------------------------------ *
 * Site icon (favicon)
 * ------------------------------------------------------------------ */

function htn_use_favicon() {
	$s = htn_settings();
	return ! empty( $s['favicon'] ) && 'off' !== $s['mode'];
}

function htn_icon_file( $size ) {
	$size = (int) $size;
	$dir  = htn_is_natural() ? 'assets/img/natural/icon-' : 'assets/img/icon-';
	foreach ( array( 32, 180, 192, 270, 512 ) as $available ) {
		if ( $size <= $available ) {
			return HTN_URL . $dir . $available . '.png?v=' . HTN_VERSION;
		}
	}
	return HTN_URL . $dir . '512.png?v=' . HTN_VERSION;
}

add_filter( 'get_site_icon_url', 'htn_site_icon_url', 20, 2 );
function htn_site_icon_url( $url, $size ) {
	return htn_use_favicon() ? htn_icon_file( $size ) : $url;
}

// Print the icon tags ourselves when no site icon is set in WordPress.
add_action( 'wp_head', 'htn_favicon_tags', 99 );
add_action( 'admin_head', 'htn_favicon_tags', 99 );
add_action( 'login_head', 'htn_favicon_tags', 99 );
function htn_favicon_tags() {
	if ( ! htn_use_favicon() || get_option( 'site_icon' ) ) {
		return;
	}
	echo '<link rel="icon" href="' . esc_url( htn_icon_file( 32 ) ) . '" sizes="32x32">' . "\n";
	echo '<link rel="icon" href="' . esc_url( htn_icon_file( 192 ) ) . '" sizes="192x192">' . "\n";
	echo '<link rel="apple-touch-icon" href="' . esc_url( htn_icon_file( 180 ) ) . '">' . "\n";
}

/* ------------------------------------------------------------------ *
 * Header
 * ------------------------------------------------------------------ */

add_action( 'after_setup_theme', 'htn_register_menu', 20 );
function htn_register_menu() {
	register_nav_menu( 'htn_header', 'HT Neon – menu w nagłówku' );
}

/** Top-level listing categories with listings, most used first. */
function htn_top_categories( $limit = 8 ) {
	$terms = get_terms(
		array(
			'taxonomy'   => 'listing-category',
			'hide_empty' => true,
			'orderby'    => 'count',
			'order'      => 'DESC',
			'number'     => 40,
		)
	);
	if ( is_wp_error( $terms ) || empty( $terms ) ) {
		return array();
	}
	// Skip the generic umbrella category so the dropdown lists actual therapies.
	$out = array();
	foreach ( $terms as $t ) {
		if ( 'therapist' === $t->slug ) {
			continue;
		}
		$out[] = $t;
		if ( count( $out ) >= $limit ) {
			break;
		}
	}
	return $out;
}

function htn_default_nav() {
	$html  = '<ul class="htn-nav__list">';
	$html .= '<li class="' . ( is_front_page() ? 'current-menu-item' : '' ) . '"><a href="' . esc_url( home_url( '/' ) ) . '">Home</a></li>';
	$html .= '<li><a href="' . esc_url( htn_search_url() ) . '">Find a Therapist</a></li>';

	$cats = htn_top_categories( 10 );
	if ( $cats ) {
		$html .= '<li class="menu-item-has-children"><a href="' . esc_url( htn_search_url() ) . '">Categories</a><ul class="sub-menu">';
		foreach ( $cats as $t ) {
			$link = get_term_link( $t );
			if ( is_wp_error( $link ) ) {
				continue;
			}
			$html .= '<li><a href="' . esc_url( $link ) . '">' . esc_html( $t->name ) . '</a></li>';
		}
		$html .= '</ul></li>';
	}

	foreach ( array( 'events' => 'Events' ) as $slug => $label ) {
		$p = get_page_by_path( $slug );
		if ( $p && 'publish' === $p->post_status ) {
			$html .= '<li class="' . ( is_page( $p->ID ) ? 'current-menu-item' : '' ) . '"><a href="' . esc_url( get_permalink( $p ) ) . '">' . esc_html( $label ) . '</a></li>';
		}
	}
	$blog = (int) get_option( 'page_for_posts' );
	if ( $blog ) {
		$html .= '<li class="' . ( is_home() ? 'current-menu-item' : '' ) . '"><a href="' . esc_url( get_permalink( $blog ) ) . '">Blog</a></li>';
	}
	foreach ( array( 'about' => 'About', 'contact' => 'Contact' ) as $slug => $label ) {
		$p = get_page_by_path( $slug );
		if ( $p && 'publish' === $p->post_status ) {
			$html .= '<li class="' . ( is_page( $p->ID ) ? 'current-menu-item' : '' ) . '"><a href="' . esc_url( get_permalink( $p ) ) . '">' . esc_html( $label ) . '</a></li>';
		}
	}
	$html .= '</ul>';
	return $html;
}

/*
 * The header is placed right after the opening <body> tag by filtering the page output.
 * The wp_body_open hook is not used: on this site it runs at the end of the page.
 */
function htn_natural_nav() {
	$find   = htn_search_url();
	$events = get_page_by_path( 'events' );
	$blog   = (int) get_option( 'page_for_posts' );
	$html   = '<ul class="htn-nav__list">';
	$html  .= '<li class="menu-item-has-children"><a href="' . esc_url( $find ) . '">Find a Therapist</a><ul class="sub-menu">';
	foreach ( htn_top_categories( 10 ) as $t ) {
		$link = get_term_link( $t );
		if ( ! is_wp_error( $link ) ) {
			$html .= '<li><a href="' . esc_url( $link ) . '">' . esc_html( $t->name ) . '</a></li>';
		}
	}
	$html .= '</ul></li>';
	if ( $events && 'publish' === $events->post_status ) {
		$html .= '<li class="menu-item-has-children ' . ( is_page( $events->ID ) ? 'current-menu-item' : '' ) . '"><a href="' . esc_url( get_permalink( $events ) ) . '">Events</a><ul class="sub-menu"><li><a href="' . esc_url( get_permalink( $events ) ) . '">Upcoming events</a></li><li><a href="' . esc_url( htn_join_url() ) . '">List your event</a></li></ul></li>';
	}
	$html .= '<li class="menu-item-has-children"><a href="' . esc_url( htn_join_url() ) . '">For Practitioners</a><ul class="sub-menu"><li><a href="' . esc_url( home_url( '/pricing-plan/' ) ) . '">Pricing &amp; plans</a></li><li><a href="' . esc_url( htn_join_url() ) . '">List your service</a></li><li><a href="' . esc_url( is_user_logged_in() ? home_url( '/submit-listing/' ) : home_url( '/pricing-plan/' ) ) . '">Add a listing</a></li><li><a href="' . esc_url( home_url( '/submit-your-articles/' ) ) . '">Submit an article</a></li></ul></li>';
	$res = '';
	if ( $blog ) {
		$res .= '<li><a href="' . esc_url( get_permalink( $blog ) ) . '">Blog</a></li>';
	}
	$nl = get_page_by_path( 'newsletter-signup' );
	if ( $nl && 'publish' === $nl->post_status ) {
		$res .= '<li><a href="' . esc_url( get_permalink( $nl ) ) . '">Newsletter</a></li>';
	}
	if ( $res ) {
		$html .= '<li class="menu-item-has-children ' . ( is_home() ? 'current-menu-item' : '' ) . '"><a href="' . esc_url( $blog ? get_permalink( $blog ) : home_url( '/' ) ) . '">Resources</a><ul class="sub-menu">' . $res . '</ul></li>';
	}
	$html .= '<li class="htn-nav__shop"><a href="https://www.duolife.ie/" target="_blank" rel="noopener sponsored">Shop</a></li>';
	foreach ( array( 'about' => 'About', 'contact' => 'Contact' ) as $slug => $label ) {
		$p = get_page_by_path( $slug );
		if ( $p && 'publish' === $p->post_status ) {
			$html .= '<li class="' . ( is_page( $p->ID ) ? 'current-menu-item' : '' ) . '"><a href="' . esc_url( get_permalink( $p ) ) . '">' . esc_html( $label ) . '</a></li>';
		}
	}
	return $html . '</ul>';
}

add_action( 'template_redirect', 'htn_start_buffer', 0 );

/* Single listing on phones: use the (responsive) desktop template instead of ListingPro's stripped "app view",
   so bookings, lead form, gallery and reviews are all there and get the Natural styling. */
function htn_listing_desktop_template_on_mobile() {
	if ( htn_is_active() && is_singular( 'listing' ) ) {
		add_filter( 'wp_is_mobile', '__return_false', 99 );
	}
}
add_action( 'template_redirect', 'htn_listing_desktop_template_on_mobile', 1 );

function htn_start_buffer() {
	if ( is_singular( 'listing' ) ) {
		$GLOBALS['htn_listing_id'] = get_queried_object_id();
	}
	if ( htn_use_header() && ! is_feed() && ! is_robots() ) {
		ob_start( 'htn_inject_header' );
	}
}

add_action( 'wp_head', 'htn_prepare_listing_schema', 2 );
function htn_prepare_listing_schema() {
	if ( ! htn_is_active() || ! is_singular( 'listing' ) ) {
		return;
	}
	$id  = get_the_ID();
	$get = function ( $key ) use ( $id ) {
		$v = function_exists( 'listing_get_metabox_by_ID' ) ? listing_get_metabox_by_ID( $key, $id ) : '';
		return is_string( $v ) ? trim( wp_strip_all_tags( $v ) ) : $v;
	};
	$desc = has_excerpt( $id ) ? get_the_excerpt( $id ) : wp_trim_words( wp_strip_all_tags( strip_shortcodes( get_post_field( 'post_content', $id ) ) ), 40, '…' );
	$data = array(
		'@context'    => 'https://schema.org',
		'@type'       => 'LocalBusiness',
		'@id'         => get_permalink( $id ) . '#business',
		'name'        => html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' ),
		'url'         => get_permalink( $id ),
		'description' => html_entity_decode( $desc, ENT_QUOTES, 'UTF-8' ),
	);
	$img = get_the_post_thumbnail_url( $id, 'large' );
	if ( ! $img && ! empty( $GLOBALS['htn_listing_logo'] ) && 0 !== strpos( $GLOBALS['htn_listing_logo'], 'data:' ) ) {
		$img = $GLOBALS['htn_listing_logo'];
	}
	if ( $img ) {
		$data['image'] = $img;
	}
	$address = $get( 'gAddress' );
	if ( ! empty( $address ) && is_string( $address ) ) {
		$data['address'] = array(
			'@type'         => 'PostalAddress',
			'streetAddress' => $address,
		);
	}
	$lat = $get( 'latitude' );
	$lng = $get( 'longitude' );
	if ( is_numeric( $lat ) && is_numeric( $lng ) && ( 0.0 !== (float) $lat || 0.0 !== (float) $lng ) ) {
		$data['geo'] = array(
			'@type'     => 'GeoCoordinates',
			'latitude'  => (float) $lat,
			'longitude' => (float) $lng,
		);
	}
	$phone = $get( 'phone' );
	if ( ! empty( $phone ) && is_string( $phone ) ) {
		$data['telephone'] = $phone;
	}
	$site = $get( 'website' );
	if ( ! empty( $site ) && is_string( $site ) && filter_var( $site, FILTER_VALIDATE_URL ) ) {
		$data['sameAs'] = array( $site );
	}
	$locs = get_the_terms( $id, 'location' );
	if ( $locs && ! is_wp_error( $locs ) ) {
		$data['areaServed'] = wp_list_pluck( $locs, 'name' );
	}
	$GLOBALS['htn_listing_schema'] = wp_json_encode( $data, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG );
}

add_action( 'wp_head', 'htn_prepare_header', 1 );
function htn_prepare_header() {
	if ( ! htn_use_header() ) {
		return;
	}
	ob_start();
	htn_render_header();
	$GLOBALS['htn_header_html'] = ob_get_clean();
	if ( is_singular( 'listing' ) && htn_is_natural() ) {
		$logo = function_exists( 'listing_get_metabox_by_ID' ) ? listing_get_metabox_by_ID( 'business_logo', get_the_ID() ) : '';
		if ( is_numeric( $logo ) ) {
			$logo = wp_get_attachment_image_url( (int) $logo, 'thumbnail' );
		}
		if ( empty( $logo ) ) {
			// No logo uploaded: an initials monogram instead of ListingPro's demo stock photo.
			$logo = htn_listing_monogram_uri( get_the_title( get_the_ID() ) );
		}
		if ( ! empty( $logo ) ) {
			$GLOBALS['htn_listing_logo'] = $logo;
		}
	}
}

function htn_inject_header( $html ) {
	// Unclaimed listings without their own logo get ListingPro's demo stock photo (claim1.png). Swap it for a monogram.
	if ( ! empty( $GLOBALS['htn_listing_id'] ) && false !== strpos( $html, 'images/claim1.png' ) ) {
		$ttl  = get_the_title( (int) $GLOBALS['htn_listing_id'] );
		$img  = '<img src="' . htn_listing_monogram_uri( $ttl ) . '" alt="' . esc_attr( wp_strip_all_tags( $ttl ) ) . '" class="htn-monogram">';
		$html = preg_replace_callback( '#<div class="lp-listing-logo">\s*<img[^>]*images/claim1\.png[^>]*>#', function () use ( $img ) {
			return '<div class="lp-listing-logo">' . $img;
		}, $html );
	}
	if ( ! empty( $GLOBALS['htn_listing_logo'] ) && false === strpos( $html, 'lp-listing-logo' ) ) {
		$logo_html = '<div class="lp-listing-title htn-listing-logo"><div class="lp-listing-logo"><img src="' . ( 0 === strpos( $GLOBALS['htn_listing_logo'], 'data:image/' ) ? esc_attr( $GLOBALS['htn_listing_logo'] ) . '" class="htn-monogram' : esc_url( $GLOBALS['htn_listing_logo'] ) ) . '" alt="' . esc_attr( wp_strip_all_tags( get_the_title( (int) ( $GLOBALS['htn_listing_id'] ?? get_queried_object_id() ) ) ) ) . '"></div></div>';
		$html      = preg_replace( '/(<div class="post-meta-left-box[^"]*">)(.*?)(<h1)/s', '$1$2' . str_replace( '$', '\$', $logo_html ) . '$3', $html, 1 );
	}
	// Listings: a visible share bar under the description (ListingPro keeps its share menu in a small dropdown).
	if ( is_singular( 'listing' ) && false === strpos( $html, 'htn-share--listing' ) ) {
		$anchor = strpos( $html, '<div id="submitreview"' );
		if ( false === $anchor ) {
			$anchor = strpos( $html, '<div class="review-form"' );
		}
		if ( false !== $anchor ) {
			$lid  = get_queried_object_id();
			$html = substr_replace( $html, htn_share_bar( get_permalink( $lid ), get_the_title( $lid ), 'Share this practitioner', 'htn-share--listing' ), $anchor, 0 );
		}
	}

	// Footer social icons with no address (href="#"): Instagram, YouTube/Twitter, Tumblr.
	if ( false !== strpos( $html, 'icons8-' ) ) {
		$clean = preg_replace( '#<li>\s*<a href="\#"[^>]*>\s*<img class="icon icons8-[a-z0-9_-]+"[^>]*>\s*</a>\s*</li>#i', '', $html );
		if ( null !== $clean ) {
			$html = $clean;
		}
	}
	// Leftover Wix "Widget Didn't Load" snippets pasted into listing descriptions.
	if ( false !== strpos( $html, 'Widget Didn' ) ) {
		$html = preg_replace( '/(<p[^>]*>\s*)?Widget Didn(?:\'|&#8217;|’)t Load.*?Refresh this page\s*(<\/a>)?(\s*<\/p>)?/su', '', $html );
	}
	// SEO: the home page keeps one H1 (our hero title); H1s printed by the theme or widgets (e.g. "Explore Your city") become H2.
	if ( ! empty( $GLOBALS['htn_home_template'] ) ) {
		$demoted = preg_replace_callback(
			'/<h1\b([^>]*)>(.*?)<\/h1>/is',
			function ( $m ) {
				if ( false !== strpos( $m[1], 'htn-nhero__title' ) || false !== strpos( $m[1], 'htn-hero__title' ) || false !== strpos( $m[1], 'htn-h1-keep' ) ) {
					return $m[0];
				}
				return '<h2' . $m[1] . '>' . $m[2] . '</h2>';
			},
			$html
		);
		if ( null !== $demoted ) {
			$html = $demoted;
		}
	}
	// Pricing page: intro header before the Elementor content, social-media perk per plan, featured plan.
	if ( ! empty( $GLOBALS['htn_pricing'] ) && false === strpos( $html, 'htn-price-hero' ) && preg_match( '/<div[^>]*data-elementor-type="wp-page"/', $html, $pm, PREG_OFFSET_CAPTURE ) ) {
		$html = substr_replace( $html, htn_pricing_intro_html(), $pm[0][1], 0 );
	}
	if ( ! empty( $GLOBALS['htn_pricing'] ) && ! is_user_logged_in() && false === strpos( $html, 'price-view-default' ) && null !== ( $fp = htn_footer_pos( $html ) ) ) {
		$block = ( false === strpos( $html, 'htn-price-hero' ) ? htn_pricing_intro_html() : '' ) . htn_guest_plans_html();
		$html  = substr_replace( $html, $block, $fp, 0 );
	}
	if ( ! empty( $GLOBALS['htn_pricing'] ) && false !== strpos( $html, 'price-view-default' ) && false === strpos( $html, 'htn-perk' ) ) {
		$html = htn_pricing_cards( $html );
	}
	if ( ! empty( $GLOBALS['htn_pricing'] ) && false === strpos( $html, 'htn-pricing-js' ) ) {
		$html = str_ireplace( '</body>', htn_pricing_js() . '</body>', $html );
	}
	$html = apply_filters( 'htn_page_html', $html );
	// SEO: LocalBusiness schema on single listings, only when nothing else (e.g. Rank Math) printed JSON-LD.
	if ( ! empty( $GLOBALS['htn_listing_schema'] ) && false === stripos( $html, 'application/ld+json' ) ) {
		$script = '<script type="application/ld+json" class="htn-schema">' . $GLOBALS['htn_listing_schema'] . '</script>' . "\n";
		$pos    = stripos( $html, '</head>' );
		if ( false !== $pos ) {
			$html = substr_replace( $html, $script, $pos, 0 );
		}
	}
	if ( empty( $GLOBALS['htn_header_html'] ) || false !== strpos( $html, 'id="htn-header"' ) ) {
		return $html;
	}
	$header = $GLOBALS['htn_header_html'];
	$out    = preg_replace_callback(
		'/<body\b[^>]*>/i',
		function ( $m ) use ( $header ) {
			return $m[0] . "\n" . $header;
		},
		$html,
		1
	);
	return null === $out ? $html : $out;
}

function htn_render_header() {
	$s = htn_settings();
	?>
	<div class="htn-header<?php echo htn_is_natural() ? ' htn-header--natural' : ''; ?>" id="htn-header" role="banner">
		<div class="htn-header__inner">
			<?php echo htn_is_natural() ? htn_natural_logo() : htn_logo(); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<button type="button" class="htn-burger" id="htn-burger" aria-expanded="false" aria-controls="htn-nav" aria-label="Menu">
				<?php echo htn_icon( 'menu' ) . htn_icon( 'close' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			</button>
			<nav class="htn-nav" id="htn-nav" aria-label="Main">
				<?php
				if ( has_nav_menu( 'htn_header' ) ) {
					wp_nav_menu(
						array(
							'theme_location' => 'htn_header',
							'container'      => false,
							'menu_class'     => 'htn-nav__list',
							'depth'          => 2,
							'fallback_cb'    => false,
						)
					);
				} else {
					echo htn_is_natural() ? htn_natural_nav() : htn_default_nav(); // phpcs:ignore WordPress.Security.EscapeOutput
				}
				?>
				<div class="htn-actions">
					<?php if ( is_user_logged_in() ) : ?>
						<?php $dash = get_page_by_path( 'listing-author' ); ?>
						<?php if ( $dash ) : ?>
							<a class="htn-btn htn-btn--ghost" href="<?php echo esc_url( get_permalink( $dash ) ); ?>"><?php echo htn_icon( 'user' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> Dashboard</a>
						<?php endif; ?>
						<a class="htn-btn htn-btn--pink" href="<?php echo esc_url( home_url( '/submit-listing/' ) ); ?>">Add a Listing</a>
					<?php else : ?>
						<a class="htn-btn htn-btn--ghost htn-login" href="<?php echo esc_url( htn_login_url() ); ?>"><?php echo htn_icon( 'user' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> Log In</a>
						<a class="htn-btn htn-btn--pink" href="<?php echo esc_url( htn_join_url() ); ?>"><?php echo esc_html( htn_is_natural() && 'Join as a Therapist' === $s['join_label'] ? 'List Your Service' : $s['join_label'] ); ?></a>
					<?php endif; ?>
				</div>
			</nav>
		</div>
	</div>
	<?php
}

/* ------------------------------------------------------------------ *
 * Home page template
 * ------------------------------------------------------------------ */

add_filter( 'template_include', 'htn_template_include', 999 );
function htn_template_include( $template ) {
	if ( htn_use_home() ) {
		$file = HTN_PATH . ( htn_is_natural() ? 'templates/home-natural.php' : 'templates/home.php' );
		if ( file_exists( $file ) ) {
			$GLOBALS['htn_home_template'] = true;
			return $file;
		}
	}
	// Single blog post: our own article layout (Natural style only).
	$bs = htn_settings();
	if ( htn_is_active() && htn_is_natural() && ! empty( $bs['blog'] ) && is_singular( 'post' ) ) {
		$file = HTN_PATH . 'templates/post-natural.php';
		if ( file_exists( $file ) ) {
			$GLOBALS['htn_home_template'] = true; // keep a single H1 (ours) – also fixes posts that have an H1 in the content
			$GLOBALS['htn_ev_template']   = true; // hide the theme's page title band
			return $file;
		}
	}
	// Single event: our own page (Natural style only).
	if ( htn_use_event_template() ) {
		$file = HTN_PATH . 'templates/event-natural.php';
		if ( file_exists( $file ) ) {
			$GLOBALS['htn_home_template'] = true; // keep a single H1 (ours)
			$GLOBALS['htn_ev_template']   = true; // hide the theme's page title band
			return $file;
		}
	}
	// Events page: our own list instead of the ListingPro calendar (Natural style only).
	$s = htn_settings();
	if ( htn_is_active() && htn_is_natural() && ! empty( $s['events'] ) && is_page( 'events' ) ) {
		$file = HTN_PATH . 'templates/events-natural.php';
		if ( file_exists( $file ) ) {
			$GLOBALS['htn_home_template'] = true; // keep a single H1 (ours)
			$GLOBALS['htn_ev_template']   = true; // hide the theme's page title band
			return $file;
		}
	}
	return $template;
}

/** Category tiles for the home page: label, link and image. */
function htn_home_tiles() {
	$wanted = array(
		'massage'     => array( 'Massage', 'Therapy' ),
		'reiki'       => array( 'Reiki &', 'Energy Healing' ),
		'counselling' => array( 'Counselling', '& Mental Health' ),
		'yoga'        => array( 'Yoga &', 'Movement' ),
		'acupressure' => array( 'Acupressure', '& Bodywork' ),
		'naturopathy' => array( 'Naturopathy', '& Nutrition' ),
	);
	$tiles = array();
	foreach ( $wanted as $slug => $label ) {
		$term = get_term_by( 'slug', $slug, 'listing-category' );
		$link = '';
		if ( $term && ! is_wp_error( $term ) ) {
			$l = get_term_link( $term );
			if ( ! is_wp_error( $l ) ) {
				$link = $l;
			}
		}
		if ( ! $link ) {
			$link = add_query_arg( 'select', rawurlencode( $slug ), htn_search_url() );
		}
		$tiles[] = array(
			'label' => $label,
			'link'  => $link,
			'image' => HTN_URL . 'assets/img/cat-' . $slug . '.jpg',
		);
	}
	return apply_filters( 'htn_home_tiles', $tiles );
}

function htn_stats() {
	$counts   = wp_count_posts( 'listing' );
	$listings = isset( $counts->publish ) ? (int) $counts->publish : 0;
	$cats     = wp_count_terms(
		array(
			'taxonomy'   => 'listing-category',
			'hide_empty' => true,
		)
	);
	$cats = is_wp_error( $cats ) ? 0 : (int) $cats;
	return array(
		'listings'   => $listings,
		'categories' => $cats,
	);
}

/* ------------------------------------------------------------------ *
 * Login / registration page (wp-login.php) in the plugin's style
 * ------------------------------------------------------------------ */

function htn_login_styled() {
	$s = htn_settings();
	return 'off' !== $s['mode'];
}

function htn_login_assets() {
	if ( ! htn_login_styled() ) {
		return;
	}
	$natural = htn_is_natural();
	wp_enqueue_style( 'htn-fonts', $natural ? 'https://fonts.googleapis.com/css2?family=Cabin:wght@400;500;600;700&family=Lora:ital,wght@0,400;0,500;0,600;1,400&display=swap' : 'https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Playfair+Display:wght@500;600;700&display=swap', array(), null ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion
	wp_enqueue_style( 'htn-login', HTN_URL . 'assets/css/login.css', array(), HTN_VERSION );
	$hero = $natural ? HTN_URL . 'assets/img/natural/hero.jpg' : '';
	if ( $hero ) {
		wp_add_inline_style( 'htn-login', 'body.login{--htn-login-img:url(' . esc_url( $hero ) . ')}' );
	}
}
add_action( 'login_enqueue_scripts', 'htn_login_assets' );

function htn_login_body_class( $classes ) {
	if ( htn_login_styled() ) {
		$classes[] = 'htn-login';
		$classes[] = htn_is_natural() ? 'htn-natural' : 'htn-neon';
		$action    = isset( $_REQUEST['action'] ) ? sanitize_key( wp_unslash( $_REQUEST['action'] ) ) : 'login'; // phpcs:ignore WordPress.Security.NonceVerification
		$classes[] = 'htn-login--' . $action;
	}
	return $classes;
}
add_filter( 'login_body_class', 'htn_login_body_class' );

function htn_login_header_url() {
	return home_url( '/' );
}
add_filter( 'login_headerurl', 'htn_login_header_url' );

function htn_login_header_text() {
	return get_bloginfo( 'name' );
}
add_filter( 'login_headertext', 'htn_login_header_text' );

function htn_login_header_markup() {
	if ( ! htn_login_styled() ) {
		return;
	}
	$action = isset( $_REQUEST['action'] ) ? sanitize_key( wp_unslash( $_REQUEST['action'] ) ) : 'login'; // phpcs:ignore WordPress.Security.NonceVerification
	$titles = array(
		'login'        => array( 'Welcome back', 'Log in to manage your profile, listings and events.' ),
		'register'     => array( 'Create your free account', 'Join Ireland\'s holistic wellbeing directory. It takes a minute — then you can add your listing or event.' ),
		'lostpassword' => array( 'Forgot your password?', 'Enter your username or email and we\'ll send you a reset link.' ),
		'rp'           => array( 'Choose a new password', 'Pick something strong that only you know.' ),
		'resetpass'    => array( 'Choose a new password', 'Pick something strong that only you know.' ),
	);
	$t = isset( $titles[ $action ] ) ? $titles[ $action ] : $titles['login'];
	echo '<div class="htn-login__brand">' . ( htn_is_natural() ? htn_natural_logo() : htn_logo() ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
	echo '<div class="htn-login__intro"><h2>' . esc_html( $t[0] ) . '</h2><p>' . esc_html( $t[1] ) . '</p></div>';
	if ( 'register' === $action ) {
		echo '<ul class="htn-login__perks"><li>' . htn_icon( 'search' ) . ' Be found by clients searching by therapy and county</li><li>' . htn_icon( 'calendar' ) . ' Promote your workshops, circles and retreats</li><li>' . htn_icon( 'heart2' ) . ' A profile with photos, reviews and booking details</li></ul>'; // phpcs:ignore WordPress.Security.EscapeOutput
	}
}
add_action( 'login_header', 'htn_login_header_markup' );

function htn_login_footer_markup() {
	if ( ! htn_login_styled() ) {
		return;
	}
	$action = isset( $_REQUEST['action'] ) ? sanitize_key( wp_unslash( $_REQUEST['action'] ) ) : 'login'; // phpcs:ignore WordPress.Security.NonceVerification
	if ( 'login' === $action && get_option( 'users_can_register' ) ) {
		echo '<p class="htn-login__switch">New here? <a href="' . esc_url( htn_join_url() ) . '">Create a free account</a></p>';
	} elseif ( 'register' === $action ) {
		echo '<p class="htn-login__switch">Already have an account? <a href="' . esc_url( htn_login_url() ) . '">Log in</a></p>';
	}
}
add_action( 'login_footer', 'htn_login_footer_markup' );

/* After login, regular users go to their dashboard – never to wp-admin. */
function htn_user_dashboard_url() {
	$dash = get_page_by_path( 'listing-author' );
	return ( $dash && 'publish' === $dash->post_status ) ? get_permalink( $dash ) : home_url( '/' );
}

function htn_login_redirect( $redirect_to, $requested, $user ) {
	if ( ! $user || is_wp_error( $user ) || user_can( $user, 'manage_options' ) ) {
		return $redirect_to;
	}
	$to = $requested ? $requested : $redirect_to;
	if ( ! $to || false !== strpos( $to, 'wp-admin' ) || false !== strpos( $to, 'wp-login.php' ) ) {
		$to = htn_user_dashboard_url();
	}
	return $to;
}
add_filter( 'login_redirect', 'htn_login_redirect', 999, 3 );

function htn_block_wp_admin() {
	if ( wp_doing_ajax() || ! is_user_logged_in() || current_user_can( 'edit_pages' ) || current_user_can( 'manage_options' ) ) {
		return;
	}
	if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
		return;
	}
	$script = isset( $_SERVER['SCRIPT_NAME'] ) ? basename( sanitize_text_field( wp_unslash( $_SERVER['SCRIPT_NAME'] ) ) ) : '';
	if ( in_array( $script, array( 'admin-ajax.php', 'admin-post.php', 'async-upload.php', 'media-upload.php' ), true ) ) {
		return;
	}
	wp_safe_redirect( htn_user_dashboard_url() );
	exit;
}
add_action( 'admin_init', 'htn_block_wp_admin', 1 );
function htn_block_wp_admin_early() {
	if ( is_admin() ) {
		htn_block_wp_admin();
	}
}
add_action( 'init', 'htn_block_wp_admin_early', 0 );

function htn_hide_admin_bar( $show ) {
	if ( is_user_logged_in() && ! current_user_can( 'edit_posts' ) ) {
		return false;
	}
	return $show;
}
add_filter( 'show_admin_bar', 'htn_hide_admin_bar' );

/* Registration with a password: the new user is logged in straight away and sent to redirect_to. */
function htn_register_fields() {
	if ( ! htn_login_styled() ) {
		return;
	}
	?>
	<p class="htn-reg-pass">
		<label for="htn_pass1">Password<br><input type="password" name="htn_pass1" id="htn_pass1" class="input" size="20" autocomplete="new-password" required></label>
	</p>
	<p class="htn-reg-pass">
		<label for="htn_pass2">Confirm password<br><input type="password" name="htn_pass2" id="htn_pass2" class="input" size="20" autocomplete="new-password" required></label>
	</p>
	<p class="htn-reg-note">By creating an account you agree to our <a href="<?php echo esc_url( get_privacy_policy_url() ? get_privacy_policy_url() : home_url( '/privacy-policy/' ) ); ?>">privacy policy</a>.</p>
	<?php
}
add_action( 'register_form', 'htn_register_fields' );

function htn_register_validate( $errors ) {
	if ( ! htn_login_styled() ) {
		return $errors;
	}
	$p1 = isset( $_POST['htn_pass1'] ) ? (string) wp_unslash( $_POST['htn_pass1'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification,WordPress.Security.ValidatedSanitizedInput
	$p2 = isset( $_POST['htn_pass2'] ) ? (string) wp_unslash( $_POST['htn_pass2'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification,WordPress.Security.ValidatedSanitizedInput
	if ( '' === $p1 ) {
		$errors->add( 'htn_pass', '<strong>Error:</strong> Please choose a password.' );
	} elseif ( strlen( $p1 ) < 8 ) {
		$errors->add( 'htn_pass', '<strong>Error:</strong> The password must be at least 8 characters long.' );
	} elseif ( $p1 !== $p2 ) {
		$errors->add( 'htn_pass', '<strong>Error:</strong> The passwords do not match.' );
	}
	return $errors;
}
add_filter( 'registration_errors', 'htn_register_validate', 20 );

/* Security plugins replace registration errors with a generic "Invalid login details." – show the real reason instead. */
function htn_register_keep_errors( $errors ) {
	if ( is_wp_error( $errors ) && $errors->has_errors() ) {
		$GLOBALS['htn_reg_errors'] = $errors->get_error_messages();
	}
	return $errors;
}
add_filter( 'registration_errors', 'htn_register_keep_errors', PHP_INT_MAX );

function htn_register_show_errors( $message ) {
	$action = isset( $_REQUEST['action'] ) ? sanitize_key( wp_unslash( $_REQUEST['action'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	if ( in_array( $action, array( 'register', 'lostpassword', 'retrievepassword' ), true ) && ! empty( $GLOBALS['htn_reg_errors'] ) ) {
		return implode( '<br>', array_map( 'wp_kses_post', $GLOBALS['htn_reg_errors'] ) );
	}
	if ( in_array( $action, array( 'lostpassword', 'retrievepassword' ), true ) && isset( $GLOBALS['htn_mail_error'] ) ) {
		return '<strong>Error:</strong> The reset e-mail could not be sent (mail delivery problem on the site: ' . esc_html( $GLOBALS['htn_mail_error'] ) . '). Please contact us and we will reset it for you.';
	}
	return $message;
}
add_filter( 'lostpassword_errors', 'htn_register_keep_errors', PHP_INT_MAX );
add_filter( 'login_errors', 'htn_register_show_errors', PHP_INT_MAX );

/* Keep the real reason when the reset / confirmation e-mail cannot be sent. */
function htn_mail_failed( $error ) {
	$GLOBALS['htn_mail_error'] = is_wp_error( $error ) ? $error->get_error_message() : '';
}
add_action( 'wp_mail_failed', 'htn_mail_failed' );

function htn_register_done( $user_id ) {
	if ( ! htn_login_styled() || empty( $_POST['htn_pass1'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return;
	}
	$pass = (string) wp_unslash( $_POST['htn_pass1'] ); // phpcs:ignore WordPress.Security.NonceVerification,WordPress.Security.ValidatedSanitizedInput
	wp_set_password( $pass, $user_id );
	wp_set_current_user( $user_id );
	wp_set_auth_cookie( $user_id, true );
	$to = isset( $_REQUEST['redirect_to'] ) ? wp_unslash( $_REQUEST['redirect_to'] ) : htn_url( htn_settings()['join_url'] ); // phpcs:ignore WordPress.Security.NonceVerification,WordPress.Security.ValidatedSanitizedInput
	wp_safe_redirect( $to ? $to : home_url( '/' ) );
	exit;
}
add_action( 'user_register', 'htn_register_done', 99 );

/* ------------------------------------------------------------------ *
 * Upcoming events (ListingPro "events" post type)
 * ------------------------------------------------------------------ */

function htn_upcoming_events( $limit = 4 ) {
	if ( ! post_type_exists( 'events' ) ) {
		return array();
	}
	$since = strtotime( '-1 day' );
	$q     = new WP_Query(
		array(
			'post_type'           => 'events',
			'post_status'         => 'publish',
			'posts_per_page'      => (int) $limit,
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
			'meta_key'            => 'event-date', // phpcs:ignore WordPress.DB.SlowDBQuery
			'orderby'             => 'meta_value_num',
			'order'               => 'ASC',
			'meta_query'          => array( // phpcs:ignore WordPress.DB.SlowDBQuery
				'relation' => 'OR',
				array(
					'key'     => 'event-date',
					'value'   => $since,
					'compare' => '>',
					'type'    => 'NUMERIC',
				),
				array(
					'key'     => 'event-date-e',
					'value'   => $since,
					'compare' => '>',
					'type'    => 'NUMERIC',
				),
			),
		)
	);
	$out = array();
	foreach ( $q->posts as $p ) {
		$start = get_post_meta( $p->ID, 'event-date', true );
		$img   = get_the_post_thumbnail_url( $p->ID, 'medium_large' );
		if ( ! $img ) {
			$img = get_post_meta( $p->ID, 'event-img', true );
		}
		$out[] = array(
			'title' => get_the_title( $p ),
			'link'  => get_permalink( $p ),
			'date'  => is_numeric( $start ) ? (int) $start : 0,
			'time'  => (string) get_post_meta( $p->ID, 'event-time', true ),
			'loc'   => (string) get_post_meta( $p->ID, 'event-loc', true ),
			'img'   => is_string( $img ) ? $img : '',
		);
	}
	return $out;
}

/* ------------------------------------------------------------------ *
 * Single event: data, SEO title and Event schema
 * ------------------------------------------------------------------ */

function htn_event_data( $id ) {
	$tz    = new DateTimeZone( 'Europe/Dublin' );
	$meta  = get_post_meta( $id );
	$get   = function ( $key ) use ( $meta ) {
		return isset( $meta[ $key ][0] ) ? trim( (string) maybe_unserialize( $meta[ $key ][0] ) ) : '';
	};
	$mk    = function ( $ts, $time ) use ( $tz ) {
		if ( ! is_numeric( $ts ) || ! $ts ) {
			return null;
		}
		$d = new DateTime( gmdate( 'Y-m-d', (int) $ts ), $tz );
		if ( $time && false !== strtotime( $time ) ) {
			$t = new DateTime( $time, $tz );
			$d->setTime( (int) $t->format( 'G' ), (int) $t->format( 'i' ) );
		}
		return $d;
	};
	$time  = $get( 'event-time' );
	$etime = $get( 'event-time-e' );
	$start = $mk( $get( 'event-date' ), $time );
	$end   = $mk( $get( 'event-date-e' ), $etime );
	if ( ! $end && $start && $etime ) {
		$end = $mk( $get( 'event-date' ), $etime );
	}
	$place = $get( 'event-loc' );
	$place = is_numeric( $place ) ? '' : $place;

	/* Coordinates and a ticket / info link, whatever the importer called them. */
	$lat    = '';
	$lng    = '';
	$ticket = '';
	$links  = array();
	foreach ( $meta as $k => $v ) {
		$val = isset( $v[0] ) && is_string( $v[0] ) ? trim( $v[0] ) : '';
		if ( '' === $val ) {
			continue;
		}
		if ( '' === $lat && preg_match( '/(^|[-_])lat(itude)?$/i', $k ) && is_numeric( $val ) ) {
			$lat = $val;
		} elseif ( '' === $lng && preg_match( '/(^|[-_])(lng|lon|long|longitude)$/i', $k ) && is_numeric( $val ) ) {
			$lng = $val;
		} elseif ( preg_match( '#^https?://#i', $val ) && ! preg_match( '/\.(jpe?g|png|gif|webp|svg)(\?|$)/i', $val ) && preg_match( '/tic|ticket|link|url|website|source|info/i', $k ) && false === strpos( $val, wp_parse_url( home_url(), PHP_URL_HOST ) ) ) {
			$links[ preg_match( '/tic/i', $k ) ? 0 : count( $links ) + 1 ] = $val;
		}
	}
	if ( $links ) {
		ksort( $links );
		$ticket = reset( $links );
	}

	$img = get_the_post_thumbnail_url( $id, 'large' );
	if ( ! $img ) {
		$img = $get( 'event-img' );
	}
	$where = ( $lat && $lng ) ? $lat . ',' . $lng : $place;

	$time_label = '';
	if ( $start && $time ) {
		$time_label = strtolower( $start->format( 'g:i a' ) );
		if ( $end && $etime ) {
			$time_label .= ' – ' . strtolower( $end->format( 'g:i a' ) );
		}
	}

	$gcal = '';
	if ( $start ) {
		$utc = new DateTimeZone( 'UTC' );
		if ( $time ) {
			$e    = $end && $end > $start ? clone $end : ( clone $start )->modify( '+2 hours' );
			$s1   = ( clone $start )->setTimezone( $utc )->format( 'Ymd\THis\Z' );
			$dates = $s1 . '/' . $e->setTimezone( $utc )->format( 'Ymd\THis\Z' );
		} else {
			$dates = $start->format( 'Ymd' ) . '/' . ( clone $start )->modify( '+1 day' )->format( 'Ymd' );
		}
		$gcal = add_query_arg(
			array(
				'action'   => 'TEMPLATE',
				'text'     => rawurlencode( html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' ) ),
				'dates'    => $dates,
				'location' => rawurlencode( $place ),
				'details'  => rawurlencode( get_permalink( $id ) ),
			),
			'https://calendar.google.com/calendar/render'
		);
	}

	$last = $end ? $end : ( $start ? ( clone $start )->setTime( 23, 59 ) : null );

	return array(
		'title'      => html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' ),
		'url'        => get_permalink( $id ),
		'start'      => $start,
		'end'        => $end,
		'has_time'   => (bool) $time,
		'time_label' => $time_label,
		'place'      => $place,
		'lat'        => $lat,
		'lng'        => $lng,
		'ticket'     => $ticket,
		'img'        => is_string( $img ) ? $img : '',
		'directions' => $where ? 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode( $where ) : '',
		'map'        => $where ? 'https://maps.google.com/maps?q=' . rawurlencode( $where ) . '&z=15&output=embed' : '',
		'gcal'       => $gcal,
		'past'       => $last && $last->getTimestamp() < time(),
	);
}

/* Listing categories mentioned in a post (title or content), for "Find a practitioner" links. */
function htn_post_therapy_links( $id, $max = 4 ) {
	$terms = get_terms(
		array(
			'taxonomy'   => 'listing-category',
			'hide_empty' => true,
		)
	);
	if ( is_wp_error( $terms ) || ! $terms ) {
		return array();
	}
	$skip = array( 'therapist', 'health', 'shops', 'freelance', 'gym', 'spa', 'beauty-spa', 'wellness-centers' );
	$hay  = ' ' . wp_strip_all_tags( get_the_title( $id ) . ' ' . get_post_field( 'post_content', $id ) ) . ' ';
	$out  = array();
	foreach ( $terms as $t ) {
		if ( in_array( $t->slug, $skip, true ) ) {
			continue;
		}
		$name = html_entity_decode( $t->name, ENT_QUOTES, 'UTF-8' );
		if ( preg_match( '/\b' . preg_quote( $name, '/' ) . '/iu', $hay ) ) {
			$link = get_term_link( $t );
			if ( ! is_wp_error( $link ) ) {
				$out[ $t->count * 1000 + count( $out ) ] = array( 'name' => $name . ' practitioners', 'url' => $link );
			}
		}
	}
	krsort( $out );
	return array_slice( array_values( $out ), 0, $max );
}

function htn_related_posts( $id, $limit = 3 ) {
	$cats = array_diff( wp_get_post_categories( $id ), array( (int) get_option( 'default_category' ) ) );
	$args = array(
		'post_type'           => 'post',
		'post_status'         => 'publish',
		'posts_per_page'      => $limit,
		'post__not_in'        => array( $id ),
		'ignore_sticky_posts' => true,
		'no_found_rows'       => true,
		'meta_key'            => '_thumbnail_id', // phpcs:ignore WordPress.DB.SlowDBQuery
	);
	if ( $cats ) {
		$args['category__in'] = array_values( $cats );
	}
	$posts = get_posts( $args );
	if ( count( $posts ) < $limit ) {
		unset( $args['category__in'] );
		$args['post__not_in']   = array_merge( array( $id ), wp_list_pluck( $posts, 'ID' ) );
		$args['posts_per_page'] = $limit - count( $posts );
		$posts                  = array_merge( $posts, get_posts( $args ) );
	}
	return $posts;
}

/* Pricing page (ListingPro "pricing-plans" widget): our intro header, one H1, no dark title band. */
add_action( 'template_redirect', 'htn_pricing_flags' );
function htn_pricing_flags() {
	if ( htn_is_active() && htn_is_natural() && is_page( 'pricing-plan' ) ) {
		$GLOBALS['htn_home_template'] = true;
		$GLOBALS['htn_ev_template']   = true;
		$GLOBALS['htn_pricing']       = true;
	}
}

/*
 * ListingPro sends signed-out visitors from /pricing-plan/ to the home page, so practitioners
 * and Google never see the prices. Cancel only that redirect; choosing a plan still asks for login.
 */
add_filter( 'wp_redirect', 'htn_pricing_keep_public', 1, 2 );
function htn_pricing_keep_public( $location, $status ) {
	if ( is_user_logged_in() || is_admin() || wp_doing_ajax() || 'GET' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
		return $location;
	}
	$path = trim( (string) wp_parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH ), '/' );
	if ( 'pricing-plan' !== $path || ! htn_is_active() ) {
		return $location;
	}
	$to = trim( (string) wp_parse_url( $location, PHP_URL_PATH ), '/' );
	return '' === $to ? false : $location;
}

/*
 * Guest view of the plans. ListingPro prints no plans for signed-out visitors, so HT Neon builds
 * the cards from the published price plans, with the same markup the styles above expect.
 */
function htn_footer_pos( $html ) {
	$pos = array();
	foreach ( array( '<footer', '<div class="htn-footer"' ) as $needle ) {
		$p = strpos( $html, $needle );
		if ( false !== $p ) {
			$pos[] = $p;
		}
	}
	return $pos ? min( $pos ) : null;
}

function htn_guest_plan_rows() {
	return array(
		'map_show'                   => 'Map Display',
		'contact_show'               => 'Contact Display',
		'gallery_show'               => 'Image Gallery',
		'video_show'                 => 'Video',
		'listingproc_tagline'        => 'Business Tagline',
		'listingproc_social'         => 'Social Media Links',
		'listingproc_faq'            => 'FAQs',
		'listingproc_bhours'         => 'Business Hours',
		'lp_eventsplan'              => 'Events',
		'listingproc_bookings'       => 'Bookings',
		'listingproc_leadform'       => 'Lead Form',
		'listingproc_plan_deals'     => 'Deals & Offers',
		'lp_hidegooglead'            => 'No Competitor Ads',
	);
}

function htn_guest_plan_card( $p ) {
	$m      = function ( $k ) use ( $p ) {
		return (string) get_post_meta( $p->ID, $k, true );
	};
	$price  = (float) $m( 'plan_price' );
	$days   = (int) $m( 'plan_time' );
	$yearly = 'yearly' === $m( 'plan_duration_type' );
	$pack   = 'Package' === $m( 'plan_package_type' );
	$per    = $pack ? 'Per Package' : 'Per Listing';
	$fmt    = function ( $n ) {
		return '€' . ( floor( $n ) == $n ? number_format( $n, 0 ) : number_format( $n, 2 ) );
	};
	if ( $price <= 0 ) {
		$head = '<p>Free</p><span class="package-type">' . esc_html( $per ) . '</span>';
	} elseif ( $yearly ) {
		$head = '<p>' . esc_html( $fmt( round( $price / 12, 2 ) ) ) . ' <small>Per Month</small></p><span class="package-type">' . esc_html( $fmt( $price ) . ' billed annually ' . strtolower( $per ) ) . '</span>';
	} else {
		$head = '<p>' . esc_html( $fmt( $price ) ) . '</p><span class="package-type">' . esc_html( $per ) . '</span>';
	}
	$yes  = '<span class="icon-text"><img class="icons8-Checked" src="data:image/gif;base64,R0lGODlhAQABAAAAACw=" alt=""></span>';
	$no   = '<span class="icon-text"><img class="icons8-Cancel" src="data:image/gif;base64,R0lGODlhAQABAAAAACw=" alt=""></span>';
	$rows = '<li>' . $yes . '<span>Duration : ' . (int) $days . ' days</span></li>';
	if ( $pack ) {
		$max   = (int) $m( 'plan_text' );
		$rows .= '<li>' . $yes . '<span>Max. Listings : ' . ( $max ? $max : 'unlimited' ) . '</span></li>';
	}
	foreach ( htn_guest_plan_rows() as $key => $label ) {
		$on = 'true' === $m( $key );
		if ( 'gallery_show' === $key && $on && 1 === (int) $m( 'plan_no_of_img' ) ) {
			$label = '1 Photo';
		}
		$rows .= '<li>' . ( $on ? $yes : $no ) . '<span>' . esc_html( $label ) . '</span></li>';
	}
	$opts = get_post_meta( $p->ID, 'lp_listingpro_options', true );
	if ( is_array( $opts ) && ! empty( $opts['lp_price_plan_addmore'] ) && is_array( $opts['lp_price_plan_addmore'] ) ) {
		foreach ( $opts['lp_price_plan_addmore'] as $extra ) {
			if ( '' !== trim( (string) $extra ) ) {
				$rows .= '<li>' . $yes . '<span>' . esc_html( $extra ) . '</span></li>';
			}
		}
	}
	$register = add_query_arg(
		array(
			'action'      => 'register',
			'redirect_to' => rawurlencode( home_url( '/pricing-plan/' ) ),
		),
		wp_login_url()
	);
	return '<div class="col-md-4 price-view-default ' . (int) $p->ID . '"><div class="lp-price-main">'
		. '<div class="lp-title"><div class="lp-plane-top-wrape"><a>' . esc_html( get_the_title( $p ) ) . '</a>' . $head . '</div></div>'
		. '<div class="lp-price-list"><ul class="lp-listprc">' . $rows . '</ul>'
		. '<form class="price-plan-button" method="get" action="' . esc_url( $register ) . '" onsubmit="location.href=this.action;return false;"><input type="submit" value="Get started"></form>'
		. '</div></div></div>';
}

function htn_guest_plans_html() {
	$plans = get_posts(
		array(
			'post_type'   => 'price_plan',
			'post_status' => 'publish',
			'numberposts' => 20,
		)
	);
	$sets  = array( 'monthly' => '', 'yearly' => '' );
	foreach ( $plans as $p ) {
		$opts = get_post_meta( $p->ID, 'lp_listingpro_options', true );
		if ( is_array( $opts ) && ! empty( $opts['plan_for'] ) && 'listingonly' !== $opts['plan_for'] ) {
			continue;
		}
		$type          = 'yearly' === get_post_meta( $p->ID, 'plan_duration_type', true ) ? 'yearly' : 'monthly';
		$sets[ $type ] .= htn_guest_plan_card( $p );
	}
	if ( '' === $sets['monthly'] && '' === $sets['yearly'] ) {
		return '';
	}
	$login  = wp_login_url( home_url( '/pricing-plan/' ) );
	$toggle = '' !== $sets['yearly'] && '' !== $sets['monthly']
		? '<div class="htn-gtoggle" role="tablist"><button type="button" class="is-on" data-set="monthly">Monthly</button><button type="button" data-set="yearly">Annually <em>2 months free</em></button></div>'
		: '';
	return '<section class="htn-guest-plans elementor-widget-pricing-plans"><div class="col-md-10 col-md-offset-1">' . $toggle
		. '<div class="page-inner-container htn-gset" data-set="monthly">' . $sets['monthly'] . '</div>'
		. ( '' !== $sets['yearly'] ? '<div class="page-inner-container htn-gset" data-set="yearly" hidden>' . $sets['yearly'] . '</div>' : '' )
		. '<p class="htn-guest-plans__login">Already listed? <a href="' . esc_url( $login ) . '">Log in to manage your listing</a></p>'
		. '</div></section>'
		. '<script>(function(){var t=document.querySelector(".htn-gtoggle");if(!t)return;t.addEventListener("click",function(e){var b=e.target.closest("button");if(!b)return;t.querySelectorAll("button").forEach(function(x){x.classList.toggle("is-on",x===b);});document.querySelectorAll(".htn-gset").forEach(function(s){s.hidden=s.getAttribute("data-set")!==b.getAttribute("data-set");});});})();</script>';
}

/* Signed-out visitors: render none of the pricing page's Elementor content (ListingPro stops the page there). */
add_filter( 'elementor/frontend/builder_content_data', 'htn_pricing_guest_no_elementor', 10, 2 );
function htn_pricing_guest_no_elementor( $data, $post_id ) {
	if ( ! is_user_logged_in() && ! empty( $GLOBALS['htn_pricing'] ) && (int) $post_id === (int) get_queried_object_id() ) {
		return array();
	}
	return $data;
}

/* Signed-out visitors: skip ListingPro's pricing widget (it redirects and stops the page); HT Neon prints the guest plans instead. */
add_filter( 'elementor/frontend/widget/should_render', 'htn_pricing_skip_lp_widget', 10, 2 );
function htn_pricing_skip_lp_widget( $should, $widget ) {
	if ( $should && ! is_user_logged_in() && ! empty( $GLOBALS['htn_pricing'] ) && is_object( $widget ) && method_exists( $widget, 'get_name' ) && false !== strpos( $widget->get_name(), 'pricing' ) ) {
		return false;
	}
	return $should;
}

function htn_pricing_intro_html() {
	$items = array(
		'Get found by clients searching for therapists across Ireland',
		'Your own profile page with photos, contact details and map',
		'Promote workshops and retreats on our Events page',
	);
	$li = '';
	foreach ( $items as $it ) {
		$li .= '<li>' . htn_icon( 'leaf' ) . ' ' . esc_html( $it ) . '</li>';
	}
	return '<header class="htn-price-hero"><div class="htn-wrap">'
		. '<p class="htn-nkicker">For practitioners</p>'
		. '<h1 class="htn-price-hero__title htn-h1-keep">List your practice on <span>Holistic Therapists Ireland</span></h1>'
		. '<p class="htn-price-hero__lead">Choose a plan that suits you. Simple monthly pricing, no long contracts – cancel any time.</p>'
		. '<ul class="htn-price-hero__list">' . $li . '</ul>'
		. '</div></header>';
}

/* Plan perks shown as an extra first row on each pricing card, matched by plan name. */
function htn_plan_perks() {
	return array(
		'free'     => 'Welcome post on our Facebook &amp; LinkedIn',
		'standard' => 'Your events shared on our Facebook &amp; LinkedIn',
		'premium'  => 'Monthly featured post on Facebook, LinkedIn &amp; Instagram',
	);
}

/* Plans loaded by the Monthly/Annually switch (AJAX) get the same perk rows, featured card and price order. */
function htn_pricing_js() {
	$cfg = array(
		'perks' => htn_plan_perks(),
		'icon'  => htn_icon( 'spark' ),
	);
	return '<script id="htn-pricing-js">(function(){var C=' . wp_json_encode( $cfg ) . ';'
		. 'function nm(c){var a=c.querySelector(".lp-plane-top-wrape a");return a?a.textContent.trim().toLowerCase():"";}'
		. 'function pr(c){var t=c.querySelector(".lp-plane-top-wrape");t=t?t.textContent:"";var m=t.match(/€\s*([\d.,]+)\s*billed/i)||t.match(/€\s*([\d.,]+)/);return m?parseFloat(m[1].replace(",","")):0;}'
		. 'function run(){var bx=document.querySelectorAll(".elementor-widget-pricing-plans .lp_plan_result_section,.elementor-widget-pricing-plans .page-inner-container");'
		. 'bx.forEach(function(b){var cs=[].slice.call(b.querySelectorAll(":scope > .price-view-default"));if(!cs.length)return;'
		. 'var names=cs.map(nm),fk="";["standard","premium"].forEach(function(w){if(!fk&&names.some(function(n){return n.indexOf(w)>-1;}))fk=w;});'
		. 'cs.forEach(function(c,i){var n=names[i];if(!c.querySelector(".htn-perk")){for(var k in C.perks){if(n.indexOf(k)>-1){var ul=c.querySelector("ul.lp-listprc");if(ul){var li=document.createElement("li");li.className="htn-perk";li.innerHTML="<span class=\"htn-perk__ico\">"+C.icon+"</span><span>"+C.perks[k]+"</span>";ul.insertBefore(li,ul.firstChild);}break;}}}'
		. 'if(fk&&n.indexOf(fk)>-1)c.classList.add("htn-plan-featured");});'
		. 'var s=cs.slice().sort(function(x,y){return pr(x)-pr(y);});if(s.some(function(c,i){return c!==cs[i];}))s.forEach(function(c){b.appendChild(c);});});}'
		. 'run();new MutationObserver(function(){clearTimeout(window.__htnP);window.__htnP=setTimeout(run,60);}).observe(document.body,{childList:true,subtree:true});})();</script>';
}

function htn_pricing_cards( $html ) {
	$parts = preg_split( '/(?=<div class="[^"]*\bprice-view-default\b)/', $html );
	if ( count( $parts ) < 2 ) {
		return $html;
	}
	$names = array();
	foreach ( $parts as $i => $part ) {
		if ( 0 === $i ) {
			continue;
		}
		$names[ $i ] = preg_match( '/lp-plane-top-wrape[^>]*>\s*<a[^>]*>([^<]+)</', $part, $m ) ? strtolower( trim( $m[1] ) ) : '';
	}
	/* Featured: every Standard card (monthly and annual); without one, every Premium card. */
	$featured_key = '';
	foreach ( array( 'standard', 'premium' ) as $want ) {
		foreach ( $names as $n ) {
			if ( ! $featured_key && false !== strpos( $n, $want ) ) {
				$featured_key = $want;
			}
		}
	}
	foreach ( $names as $i => $n ) {
		$perk = '';
		foreach ( htn_plan_perks() as $key => $text ) {
			if ( false !== strpos( $n, $key ) ) {
				$perk = $text;
				break;
			}
		}
		if ( $perk ) {
			$li          = '<li class="htn-perk"><span class="htn-perk__ico">' . htn_icon( 'spark' ) . '</span><span>' . $perk . '</span></li>';
			$parts[ $i ] = preg_replace( '/(<ul class="lp-listprc"[^>]*>)/', '$1' . $li, $parts[ $i ], 1 );
		}
		if ( $featured_key && false !== strpos( $n, $featured_key ) ) {
			$parts[ $i ] = preg_replace( '/^<div class="/', '<div class="htn-plan-featured ', $parts[ $i ], 1 );
		}
	}
	return implode( '', $parts );
}

function htn_use_event_template() {
	$s = htn_settings();
	return htn_is_active() && htn_is_natural() && ! empty( $s['events'] ) && is_singular( 'events' );
}

/* Short SEO title for events: "Title · 27 Nov" (no site name), unless Rank Math has a custom title. */
add_filter( 'rank_math/frontend/title', 'htn_event_seo_title', 20 );
function htn_event_seo_title( $title ) {
	if ( ! is_singular( 'events' ) || ! htn_is_active() ) {
		return $title;
	}
	$id = get_queried_object_id();
	if ( get_post_meta( $id, 'rank_math_title', true ) ) {
		return $title;
	}
	$ev   = htn_event_data( $id );
	$name = $ev['title'];
	if ( $ev['start'] ) {
		$with = $name . ' · ' . $ev['start']->format( 'j M' );
		if ( function_exists( 'mb_strlen' ) ? mb_strlen( $with ) <= 60 : strlen( $with ) <= 60 ) {
			return $with;
		}
	}
	return $name;
}

add_action( 'wp_head', 'htn_prepare_event_schema', 2 );
function htn_prepare_event_schema() {
	if ( ! htn_is_active() || ! is_singular( 'events' ) ) {
		return;
	}
	$id = get_queried_object_id();
	$ev = htn_event_data( $id );
	if ( ! $ev['start'] ) {
		return;
	}
	$desc = has_excerpt( $id ) ? get_the_excerpt( $id ) : wp_trim_words( wp_strip_all_tags( strip_shortcodes( get_post_field( 'post_content', $id ) ) ), 40, '…' );
	$data = array(
		'@context'            => 'https://schema.org',
		'@type'               => 'Event',
		'name'                => $ev['title'],
		'url'                 => $ev['url'],
		'description'         => html_entity_decode( $desc, ENT_QUOTES, 'UTF-8' ),
		'startDate'           => $ev['has_time'] ? $ev['start']->format( 'c' ) : $ev['start']->format( 'Y-m-d' ),
		'eventStatus'         => 'https://schema.org/EventScheduled',
		'eventAttendanceMode' => 'https://schema.org/OfflineEventAttendanceMode',
	);
	if ( $ev['end'] ) {
		$data['endDate'] = $ev['has_time'] ? $ev['end']->format( 'c' ) : $ev['end']->format( 'Y-m-d' );
	}
	if ( $ev['place'] ) {
		$parts            = array_map( 'trim', explode( ',', $ev['place'] ) );
		$data['location'] = array(
			'@type'   => 'Place',
			'name'    => $parts[0],
			'address' => $ev['place'],
		);
		if ( $ev['lat'] && $ev['lng'] ) {
			$data['location']['geo'] = array(
				'@type'     => 'GeoCoordinates',
				'latitude'  => (float) $ev['lat'],
				'longitude' => (float) $ev['lng'],
			);
		}
	}
	if ( $ev['img'] ) {
		$data['image'] = array( $ev['img'] );
	}
	if ( ! empty( $ev['ticket'] ) && ! preg_match( '#^https?://(www\.)?google\.#i', $ev['ticket'] ) ) {
		$data['offers'] = array(
			'@type'        => 'Offer',
			'url'          => $ev['ticket'],
			'availability' => 'https://schema.org/InStock',
			'validFrom'    => get_post_time( 'c', true, $id ),
		);
	}
	$GLOBALS['htn_listing_schema'] = wp_json_encode( $data, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG );
}

/*
 * Focus keyword for events, so Rank Math can score them: the main part of the title ("Live Harp Sound
 * Journey" from "Live Harp Sound Journey, The Art of Loving Yourself"). Set when an event is saved or
 * imported, only if the event has none, and once for the events already on the site.
 */
function htn_event_keyword( $title ) {
	$t = trim( html_entity_decode( wp_strip_all_tags( (string) $title ), ENT_QUOTES, 'UTF-8' ) );
	$t = preg_split( '/\s[|–—-]\s|\s*[|:(]\s*/u', $t )[0];
	$c = preg_split( '/\s*,\s*/u', $t )[0];
	if ( count( preg_split( '/\s+/u', trim( $c ) ) ) >= 2 ) {
		$t = $c;
	}
	$t = trim( preg_replace( '/\s+/u', ' ', $t ), " \t-–—.!" );
	$w = preg_split( '/\s+/u', $t );
	if ( count( $w ) > 6 ) {
		$w = array_slice( $w, 0, 6 );
	}
	while ( count( $w ) > 2 && preg_match( '/^(with|and|for|the|at|in|of|on|to|by|a|an|&|&amp;)$/i', end( $w ) ) ) {
		array_pop( $w );
	}
	$t = implode( ' ', $w );
	return function_exists( 'mb_strtolower' ) ? mb_strtolower( $t ) : strtolower( $t );
}

add_action( 'save_post_events', 'htn_event_set_keyword', 20, 2 );
function htn_event_set_keyword( $post_id, $post ) {
	if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) || ! in_array( $post->post_status, array( 'publish', 'future', 'pending', 'draft' ), true ) ) {
		return;
	}
	if ( get_post_meta( $post_id, 'rank_math_focus_keyword', true ) ) {
		return;
	}
	$kw = htn_event_keyword( $post->post_title );
	if ( strlen( $kw ) >= 3 ) {
		update_post_meta( $post_id, 'rank_math_focus_keyword', $kw );
	}
}

add_action( 'init', 'htn_event_keywords_backfill', 30 );
function htn_event_keywords_backfill() {
	if ( get_option( 'htn_event_kw_v1' ) || ! post_type_exists( 'events' ) ) {
		return;
	}
	update_option( 'htn_event_kw_v1', time(), false );
	$ids = get_posts( array( 'post_type' => 'events', 'post_status' => array( 'publish', 'future' ), 'numberposts' => -1, 'fields' => 'ids' ) );
	foreach ( $ids as $id ) {
		htn_event_set_keyword( $id, get_post( $id ) );
	}
}

/* ------------------------------------------------------------------ *
 * Footer
 * ------------------------------------------------------------------ */

function htn_theme_option( $key ) {
	if ( function_exists( 'lp_theme_option' ) ) {
		$v = lp_theme_option( $key );
		return is_string( $v ) ? trim( $v ) : '';
	}
	return '';
}

function htn_page_link( $slug, $label ) {
	$p = get_page_by_path( $slug );
	if ( ! $p || 'publish' !== $p->post_status ) {
		return '';
	}
	return '<li><a href="' . esc_url( get_permalink( $p ) ) . '">' . esc_html( $label ) . '</a></li>';
}

add_action( 'get_footer', 'htn_render_footer', 20 );
function htn_render_footer() {
	static $done = false;
	if ( $done || ! htn_use_footer() ) {
		return;
	}
	$done = true;
	$s    = htn_settings();

	$social = array(
		'fb'           => 'Facebook',
		'tw'           => 'X',
		'insta'        => 'Instagram',
		'f-yout'       => 'YouTube',
		'f-linked'     => 'LinkedIn',
		'f-pintereset' => 'Pinterest',
		'tumb'         => 'Tumblr',
	);
	$blog   = (int) get_option( 'page_for_posts' );
	$addr   = htn_theme_option( 'footer_address' );
	$phone  = htn_theme_option( 'phone_number' );
	?>
	<div class="htn-footer" role="contentinfo">
		<div class="htn-footer__inner">
			<div class="htn-footer__brand">
				<?php echo htn_is_natural() ? htn_natural_logo() : htn_logo(); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<p>Ireland's holistic wellness directory. Find therapists, practitioners and wellbeing events near you.</p>
				<ul class="htn-footer__social">
					<?php foreach ( $social as $key => $label ) : ?>
						<?php $url = htn_theme_option( $key ); ?>
						<?php if ( $url && '#' !== $url ) : ?>
							<li><a href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $label ); ?></a></li>
						<?php endif; ?>
					<?php endforeach; ?>
				</ul>
			</div>
			<div class="htn-footer__col">
				<h2>Explore</h2>
				<ul>
					<li><a href="<?php echo esc_url( htn_search_url() ); ?>">Find a Therapist</a></li>
					<?php echo htn_page_link( 'events', 'Events' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					<?php if ( $blog ) : ?>
						<li><a href="<?php echo esc_url( get_permalink( $blog ) ); ?>">Blog</a></li>
					<?php endif; ?>
					<?php echo htn_page_link( 'newsletter-signup', 'Newsletter' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					<?php echo htn_page_link( 'contact', 'Contact' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				</ul>
			</div>
			<div class="htn-footer__col">
				<h2>Popular Therapies</h2>
				<ul>
					<?php foreach ( htn_top_categories( 5 ) as $t ) : ?>
						<?php $link = get_term_link( $t ); ?>
						<?php if ( ! is_wp_error( $link ) ) : ?>
							<li><a href="<?php echo esc_url( $link ); ?>"><?php echo esc_html( $t->name ); ?></a></li>
						<?php endif; ?>
					<?php endforeach; ?>
				</ul>
			</div>
			<div class="htn-footer__col">
				<h2>For Therapists</h2>
				<ul>
					<?php echo htn_page_link( 'pricing-plan', 'Pricing & Plans' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					<li><a href="<?php echo esc_url( htn_join_url() ); ?>"><?php echo esc_html( $s['join_label'] ); ?></a></li>
					<?php if ( is_user_logged_in() ) { echo htn_page_link( 'submit-listing', 'Add a Listing' ); } // phpcs:ignore WordPress.Security.EscapeOutput ?>
					<?php echo htn_page_link( 'submit-your-articles', 'Submit an Article' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					<?php echo htn_page_link( 'affiliate-area', 'Affiliate Area' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				</ul>
			</div>
		</div>
		<div class="htn-footer__bottom">
			<p>&copy; <?php echo esc_html( gmdate( 'Y' ) ); ?> <?php echo esc_html( get_bloginfo( 'name' ) ); ?><?php echo $addr ? ' &middot; ' . esc_html( wp_strip_all_tags( $addr ) ) : ''; ?><?php echo $phone ? ' &middot; ' . esc_html( wp_strip_all_tags( $phone ) ) : ''; ?></p>
			<ul>
				<?php echo htn_page_link( 'privacy-policy', 'Privacy Policy' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<li class="htn-credit">Website by <a href="https://smartsite.ie" target="_blank" rel="noopener">SmartSite.ie</a></li>
			</ul>
		</div>
	</div>
	<?php
}

/* ------------------------------------------------------------------ *
 * Registration prompts on inner pages
 * ------------------------------------------------------------------ */

function htn_show_cta() {
	if ( ! htn_is_active() || htn_is_dashboard() || htn_is_map_archive() ) {
		return false;
	}
	if ( is_user_logged_in() && ! current_user_can( 'manage_options' ) ) {
		return false;
	}
	if ( is_page( array( 'submit-listing', 'pricing-plan', 'payment-checkout', 'payment-success', 'payment-fail', 'edit-listing', 'listing-author' ) ) ) {
		return false;
	}
	return true;
}

add_action( 'get_footer', 'htn_cta_band' );
function htn_cta_band() {
	static $done = false;
	$s = htn_settings();
	if ( $done || empty( $s['cta_band'] ) || ! htn_show_cta() || htn_use_home() ) {
		return;
	}
	$done = true;
	?>
	<section class="htn-band" aria-label="Join as a therapist">
		<div class="htn-band__inner">
			<div class="htn-band__copy">
				<h2 class="htn-band__title">Are You a Holistic Therapist?</h2>
				<p class="htn-band__text">Join Ireland's growing wellness community, showcase your services and reach new clients.</p>
			</div>
			<a class="htn-btn htn-btn--pink htn-btn--lg" href="<?php echo esc_url( htn_join_url() ); ?>">Register Your Practice Today <?php echo htn_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
		</div>
	</section>
	<?php
}

add_action( 'wp_footer', 'htn_cta_bar', 50 );
function htn_cta_bar() {
	$s = htn_settings();
	if ( empty( $s['cta_bar'] ) || ! htn_show_cta() ) {
		return;
	}
	?>
	<div class="htn-bar" id="htn-bar" hidden>
		<p class="htn-bar__text">Therapist or practitioner? Get listed and reach new clients.</p>
		<a class="htn-btn htn-btn--pink" href="<?php echo esc_url( htn_join_url() ); ?>"><?php echo esc_html( htn_is_natural() && 'Join as a Therapist' === $s['join_label'] ? 'List Your Service' : $s['join_label'] ); ?></a>
		<button type="button" class="htn-bar__close" id="htn-bar-close" aria-label="Close"><?php echo htn_icon( 'close' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
	</div>
	<?php
}

/* ------------------------------------------------------------------ *
 * Admin
 * ------------------------------------------------------------------ */

add_action( 'admin_menu', 'htn_admin_menu' );
function htn_admin_menu() {
	add_theme_page( 'HT Neon', 'HT Neon', 'manage_options', 'ht-neon', 'htn_render_page' );
}

add_action( 'admin_init', 'htn_register' );
function htn_register() {
	register_setting( 'htn_group', HTN_OPTION, array( 'sanitize_callback' => 'htn_sanitize' ) );
}

function htn_sanitize( $in ) {
	$d   = htn_defaults();
	$out = $d;
	if ( ! is_array( $in ) ) {
		return $out;
	}
	if ( isset( $in['mode'] ) && in_array( $in['mode'], array( 'off', 'preview', 'live' ), true ) ) {
		$out['mode'] = $in['mode'];
	}
	if ( isset( $in['theme'] ) && in_array( $in['theme'], array( 'neon', 'natural' ), true ) ) {
		$out['theme'] = $in['theme'];
	}
	foreach ( array( 'home', 'header', 'footer', 'dark', 'events', 'favicon', 'cta_band', 'cta_bar', 'stats' ) as $k ) {
		$out[ $k ] = empty( $in[ $k ] ) ? 0 : 1;
	}
	if ( isset( $in['join_label'] ) ) {
		$v                 = sanitize_text_field( $in['join_label'] );
		$out['join_label'] = '' !== $v ? $v : $d['join_label'];
	}
	if ( isset( $in['join_url'] ) ) {
		$u               = trim( (string) $in['join_url'] );
		$u               = ( 0 === strpos( $u, '/' ) ) ? '/' . ltrim( sanitize_text_field( $u ), '/' ) : esc_url_raw( $u );
		$out['join_url'] = '' !== $u ? $u : $d['join_url'];
	}
	$out['hero_image'] = isset( $in['hero_image'] ) ? esc_url_raw( trim( (string) $in['hero_image'] ) ) : '';
	return $out;
}

function htn_render_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$s = htn_settings();
	$d = htn_defaults();
	$o = HTN_OPTION;
	?>
	<div class="wrap">
		<h1>HT Neon – wygląd strony</h1>
		<p>Wtyczka nakłada nowy wygląd na motyw ListingPro. Niczego nie zmienia w samym motywie, wizytówkach ani treści stron — po wyłączeniu wszystko wraca do poprzedniego stanu.</p>
		<?php if ( ! htn_is_listingpro() ) : ?>
			<div class="notice notice-warning"><p>Aktywny motyw to nie ListingPro, więc wtyczka nic nie zmienia.</p></div>
		<?php endif; ?>
		<form method="post" action="options.php">
			<?php settings_fields( 'htn_group' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row">Tryb</th>
					<td>
						<fieldset>
							<label><input type="radio" name="<?php echo esc_attr( $o ); ?>[mode]" value="preview" <?php checked( $s['mode'], 'preview' ); ?>> <strong>Podgląd</strong> — nowy wygląd widzą tylko zalogowani administratorzy</label><br>
							<label><input type="radio" name="<?php echo esc_attr( $o ); ?>[mode]" value="live" <?php checked( $s['mode'], 'live' ); ?>> <strong>Włączony</strong> — nowy wygląd widzą wszyscy odwiedzający</label><br>
							<label><input type="radio" name="<?php echo esc_attr( $o ); ?>[mode]" value="off" <?php checked( $s['mode'], 'off' ); ?>> <strong>Wyłączony</strong> — stary wygląd dla wszystkich</label>
						</fieldset>
						<p class="description">W trybie podglądu nowy wygląd działa też pod adresem: <a href="<?php echo esc_url( add_query_arg( 'ht_preview', '1', home_url( '/' ) ) ); ?>" target="_blank" rel="noopener"><?php echo esc_html( add_query_arg( 'ht_preview', '1', home_url( '/' ) ) ); ?></a></p>
					</td>
				</tr>
				<tr>
					<th scope="row">Styl</th>
					<td>
						<fieldset>
							<label><input type="radio" name="<?php echo esc_attr( $o ); ?>[theme]" value="natural" <?php checked( $s['theme'], 'natural' ); ?>> <strong>Natural</strong> — jasny, zieleń i złoto, zdjęcia Irlandii</label><br>
							<label><input type="radio" name="<?php echo esc_attr( $o ); ?>[theme]" value="neon" <?php checked( $s['theme'], 'neon' ); ?>> <strong>Neon</strong> — ciemny fiolet z różowym akcentem</label>
						</fieldset>
					</td>
				</tr>
				<tr>
					<th scope="row">Elementy</th>
					<td>
						<label><input type="checkbox" name="<?php echo esc_attr( $o ); ?>[header]" value="1" <?php checked( ! empty( $s['header'] ) ); ?>> Nowy nagłówek z logo (zastępuje nagłówek motywu)</label><br>
						<label><input type="checkbox" name="<?php echo esc_attr( $o ); ?>[home]" value="1" <?php checked( ! empty( $s['home'] ) ); ?>> Nowa strona główna (obecna strona z Elementora zostaje nietknięta i wraca po odznaczeniu)</label><br>
						<label><input type="checkbox" name="<?php echo esc_attr( $o ); ?>[footer]" value="1" <?php checked( ! empty( $s['footer'] ) ); ?>> Nowa stopka z logo i linkami (zastępuje stopkę motywu)</label><br>
						<label><input type="checkbox" name="<?php echo esc_attr( $o ); ?>[dark]" value="1" <?php checked( ! empty( $s['dark'] ) ); ?>> Ciemny wygląd podstron (odznacz, jeśli gdzieś tekst jest nieczytelny — podstrony wrócą do jasnego tła)</label><br>
						<label><input type="checkbox" name="<?php echo esc_attr( $o ); ?>[events]" value="1" <?php checked( ! empty( $s['events'] ) ); ?>> Nadchodzące wydarzenia na stronie głównej</label><br>
						<label><input type="checkbox" name="<?php echo esc_attr( $o ); ?>[favicon]" value="1" <?php checked( ! empty( $s['favicon'] ) ); ?>> Ikona strony z lotosem (karta przeglądarki, pasek administratora)</label><br>
						<label><input type="checkbox" name="<?php echo esc_attr( $o ); ?>[stats]" value="1" <?php checked( ! empty( $s['stats'] ) ); ?>> Liczniki na stronie głównej (prawdziwe liczby wizytówek i kategorii)</label><br>
						<label><input type="checkbox" name="<?php echo esc_attr( $o ); ?>[cta_band]" value="1" <?php checked( ! empty( $s['cta_band'] ) ); ?>> Baner „Are You a Holistic Therapist?” przed stopką na podstronach</label><br>
						<label><input type="checkbox" name="<?php echo esc_attr( $o ); ?>[cta_bar]" value="1" <?php checked( ! empty( $s['cta_bar'] ) ); ?>> Pasek z zachętą do rejestracji na dole ekranu</label>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="htn-join-label">Przycisk rejestracji</label></th>
					<td>
						<input id="htn-join-label" class="regular-text" type="text" name="<?php echo esc_attr( $o ); ?>[join_label]" value="<?php echo esc_attr( $s['join_label'] ); ?>">
						<p class="description">Napis na różowym przycisku w nagłówku.</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="htn-join-url">Adres rejestracji</label></th>
					<td>
						<input id="htn-join-url" class="regular-text" type="text" name="<?php echo esc_attr( $o ); ?>[join_url]" value="<?php echo esc_attr( $s['join_url'] ); ?>">
						<p class="description">Dokąd prowadzą przyciski rejestracji. Domyślnie <?php echo esc_html( $d['join_url'] ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="htn-hero">Zdjęcie w banerze</label></th>
					<td>
						<input id="htn-hero" class="large-text" type="url" name="<?php echo esc_attr( $o ); ?>[hero_image]" value="<?php echo esc_attr( $s['hero_image'] ); ?>" placeholder="https://">
						<p class="description">Adres własnego zdjęcia z biblioteki mediów (najlepiej ciemne, min. 1600 px szerokości). Puste pole = zdjęcie lotosu z wtyczki.</p>
					</td>
				</tr>
			</table>
			<?php submit_button( 'Zapisz' ); ?>
		</form>
		<p>Własne menu w nagłówku ustawisz w <a href="<?php echo esc_url( admin_url( 'nav-menus.php?action=locations' ) ); ?>">Wygląd → Menu → Zarządzaj położeniem</a>, pozycja „HT Neon – menu w nagłówku”. Bez tego nagłówek pokazuje menu domyślne.</p>
	</div>
	<?php
}

add_action( 'admin_bar_menu', 'htn_admin_bar', 100 );
function htn_admin_bar( $bar ) {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$s      = htn_settings();
	$labels = array(
		'preview' => 'HT Neon: PODGLĄD',
		'live'    => 'HT Neon: włączony',
		'off'     => 'HT Neon: wyłączony',
	);
	$bar->add_node(
		array(
			'id'    => 'htn',
			'title' => $labels[ $s['mode'] ],
			'href'  => admin_url( 'themes.php?page=ht-neon' ),
		)
	);
}

add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'htn_action_links' );
function htn_action_links( $links ) {
	array_unshift( $links, '<a href="' . esc_url( admin_url( 'themes.php?page=ht-neon' ) ) . '">Ustawienia</a>' );
	return $links;
}

/* Social share images: no Rank Math "play" overlay (the site has no videos behind those images). */
add_filter( 'get_post_metadata', 'htn_no_og_overlay', 10, 3 );
function htn_no_og_overlay( $value, $object_id, $meta_key ) {
	if ( 'rank_math_facebook_enable_image_overlay' === $meta_key || 'rank_math_twitter_enable_image_overlay' === $meta_key ) {
		return array( 'off' );
	}
	return $value;
}

/*
 * Blog post content (shown on the post and used by SEO audits):
 * - images with no alt text get one built from the focus keyword and title;
 * - an H1 written inside the text becomes H2 (the page title is the only H1);
 * - when the text has no internal link or no subheading with the focus keyword,
 *   a short "More on <keyword>" section links to matching practitioners, the directory and related posts.
 */
add_filter( 'the_content', 'htn_post_content_seo', 30 );
function htn_post_content_seo( $html ) {
	$post = get_post();
	if ( ! $post || 'post' !== $post->post_type || is_feed() || ! htn_is_active() || false !== strpos( $html, 'htn-more-on' ) ) {
		return $html;
	}
	if ( ! is_singular( 'post' ) && ! ( defined( 'REST_REQUEST' ) && REST_REQUEST ) && ! is_admin() && ! wp_doing_cron() ) {
		return $html;
	}
	$title = str_replace( array( '’', '‘' ), "'", html_entity_decode( get_the_title( $post ), ENT_QUOTES, 'UTF-8' ) );
	$kw    = str_replace( array( '’', '‘' ), "'", trim( explode( ',', (string) get_post_meta( $post->ID, 'rank_math_focus_keyword', true ) )[0] ) );
	$kw_uc = $kw ? mb_strtoupper( mb_substr( $kw, 0, 1 ) ) . mb_substr( $kw, 1 ) : '';

	// 0. No image in the text: the featured image opens the article (the template then skips its separate hero image).
	if ( false === stripos( $html, '<img' ) && has_post_thumbnail( $post ) ) {
		$tid  = get_post_thumbnail_id( $post );
		$alt0 = (string) get_post_meta( $tid, '_wp_attachment_image_alt', true );
		$alt0 = '' !== trim( $alt0 ) ? $alt0 : $title;
		if ( $kw && false === mb_stripos( $alt0, $kw ) ) {
			$alt0 = $kw_uc . ': ' . $alt0;
		}
		$html = '<figure class="htn-post-lead-img">' . wp_get_attachment_image( $tid, 'large', false, array( 'alt' => $alt0, 'loading' => 'eager' ) ) . '</figure>' . $html;
	}

	// 1. Alt text.
	$has_kw_alt = false;
	$html       = preg_replace_callback(
		'/<img\b[^>]*>/i',
		function ( $m ) use ( $kw, $kw_uc, $title, &$has_kw_alt ) {
			$tag = $m[0];
			if ( preg_match( '/\balt\s*=\s*(["\'])(.*?)\1/is', $tag, $a ) && '' !== trim( $a[2] ) ) {
				if ( $kw && false !== mb_stripos( $a[2], $kw ) ) {
					$has_kw_alt = true;
				}
				return $tag;
			}
			$alt = ( $kw && false === mb_stripos( $title, $kw ) ) ? $kw_uc . ': ' . $title : $title;
			if ( $kw && false !== mb_stripos( $alt, $kw ) ) {
				$has_kw_alt = true;
			}
			$tag = preg_replace( '/\salt\s*=\s*(["\'])\s*\1/i', '', $tag );
			return preg_replace( '/^<img\b/i', '<img alt="' . esc_attr( $alt ) . '"', $tag );
		},
		$html
	);
	if ( $kw && ! $has_kw_alt ) {
		// No image mentions the keyword yet: add it to the first image's alt text.
		$html = preg_replace_callback(
			'/<img\b[^>]*\balt\s*=\s*(["\'])(.*?)\1[^>]*>/is',
			function ( $m ) use ( $kw_uc ) {
				$alt = html_entity_decode( wp_strip_all_tags( $m[2] ), ENT_QUOTES, 'UTF-8' ) . ' – ' . $kw_uc;
				return preg_replace( '/\balt\s*=\s*(["\']).*?\1/is', 'alt="' . esc_attr( $alt ) . '"', $m[0], 1 );
			},
			$html,
			1
		);
	}

	// 2. H1 inside the text.
	$html = preg_replace( '#<h1(\s[^>]*)?>(.*?)</h1>#is', '<h2$1>$2</h2>', $html );

	// 3. "More on <keyword>" section.
	$host         = preg_quote( preg_replace( '/^www\./', '', (string) wp_parse_url( home_url(), PHP_URL_HOST ) ), '#' );
	$has_internal = (bool) preg_match( '#<a\b[^>]*href=["\'](?:/(?!/)|https?://(?:www\.)?' . $host . ')#i', $html );
	$kw_heading   = $kw && preg_match( '#<h[2-6][^>]*>(?:(?!</h).)*' . preg_quote( $kw, '#' ) . '#isu', $html );
	if ( $kw && ( ! $has_internal || ! $kw_heading ) ) {
		$links = array();
		if ( function_exists( 'htn_post_therapy_links' ) ) {
			foreach ( htn_post_therapy_links( $post->ID, 2 ) as $l ) {
				$links[] = '<a href="' . esc_url( $l['url'] ) . '">' . esc_html( $l['name'] ) . '</a>';
			}
		}
		$find = '<a href="' . esc_url( htn_search_url() ) . '">find a holistic therapist near you</a>';
		$what = $links ? 'browse ' . implode( ' and ', $links ) . ' or ' . $find : $find;
		$p    = 'If you would like support with ' . esc_html( $kw ) . ', ' . $what . ' on Holistic Therapists Ireland. You can also see <a href="' . esc_url( home_url( '/events/' ) ) . '">upcoming holistic events</a> near you.';
		$html .= '<section class="htn-more-on"><h2>More on ' . esc_html( $kw_uc ) . '</h2><p>' . $p . '</p></section>';
	}
	return $html;
}

/*
 * One share bar for blog posts, events and listings: LinkedIn, Facebook, X, WhatsApp, Email, Copy link.
 * Icons from WP Share Bar (ravxvx/wp-share-bar, GPL); colours from the Natural look. No tracking, no external scripts.
 */
function htn_share_icon( $name ) {
	$i = array(
		'linkedin' => '<svg class="f" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="9" width="4" height="12"/><circle cx="5" cy="5" r="2.2"/><path d="M10 9h3.8v1.8c.7-1.3 2.1-2.1 3.9-2.1 3.4 0 4.3 2.2 4.3 5.3V21h-4v-6c0-1.4-.4-2.4-1.8-2.4-1.5 0-2.2 1-2.2 2.5V21h-4z"/></svg>',
		'facebook' => '<svg class="f" viewBox="0 0 24 24" aria-hidden="true"><path d="M14 8V6.5c0-.8.3-1.2 1.3-1.2H17V2h-2.7C11.5 2 10 3.7 10 6.2V8H7.5v3.3H10V22h4V11.3h2.7L17 8z"/></svg>',
		'x'        => '<svg class="f" viewBox="0 0 24 24" aria-hidden="true"><path d="M17.8 3h3.1l-6.8 7.8L22 21h-6.3l-4.9-6.4L5.2 21H2.1l7.3-8.3L1.8 3h6.4l4.4 5.9zM16.7 19.2h1.7L7.2 4.7H5.4z"/></svg>',
		'whatsapp' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 11.5a8.4 8.4 0 0 1-12.4 7.4L3 21l2-5.4A8.5 8.5 0 1 1 21 11.5z"/><path d="M9 9c0 3 3 6 6 6l1.2-1.5-2-1-1 .7c-.8-.4-1.5-1.1-1.9-1.9l.7-1-1-2z"/></svg>',
		'email'    => '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/></svg>',
		'link'     => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1"/><path d="M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1"/></svg>',
	);
	return isset( $i[ $name ] ) ? $i[ $name ] : '';
}

function htn_share_bar( $url, $title, $label = 'Share', $extra_class = '' ) {
	$u     = rawurlencode( $url );
	$t     = rawurlencode( html_entity_decode( wp_strip_all_tags( $title ), ENT_QUOTES, 'UTF-8' ) );
	$links = array(
		array( 'li', 'LinkedIn', 'https://www.linkedin.com/sharing/share-offsite/?url=' . $u, 'linkedin', true ),
		array( 'fb', 'Facebook', 'https://www.facebook.com/sharer/sharer.php?u=' . $u, 'facebook', true ),
		array( 'xx', 'X', 'https://x.com/intent/post?url=' . $u . '&text=' . $t, 'x', true ),
		array( 'wa', 'WhatsApp', 'https://wa.me/?text=' . $t . '%20' . $u, 'whatsapp', true ),
		array( 'em', 'Email', 'mailto:?subject=' . $t . '&body=' . $u, 'email', false ),
	);
	$out = '<div class="htn-share ' . esc_attr( $extra_class ) . '" data-ss-share><span class="htn-share__lbl">' . esc_html( $label ) . '</span><div class="htn-share__btns">';
	foreach ( $links as $l ) {
		$out .= '<a class="htn-share__' . $l[0] . '" href="' . esc_url( $l[2] ) . '"' . ( $l[4] ? ' target="_blank" rel="noopener noreferrer"' : '' ) . ' aria-label="Share on ' . esc_attr( $l[1] ) . '" title="' . esc_attr( $l[1] ) . '">' . htn_share_icon( $l[3] ) . '</a>';
	}
	$out .= '<button class="htn-share__cp" type="button" data-htn-copy="' . esc_url( $url ) . '" aria-label="Copy link" title="Copy link">' . htn_share_icon( 'link' ) . '</button>';
	$out .= '</div><span class="htn-share__msg" aria-live="polite"></span></div>';
	static $js = false;
	if ( ! $js ) {
		$js   = true;
		$out .= '<script>(function(){document.addEventListener("click",function(e){var b=e.target.closest("[data-htn-copy]");if(!b)return;var u=b.getAttribute("data-htn-copy"),m=b.closest(".htn-share").querySelector(".htn-share__msg");var ok=function(){if(m){m.textContent="Link copied";setTimeout(function(){m.textContent=""},2200);}};if(navigator.clipboard&&navigator.clipboard.writeText){navigator.clipboard.writeText(u).then(ok,function(){window.prompt("Copy this link",u);});}else{window.prompt("Copy this link",u);}});})();</script>';
	}
	return $out;
}

/*
 * One-time rebranding (approved by the site owner, 27.11.2026) of settings still carrying the old
 * "Only Holistic" identity: AffiliateWP e-mail/portal logo and sender name, Rank Math knowledge-graph
 * logo and names. Previous values are kept in the htn_rebrand_backup option.
 */
add_action( 'init', 'htn_rebrand_settings_once', 20 );
function htn_rebrand_settings_once() {
	if ( get_option( 'htn_rebrand_v1' ) ) {
		return;
	}
	$backup = array();
	$logo   = HTN_URL . 'assets/img/email-logo.png';
	$square = HTN_URL . 'assets/img/icon-512.png';
	$name   = 'Holistic Therapists Ireland';

	$aff = get_option( 'affwp_settings' );
	if ( is_array( $aff ) ) {
		$backup['affwp_settings'] = array_intersect_key( $aff, array_flip( array( 'email_logo', 'portal_logo', 'from_name' ) ) );
		$aff['email_logo']        = $logo;
		$aff['portal_logo']       = $logo;
		$aff['from_name']         = $name;
		update_option( 'affwp_settings', $aff );
	}
	$rm = get_option( 'rank-math-options-titles' );
	if ( is_array( $rm ) ) {
		$backup['rank-math-options-titles'] = array_intersect_key( $rm, array_flip( array( 'knowledgegraph_logo', 'knowledgegraph_logo_id', 'knowledgegraph_name', 'website_name' ) ) );
		$rm['knowledgegraph_logo']          = $square;
		unset( $rm['knowledgegraph_logo_id'] );
		$rm['knowledgegraph_name']          = $name;
		$rm['website_name']                 = $name;
		update_option( 'rank-math-options-titles', $rm );
	}
	update_option( 'htn_rebrand_backup', $backup, false );
	update_option( 'htn_rebrand_v1', time(), false );
}

/*
 * ListingPro e-mails (new listing, approval, payment, leads, reviews…) are stored as HTML in the theme
 * options, each with the old logo and a narrow 45% box. HT Neon keeps their text and puts it in the
 * site's own e-mail layout: new logo, cream background, white card, green headings, footer.
 */
add_filter( 'wp_mail', 'htn_mail_rebrand', 20 );

/*
 * E-mails are rebranded whenever the plugin is live, also in wp-admin and admin-ajax.php: ListingPro
 * submits listings through admin-ajax.php and admins approve them in wp-admin, where is_admin() is true.
 */
function htn_mail_active() {
	if ( ! htn_is_listingpro() ) {
		return false;
	}
	return 'live' === htn_settings()['mode'];
}
function htn_mail_rebrand( $args ) {
	if ( empty( $args['message'] ) || ! is_string( $args['message'] ) || ! htn_mail_active() ) {
		return $args;
	}
	$msg = htn_mail_unescape_tags( $args['message'] );
	if ( false !== strpos( $msg, 'htn-mail' ) ) {
		return $args;
	}
	if ( preg_match( '/background:\s*#f0f1f3|width:\s*45%/i', $msg ) ) {
		$args['message'] = htn_mail_wrap( htn_mail_inner( $msg ) );
		return $args;
	}
	$reg = htn_lp_register_mail( $args );
	if ( $reg ) {
		return $reg;
	}
	// Other messages that are not already a full HTML e-mail (WordPress and ListingPro registration,
	// password reset…). ListingPro sends every e-mail as HTML, so plain text would lose its line breaks
	// and WordPress's <link> in angle brackets would disappear.
	$headers = is_array( $args['headers'] ?? null ) ? implode( "\n", $args['headers'] ) : (string) ( $args['headers'] ?? '' );
	if ( preg_match( '#<(html|body|table)\b#i', $msg ) || preg_match( '#content-type:\s*text/plain#i', $headers ) ) {
		return $args;
	}
	$args['message'] = htn_mail_wrap( htn_mail_text_to_html( $msg ) );
	return $args;
}

/*
 * Some ListingPro messages (e.g. "new claim on a listing") arrive with their HTML escaped, so the e-mail
 * shows "<a href=...>" as text. Turn escaped links and simple formatting tags back into real tags.
 */
function htn_mail_unescape_tags( $msg ) {
	if ( false === stripos( $msg, '&lt;' ) ) {
		return $msg;
	}
	$msg = preg_replace_callback(
		'#&lt;a\s+href=(?:&quot;|&\#0?34;|"|\')(https?://[^"\'&\s]+(?:&amp;[^"\'&\s]+)*)(?:&quot;|&\#0?34;|"|\')\s*&gt;(.*?)&lt;/a&gt;#is',
		function ( $m ) {
			$url = esc_url( html_entity_decode( $m[1], ENT_QUOTES, 'UTF-8' ) );
			return '<a href="' . $url . '">' . wp_strip_all_tags( html_entity_decode( $m[2], ENT_QUOTES, 'UTF-8' ) ) . '</a>';
		},
		$msg
	);
	return preg_replace( '#&lt;(/?)(br|p|strong|b|em|i)\s*/?&gt;#i', '<$1$2>', $msg );
}

function htn_mail_text_to_html( $msg ) {
	$msg = preg_replace( '#<(https?://[^>\s]+)>#i', '$1', $msg );
	if ( ! preg_match( '#<(p|br|div|strong|b|a|h[1-6]|ul|li|span)\b#i', $msg ) ) {
		$msg = esc_html( $msg );
	}
	$msg = make_clickable( trim( $msg ) );
	if ( ! preg_match( '#<(p|br|div)\b#i', $msg ) ) {
		$msg = nl2br( preg_replace( "/\n{3,}/", "\n\n", str_replace( "\r", '', $msg ) ) );
	}
	$msg = preg_replace( '/<a(?![^>]*\bstyle=)/i', '<a style="color:#2f5f2c;font-weight:bold;word-break:break-all;"', $msg );
	return $msg;
}

/*
 * ListingPro registration (login/register pop-up, review form): read the username, password and e-mail
 * out of ListingPro's own text and send a clearer welcome e-mail to the user and a short notice to the admin.
 */
function htn_lp_register_mail( $args ) {
	global $listingpro_options;
	if ( ! is_array( $listingpro_options ) ) {
		return null;
	}
	$plain = function ( $t ) {
		return trim( preg_replace( '/\s+/u', ' ', html_entity_decode( wp_strip_all_tags( str_replace( array( '<br', '</p>' ), array( ' <br', ' </p>' ), (string) $t ) ), ENT_QUOTES, 'UTF-8' ) ) );
	};
	$parse = function ( $tpl, $msg ) use ( $plain ) {
		$tpl = $plain( $tpl );
		if ( '' === $tpl ) {
			return null;
		}
		$re = preg_quote( $tpl, '#' );
		$re = str_replace( array( '%user_login_register', '%user_pass_register', '%user_email_register', '%website_url', '%website_name', '%user_name' ), array( "\x01L", "\x01P", "\x01E", "\x01W", "\x01W", "\x01W" ), $re );
		$re = preg_replace( '/\s+/', '\\s*', $re );
		$re = str_replace( array( "\x01L", "\x01P", "\x01E", "\x01W" ), array( '(?<login>[^\\s,]+)', '(?<pass>.+?)', '(?<email>[^\\s,]+)', '\\S+?' ), $re );
		return preg_match( '#^' . $re . '#su', $plain( $msg ), $m ) ? $m : null;
	};
	$name = get_bloginfo( 'name' );
	$btn  = 'display:inline-block;background:#3f7a3a;color:#ffffff !important;text-decoration:none;font-weight:bold;padding:13px 26px;border-radius:999px;';
	$row  = function ( $label, $value ) {
		return '<tr><td style="padding:9px 14px;border-bottom:1px solid #eee7d6;font-weight:bold;color:#2f5f2c;white-space:nowrap;">' . esc_html( $label ) . '</td><td style="padding:9px 14px;border-bottom:1px solid #eee7d6;word-break:break-all;">' . esc_html( $value ) . '</td></tr>';
	};
	$table = function ( $rows ) {
		return '<table role="presentation" cellpadding="0" cellspacing="0" border="0" style="width:100%;margin:0 0 24px;background:#faf7ef;border:1px solid #eee7d6;border-radius:12px;border-collapse:separate;">' . $rows . '</table>';
	};

	$m = $parse( $listingpro_options['listingpro_new_user_register'] ?? '', $args['message'] );
	if ( $m && ! empty( $m['login'] ) ) {
		$rows = $row( 'Username', trim( $m['login'] ) );
		if ( ! empty( $m['pass'] ) ) {
			$rows .= $row( 'Password', trim( $m['pass'] ) );
		}
		$args['subject'] = 'Welcome to ' . $name . ' – your login details';
		$args['message'] = htn_mail_wrap(
			'<h2 style="margin:0 0 12px;color:#2f5f2c;font-size:22px;">Welcome to ' . esc_html( $name ) . '!</h2>'
			. '<p style="margin:0 0 18px;">Your account is ready. You can log in with these details:</p>'
			. $table( $rows )
			. '<p style="margin:0 0 26px;"><a href="' . esc_url( wp_login_url( home_url( '/pricing-plan/' ) ) ) . '" style="' . $btn . '">Log in</a></p>'
			. '<p style="margin:0 0 8px;font-size:14px;color:#5d685b;">Next step: <a href="' . esc_url( home_url( '/pricing-plan/' ) ) . '" style="color:#2f5f2c;font-weight:bold;">choose a plan and list your practice</a> &ndash; there is a free plan.</p>'
			. '<p style="margin:0;font-size:14px;color:#5d685b;">If you have any problems, just reply to this e-mail. Thank you!</p>'
		);
		return $args;
	}

	$m = $parse( $listingpro_options['listingpro_admin_new_user_register'] ?? '', $args['message'] );
	if ( $m && ! empty( $m['login'] ) ) {
		$login = trim( $m['login'] );
		$user  = get_user_by( 'login', $login );
		$rows  = $row( 'Username', $login ) . ( ! empty( $m['email'] ) ? $row( 'E-mail', trim( $m['email'] ) ) : '' );
		$args['subject'] = 'New user registration: ' . $login;
		$args['message'] = htn_mail_wrap(
			'<h2 style="margin:0 0 12px;color:#2f5f2c;font-size:22px;">New user registration</h2>'
			. '<p style="margin:0 0 18px;">Someone has just created an account on ' . esc_html( $name ) . ':</p>'
			. $table( $rows )
			. ( $user ? '<p style="margin:0;"><a href="' . esc_url( admin_url( 'user-edit.php?user_id=' . $user->ID ) ) . '" style="color:#2f5f2c;font-weight:bold;">Open the user in WordPress</a></p>' : '' )
		);
		return $args;
	}
	return null;
}

/* Registration through WordPress (Join / List your service): clearer welcome e-mail for the new user, short notice for the admin. */
add_filter( 'wp_new_user_notification_email', 'htn_new_user_email', 10, 3 );
function htn_new_user_email( $mail, $user, $blogname ) {
	if ( ! htn_is_active() || ! preg_match( '#(https?://\S+?action=rp\S*?)(?:>|\s|$)#', (string) $mail['message'], $m ) ) {
		return $mail;
	}
	$set  = rtrim( $m[1], '>' );
	$btn  = 'display:inline-block;background:#3f7a3a;color:#ffffff !important;text-decoration:none;font-weight:bold;padding:13px 26px;border-radius:999px;';
	$name = get_bloginfo( 'name' );
	$mail['subject'] = 'Welcome to ' . $name . ' – set your password';
	$mail['message'] = '<h2 style="margin:0 0 12px;color:#2f5f2c;font-size:22px;">Welcome, ' . esc_html( $user->user_login ) . '!</h2>'
		. '<p style="margin:0 0 16px;">Thank you for joining ' . esc_html( $name ) . '. Your username is <strong>' . esc_html( $user->user_login ) . '</strong>.</p>'
		. '<p style="margin:0 0 22px;">To finish, choose your password:</p>'
		. '<p style="margin:0 0 26px;"><a href="' . esc_url( $set ) . '" style="' . $btn . '">Set your password</a></p>'
		. '<p style="margin:0 0 8px;font-size:14px;color:#5d685b;">Next step: <a href="' . esc_url( home_url( '/pricing-plan/' ) ) . '" style="color:#2f5f2c;font-weight:bold;">choose a plan and list your practice</a> &ndash; there is a free plan.</p>'
		. '<p style="margin:0;font-size:13px;color:#8a9387;">If the button does not work, copy this link into your browser:<br><span style="word-break:break-all;">' . esc_html( $set ) . '</span></p>';
	$mail['headers'] = 'Content-Type: text/html; charset=UTF-8';
	return $mail;
}

add_filter( 'wp_new_user_notification_email_admin', 'htn_new_user_email_admin', 10, 3 );
function htn_new_user_email_admin( $mail, $user, $blogname ) {
	if ( ! htn_is_active() ) {
		return $mail;
	}
	$mail['subject'] = 'New user registration: ' . $user->user_login;
	$mail['message'] = '<h2 style="margin:0 0 12px;color:#2f5f2c;font-size:22px;">New user registration</h2>'
		. '<p style="margin:0 0 6px;"><strong>Username:</strong> ' . esc_html( $user->user_login ) . '</p>'
		. '<p style="margin:0 0 20px;"><strong>E-mail:</strong> ' . esc_html( $user->user_email ) . '</p>'
		. '<p style="margin:0;"><a href="' . esc_url( admin_url( 'user-edit.php?user_id=' . $user->ID ) ) . '" style="color:#2f5f2c;font-weight:bold;">Open the user in WordPress</a></p>';
	$mail['headers'] = 'Content-Type: text/html; charset=UTF-8';
	return $mail;
}

/* The text of a ListingPro message: the white card if there is one, without the old logo. */
function htn_mail_inner( $html ) {
	$inner = '';
	if ( class_exists( 'DOMDocument' ) ) {
		$doc  = new DOMDocument();
		$prev = libxml_use_internal_errors( true );
		$doc->loadHTML( '<?xml encoding="utf-8"?><div id="htn-root">' . $html . '</div>' );
		libxml_clear_errors();
		libxml_use_internal_errors( $prev );
		$xp    = new DOMXPath( $doc );
		$logos = htn_mail_old_logos();
		$text  = '';
		foreach ( iterator_to_array( $xp->query( '//img | //text()' ) ) as $n ) {
			if ( XML_TEXT_NODE === $n->nodeType ) {
				$text .= trim( $n->nodeValue );
				continue;
			}
			$img = $n;
			if ( ! $img->parentNode ) {
				continue;
			}
			// Logos and spacer images go; pictures inside the text stay. An image before any text is the old header logo.
			$src  = strtolower( $img->getAttribute( 'src' ) );
			$file = basename( (string) wp_parse_url( $src, PHP_URL_PATH ) );
			if ( '' === $text || false !== strpos( $src, 'logo' ) || 'image' === strtolower( $img->getAttribute( 'alt' ) ) || ( $file && in_array( $file, $logos, true ) ) ) {
				$parent = $img->parentNode;
				if ( $parent && 'a' === strtolower( $parent->nodeName ) && 1 === $parent->childNodes->length ) {
					$parent->parentNode->removeChild( $parent );
				} else {
					$parent->removeChild( $img );
				}
			}
		}
		$cards = $xp->query( '//div[contains(translate(@style,"FEF ","fef"),"background:#fff")]' );
		$node  = $cards->length ? $cards->item( 0 ) : $doc->getElementById( 'htn-root' );
		foreach ( $node->childNodes as $c ) {
			$inner .= $doc->saveHTML( $c );
		}
	}
	if ( '' === trim( wp_strip_all_tags( $inner ) ) ) {
		$inner = preg_replace( '#<a[^>]*>\s*<img[^>]*>\s*</a>#i', '', $html, 1 );
	}
	// Theme colours instead of ListingPro blue; no fixed widths.
	$inner = preg_replace( '/color:\s*#2a6ad4/i', 'color:#2f5f2c', $inner );
	$inner = preg_replace( '/width:\s*45%;?/i', '', $inner );
	$inner = preg_replace( '/<a(?![^>]*\bstyle=)/i', '<a style="color:#2f5f2c;font-weight:bold;"', $inner );
	return $inner;
}

/** File names of the logos ListingPro and WordPress put in e-mails (theme options, custom logo, site icon). */
function htn_mail_old_logos() {
	static $files = null;
	if ( null !== $files ) {
		return $files;
	}
	$files = array();
	$urls  = array();
	global $listingpro_options;
	foreach ( (array) $listingpro_options as $k => $v ) {
		if ( false === stripos( (string) $k, 'logo' ) ) {
			continue;
		}
		if ( is_array( $v ) && ! empty( $v['url'] ) ) {
			$urls[] = $v['url'];
		} elseif ( is_string( $v ) && preg_match( '#^https?://#', $v ) ) {
			$urls[] = $v;
		}
	}
	foreach ( array( get_theme_mod( 'custom_logo' ), get_option( 'site_icon' ) ) as $att ) {
		if ( $att ) {
			$urls[] = (string) wp_get_attachment_url( (int) $att );
		}
	}
	foreach ( $urls as $u ) {
		$f = strtolower( basename( (string) wp_parse_url( $u, PHP_URL_PATH ) ) );
		if ( $f && false === strpos( $f, 'email-logo' ) ) {
			$files[] = $f;
		}
	}
	return $files;
}

function htn_mail_wrap( $inner ) {
	$logo = HTN_URL . 'assets/img/email-logo.png';
	$home = home_url( '/' );
	$name = get_bloginfo( 'name' );
	return '<!DOCTYPE html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="color-scheme" content="light only"><title>' . esc_html( $name ) . '</title></head>'
		. '<body class="htn-mail" style="margin:0;padding:0;background:#f4efe3;">'
		. '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#f4efe3;"><tr><td align="center" style="padding:28px 12px;">'
		. '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:600px;">'
		. '<tr><td align="center" style="padding:6px 0 22px;"><a href="' . esc_url( $home ) . '" style="text-decoration:none;"><img src="' . esc_url( $logo ) . '" width="300" alt="' . esc_attr( $name ) . '" style="display:block;width:300px;max-width:80%;height:auto;border:0;"></a></td></tr>'
		. '<tr><td style="background:#ffffff;border:1px solid #e6dfcc;border-radius:16px;padding:32px 30px;font-family:Helvetica,Arial,sans-serif;font-size:15px;line-height:1.6;color:#2b3a2a;">'
		. '<div style="height:4px;width:56px;background:#c99a3c;border-radius:4px;margin:0 0 22px;"></div>'
		. $inner
		. '</td></tr>'
		. '<tr><td align="center" style="padding:22px 10px 0;font-family:Helvetica,Arial,sans-serif;font-size:12px;line-height:1.6;color:#6b7566;">'
		. '<a href="' . esc_url( $home ) . '" style="color:#2f5f2c;font-weight:bold;text-decoration:none;">' . esc_html( wp_parse_url( $home, PHP_URL_HOST ) ) . '</a><br>Ireland&#8217;s holistic wellness directory'
		. '</td></tr></table></td></tr></table></body></html>';
}

/* wp-admin: hide ListingPro's advertising notices (bundle deals, SEO Repair Kit offers). Other notices stay. */
add_action( 'admin_footer', 'htn_hide_lp_ads' );
function htn_hide_lp_ads() {
	?>
	<script>
	(function () {
		var ads = /Lifetime Bundle Deals|Exclusive Offer for ListingPro|LISTINGPRO-LIFETIME|SEO Repair Kit|ULTIMATE PRO BUNDLE/i;
		function sweep() {
			document.querySelectorAll('.notice, .updated, .error, .update-nag, div[class*="notice"]').forEach(function (n) {
				if (ads.test(n.textContent) || n.querySelector('img[src*="bundle"], img[src*="seo-repair"]')) {
					n.remove();
				}
			});
		}
		sweep();
		document.addEventListener('DOMContentLoaded', sweep);
		setTimeout(sweep, 800);
	})();
	</script>
	<?php
}

/*
 * Category and location pages of the directory: one H1, a short introduction and SEO title/description.
 * A term description written in wp-admin replaces the built-in text.
 */
function htn_tax_intros() {
	return array(
		'massage'          => 'Find massage therapists across Ireland offering holistic, deep tissue, Swedish, Indian head and hot stone massage. Massage eases muscle tension, supports better sleep and helps the body recover from everyday stress.',
		'reiki'            => 'Find Reiki practitioners and Reiki teachers across Ireland. Reiki is a gentle, hands-on energy healing practice used for deep relaxation, stress relief and emotional balance, with sessions in person or at a distance.',
		'counselling'      => 'Find counsellors across Ireland for one-to-one support with anxiety, stress, grief, relationships and life changes. Compare approaches, read about each counsellor and contact them directly.',
		'yoga'             => 'Find yoga teachers, studios and retreats across Ireland – from gentle and yin yoga to vinyasa, hatha and yoga for beginners. Classes, workshops and private sessions near you.',
		'meditation'       => 'Find meditation and mindfulness teachers across Ireland. Guided meditation, mindfulness courses and sound meditations to calm the mind, reduce stress and build a lasting practice.',
		'coaching'         => 'Find life coaches, wellness coaches and mindset coaches across Ireland. Coaching helps you set clear goals, build confidence and make lasting changes in work, health and relationships.',
		'beauty-spa'       => 'Find holistic beauty therapists, spas and natural skincare treatments across Ireland – facials, body treatments and spa days that care for body and mind.',
		'reflexology'      => 'Find reflexologists across Ireland. Reflexology is a gentle therapy that works on points of the feet, hands and ears to support relaxation, circulation and overall wellbeing, including during pregnancy.',
		'shamanism'        => 'Find shamanic practitioners and teachers across Ireland offering shamanic healing, soul retrieval, drumming circles and training in traditional shamanic practices.',
		'hypnotherapist'   => 'Find hypnotherapists across Ireland for help with anxiety, phobias, sleep, weight management and quitting smoking. Hypnotherapy uses guided relaxation and focused attention to support change.',
		'psychotherapist'  => 'Find psychotherapists across Ireland offering integrative, humanistic and body-centred psychotherapy for anxiety, depression, trauma and relationship difficulties.',
		'mediumship'       => 'Find mediums, psychics and spiritual readers across Ireland offering readings, mediumship demonstrations and development circles.',
		'card-readings'    => 'Find tarot, oracle and angel card readers across Ireland for guidance readings in person, by phone or online.',
		'homeopathy'       => 'Find homeopaths across Ireland offering individual consultations and natural remedies for the whole family.',
		'aromatherapy'     => 'Find aromatherapists across Ireland using essential oils in massage, blends and treatments to relax, uplift and support wellbeing.',
		'herbalist'        => 'Find herbalists and natural medicine practitioners across Ireland offering herbal consultations and plant-based remedies.',
		'energy-healing'   => 'Find energy healers across Ireland – energy clearing, vibrational healing, integrated energy therapy and distance healing sessions to restore balance.',
		'nutrition'        => 'Find nutritional therapists and nutrition coaches across Ireland for personalised advice on diet, weight, energy and gut health.',
		'angels-healing'   => 'Find angel healing practitioners across Ireland offering angelic Reiki, angel healing sessions and angel card guidance.',
		'bio-energy'       => 'Find bio-energy healers across Ireland. Bio-energy therapy works with the body\'s energy field to ease stress and support natural healing.',
		'wellness-centers' => 'Find holistic and wellness centres across Ireland offering a range of therapies, classes and workshops under one roof.',
		'naturopathy'      => 'Find naturopaths across Ireland offering natural, whole-person approaches to health, nutrition and lifestyle.',
		'acupuncture'      => 'Find acupuncturists across Ireland offering traditional Chinese medicine, acupuncture, cupping and moxibustion for pain, stress and fertility support.',
		'past-life-regression' => 'Find past life regression therapists across Ireland using guided hypnosis to explore past lives and their influence today.',
		'kinesiology'      => 'Find kinesiologists across Ireland, including systematic kinesiology and Bowen technique, using gentle muscle testing to find and ease imbalances.',
		'physiotherapy'    => 'Find holistic physiotherapists and bodywork clinics across Ireland for pain, injury and posture.',
		'nlp'              => 'Find NLP practitioners and coaches across Ireland using neuro-linguistic programming to change habits, beliefs and patterns.',
		'access-bars'      => 'Find Access Bars practitioners across Ireland. Access Bars is a gentle hands-on process that helps release stress and limiting thoughts.',
		'thetahealing'     => 'Find ThetaHealing practitioners across Ireland working with beliefs and meditation for emotional and spiritual healing.',
		'birth-pregnancy'  => 'Find holistic pregnancy and birth support across Ireland – doulas, hypnobirthing, pregnancy massage and reflexology.',
		'acupressure'      => 'Find acupressure and EFT practitioners across Ireland using gentle pressure points to ease stress and tension.',
		'breathwork'       => 'Find breathwork facilitators across Ireland – conscious connected breathing, holotropic and transformational breathwork sessions.',
		'sound-healing'    => 'Find sound healers across Ireland offering sound baths, gong baths and singing bowl sessions for deep relaxation.',
		'feng-shui'        => 'Find Feng Shui consultants across Ireland to bring balance and good energy to your home and workplace.',
	);
}

function htn_tax_heading( $term ) {
	$name = html_entity_decode( $term->name, ENT_QUOTES, 'UTF-8' );
	if ( 'location' === $term->taxonomy ) {
		return 'ireland' === $term->slug ? 'Holistic Therapists in Ireland' : 'Holistic Therapists in ' . $name;
	}
	$plain = array( 'coaching', 'beauty-spa', 'yoga', 'meditation', 'counselling', 'massage', 'shops', 'wellness-centers', 'nutrition', 'physiotherapy', 'birth-pregnancy' );
	if ( 'therapist' === $term->slug ) {
		return 'Holistic Therapists in Ireland';
	}
	return in_array( $term->slug, $plain, true ) ? $name . ' in Ireland' : $name . ' Practitioners in Ireland';
}

function htn_tax_text( $term ) {
	$own = trim( wp_strip_all_tags( (string) $term->description ) );
	if ( mb_strlen( $own ) >= 60 ) {
		return $own;
	}
	$map = htn_tax_intros();
	if ( isset( $map[ $term->slug ] ) ) {
		return $map[ $term->slug ];
	}
	$name = html_entity_decode( $term->name, ENT_QUOTES, 'UTF-8' );
	if ( 'location' === $term->taxonomy ) {
		return 'Find holistic therapists, healers and wellness practitioners in ' . $name . ' – Reiki, massage, reflexology, counselling, yoga and more. Browse local practitioners and contact them directly.';
	}
	return 'Find ' . $name . ' practitioners across Ireland. Browse profiles, compare services and contact practitioners directly on Holistic Therapists Ireland.';
}

function htn_is_dir_tax() {
	return is_tax( array( 'listing-category', 'location' ) );
}

add_filter( 'rank_math/frontend/title', function ( $title ) {
	if ( htn_is_dir_tax() && htn_is_active() ) {
		$t = get_queried_object();
		if ( $t && ! get_term_meta( $t->term_id, 'rank_math_title', true ) ) {
			return htn_tax_heading( $t ) . ' | Holistic Therapists Ireland';
		}
	}
	return $title;
}, 20 );

add_filter( 'rank_math/frontend/description', function ( $desc ) {
	if ( htn_is_dir_tax() && htn_is_active() ) {
		$t = get_queried_object();
		if ( $t && ! get_term_meta( $t->term_id, 'rank_math_description', true ) ) {
			$d = htn_tax_text( $t );
			return mb_strlen( $d ) > 158 ? rtrim( mb_substr( $d, 0, 155 ), " ,.;–-" ) . '…' : $d;
		}
	}
	return $desc;
}, 20 );

add_filter( 'htn_page_html', 'htn_tax_intro_inject' );
function htn_tax_intro_inject( $html ) {
	if ( ! htn_is_dir_tax() || false !== strpos( $html, 'htn-tax-intro' ) ) {
		return $html;
	}
	$t      = get_queried_object();
	$anchor = '<div class="post-with-map-container pull-left">';
	$pos    = strpos( $html, $anchor );
	if ( ! $t || false === $pos ) {
		return $html;
	}
	$count = (int) $t->count;
	$block = '<div class="htn-tax-intro"><h1 class="htn-h1-keep">' . esc_html( htn_tax_heading( $t ) ) . '</h1><p>' . esc_html( htn_tax_text( $t ) ) . '</p>'
		. ( $count ? '<p class="htn-tax-intro__count">' . esc_html( $count . ' ' . _n( 'practitioner', 'practitioners', $count ) . ' listed' ) . ' &middot; <a href="' . esc_url( home_url( '/pricing-plan/' ) ) . '">List your practice free</a></p>' : '' )
		. ( function_exists( 'htn_places_links_for_term' ) ? htn_places_links_for_term( $t ) : '' )
		. '</div>';
	return substr_replace( $html, $block, $pos + strlen( $anchor ), 0 );
}

/* MailPoet auto-resume moved to its own plugin (ravxvx/mailpoet-auto-resum). Clean up the old schedule. */
add_action( 'init', function () {
	if ( wp_next_scheduled( 'htn_mailpoet_autoresume' ) ) {
		wp_clear_scheduled_hook( 'htn_mailpoet_autoresume' );
	}
} );

/**
 * Listing contact form ("Contact owner") on listings that are still owned by an administrator
 * (i.e. not yet claimed): deliver the enquiry to the practitioner's own listing e-mail,
 * with a blind copy to the original admin recipient so the site owner still sees the lead.
 */
add_filter( 'wp_mail', 'htn_route_unclaimed_listing_leads', 20 );
function htn_route_unclaimed_listing_leads( $args ) {
	if ( ! wp_doing_ajax() || empty( $_POST['action'] ) || 'listingpro_contactowner' !== $_POST['action'] || empty( $_POST['formData'] ) ) { // phpcs:ignore
		return $args;
	}
	$form = array();
	parse_str( (string) wp_unslash( $_POST['formData'] ), $form ); // phpcs:ignore
	$post_id = ! empty( $form['post_id'] ) ? (int) $form['post_id'] : 0;
	if ( ! $post_id && ! empty( $form['post_url'] ) ) {
		$post_id = url_to_postid( esc_url_raw( $form['post_url'] ) );
	}
	if ( ! $post_id && ! empty( $form['post_title'] ) ) {
		$p       = get_page_by_title( sanitize_text_field( $form['post_title'] ), OBJECT, 'listing' ); // phpcs:ignore
		$post_id = $p ? $p->ID : 0;
	}
	if ( ! $post_id || 'listing' !== get_post_type( $post_id ) ) {
		return $args;
	}
	$author = (int) get_post_field( 'post_author', $post_id );
	if ( ! $author || ! user_can( $author, 'manage_options' ) ) {
		return $args; // Claimed / owned by a practitioner: leave ListingPro's routing alone.
	}
	$opts  = get_post_meta( $post_id, 'lp_listingpro_options', true );
	$email = is_array( $opts ) && ! empty( $opts['email'] ) ? sanitize_email( $opts['email'] ) : '';
	if ( ! is_email( $email ) ) {
		return $args;
	}
	$orig = is_array( $args['to'] ) ? $args['to'] : array_map( 'trim', explode( ',', (string) $args['to'] ) );
	$orig = array_filter( $orig );
	$lower = array_map( 'strtolower', $orig );
	if ( in_array( strtolower( $email ), $lower, true ) ) {
		return $args;
	}
	// Only the notification meant for the listing owner (the admin author); never e.g. the enquirer's copy.
	$owner = strtolower( (string) get_the_author_meta( 'user_email', $author ) );
	if ( ! $owner || ! in_array( $owner, $lower, true ) ) {
		return $args;
	}
	$args['to'] = $email;
	$headers    = is_array( $args['headers'] ) ? $args['headers'] : ( $args['headers'] ? explode( "\n", str_replace( "\r\n", "\n", $args['headers'] ) ) : array() );
	foreach ( $orig as $o ) {
		$headers[] = 'Bcc: ' . $o;
	}
	if ( ! empty( $form['email6'] ) && is_email( $form['email6'] ) ) {
		$headers[] = 'Reply-To: ' . sanitize_email( $form['email6'] );
	}
	$args['headers'] = $headers;
	$note = '<div style="margin:22px 0 0;padding:16px 18px;background:#f4f1ea;border-left:4px solid #3b6b3a;border-radius:8px;font-family:Arial,sans-serif;font-size:14px;line-height:1.5;color:#222">'
		. '<strong>This enquiry came to you through Holistic Therapists Ireland.</strong><br>Your free listing is not claimed yet. Claim it in a minute to add your own photos, prices and opening hours, and to see how many people view it each month: '
		. '<a href="' . esc_url( get_permalink( $post_id ) ) . '" style="color:#3b6b3a;font-weight:bold">claim my listing</a>.</div>';
	$msg = (string) $args['message'];
	$args['message'] = false !== stripos( $msg, '</body>' ) ? preg_replace( '#</body>#i', $note . '</body>', $msg, 1 ) : $msg . $note;
	return $args;
}

/**
 * Readable text inside the green "Claim this listing" box on listing pages (theme CSS overrides the inline colours).
 */
add_action( 'wp_head', 'htn_claim_box_css', 99 );
function htn_claim_box_css() {
	if ( ! is_singular( 'listing' ) ) {
		return;
	}
	echo '<style id="htn-claim-box">'
		. 'html body div[style*="#3b6b3a,#2c5230"][style*="border-radius:12px"][style*="padding:24px"][style*="linear-gradient"]{background:linear-gradient(135deg,#3b6b3a,#2c5230)!important;color:#fff!important}'
		. 'html body div[style*="#3b6b3a,#2c5230"][style*="border-radius:12px"][style*="padding:24px"][style*="linear-gradient"] p,html body div[style*="#3b6b3a,#2c5230"][style*="border-radius:12px"][style*="padding:24px"][style*="linear-gradient"] li,html body div[style*="#3b6b3a,#2c5230"][style*="border-radius:12px"][style*="padding:24px"][style*="linear-gradient"] strong,html body div[style*="#3b6b3a,#2c5230"][style*="border-radius:12px"][style*="padding:24px"][style*="linear-gradient"] span,html body div[style*="#3b6b3a,#2c5230"][style*="border-radius:12px"][style*="padding:24px"][style*="linear-gradient"] ul{color:#fff!important;font-weight:500}'
		. 'html body div[style*="#3b6b3a,#2c5230"][style*="border-radius:12px"][style*="padding:24px"][style*="linear-gradient"] h2,html body.htn-natural .post-detail-content div[style*="#3b6b3a,#2c5230"][style*="border-radius:12px"][style*="padding:24px"][style*="linear-gradient"] h2{color:#fff!important;font-weight:700!important}'
		. 'html body div[style*="#3b6b3a,#2c5230"][style*="border-radius:12px"][style*="padding:24px"][style*="linear-gradient"] a,html body div[style*="#3b6b3a,#2c5230"][style*="border-radius:12px"][style*="padding:24px"][style*="linear-gradient"] p a{color:#ffd76a!important;text-decoration:underline}'
		. 'html body div[style*="#3b6b3a,#2c5230"][style*="border-radius:12px"][style*="padding:24px"][style*="linear-gradient"] li::marker{color:#fff}'
		. '</style>';
}

/**
 * Unclaimed listings (still owned by an administrator): phone and e-mail are shown behind
 * "Show number" / "Show email" buttons; each reveal is counted per listing (post meta
 * htn_reveal_phone / htn_reveal_email, plus a per-month log) so the owner can be told how
 * much interest the listing gets. Counts appear as a column in the admin listing list.
 */
function htn_listing_is_unclaimed( $post_id ) {
	$author = (int) get_post_field( 'post_author', $post_id );
	return $author && user_can( $author, 'manage_options' );
}
add_action( 'wp_footer', 'htn_reveal_contact_script', 99 );
function htn_reveal_contact_script() {
	if ( ! is_singular( 'listing' ) || current_user_can( 'manage_options' ) ) {
		return;
	}
	$id = get_queried_object_id();
	if ( ! htn_listing_is_unclaimed( $id ) ) {
		return;
	}
	$o     = get_post_meta( $id, 'lp_listingpro_options', true );
	$phone = is_array( $o ) && ! empty( $o['phone'] ) ? (string) $o['phone'] : '';
	$email = is_array( $o ) && ! empty( $o['email'] ) ? (string) $o['email'] : '';
	if ( ! $phone && ! $email ) {
		return;
	}
	$data = array(
		'id'    => $id,
		'phone' => $phone,
		'email' => $email,
		'ajax'  => admin_url( 'admin-ajax.php' ),
	);
	?>
<style>.htn-reveal{display:inline-flex;align-items:center;gap:6px;background:#3b6b3a;color:#fff!important;border:0;border-radius:999px;padding:6px 14px;font:600 14px/1.2 inherit;cursor:pointer;text-decoration:none!important;vertical-align:middle}.htn-reveal:hover{background:#2c5230}</style>
<script>
(function(){
var D=<?php echo wp_json_encode( $data ); ?>;
var digits=function(s){return (s||'').replace(/\D/g,'');};
var pd=digits(D.phone), pk=pd.slice(-7), em=(D.email||'').toLowerCase();
function count(kind){try{var f=new FormData();f.append('action','htn_reveal');f.append('id',D.id);f.append('kind',kind);f.append('nonce',D.nonce);navigator.sendBeacon?navigator.sendBeacon(D.ajax,f):fetch(D.ajax,{method:'POST',body:f,credentials:'same-origin'});}catch(e){}}
function btn(kind,orig){
  var b=document.createElement('button');b.type='button';b.className='htn-reveal';
  b.textContent=kind==='phone'?'📞 Show number':'✉️ Show email';
  b.addEventListener('click',function(ev){ev.preventDefault();ev.stopPropagation();
    document.querySelectorAll('.htn-reveal[data-k="'+kind+'"]').forEach(function(x){x.replaceWith(x._orig);});
    count(kind);});
  b.setAttribute('data-k',kind);b._orig=orig;return b;
}
function run(){
  var root=document.body;
  document.querySelectorAll('a[href^="tel:"],a[href^="mailto:"]').forEach(function(a){
    var h=a.getAttribute('href');
    if(pk&&h.indexOf('tel:')===0&&digits(h).slice(-7)===pk){a.replaceWith(btn('phone',a));}
    else if(em&&h.toLowerCase()==='mailto:'+em){a.replaceWith(btn('email',a));}
  });
  var w=document.createTreeWalker(root,NodeFilter.SHOW_TEXT,null),n,list=[];
  while((n=w.nextNode())){var p=n.parentNode;if(!p||/SCRIPT|STYLE|TEXTAREA|BUTTON/.test(p.nodeName)||p.closest('.htn-reveal'))continue;
    var t=n.nodeValue;if((em&&t.toLowerCase().indexOf(em)>-1)||(D.phone&&t.indexOf(D.phone)>-1))list.push(n);}
  list.forEach(function(n){
    var t=n.nodeValue,kind,val,i;
    if(em&&(i=t.toLowerCase().indexOf(em))>-1){kind='email';val=t.substr(i,em.length);}else{kind='phone';val=D.phone;i=t.indexOf(val);}
    var frag=document.createDocumentFragment();frag.appendChild(document.createTextNode(t.slice(0,i)));
    frag.appendChild(btn(kind,document.createTextNode(val)));frag.appendChild(document.createTextNode(t.slice(i+val.length)));
    n.replaceWith(frag);
  });
}
if(document.readyState!=='loading')run();else document.addEventListener('DOMContentLoaded',run);
})();
</script>
	<?php
}
add_action( 'wp_ajax_htn_reveal', 'htn_reveal_count' );
add_action( 'wp_ajax_nopriv_htn_reveal', 'htn_reveal_count' );
function htn_reveal_count() {
	$id   = isset( $_POST['id'] ) ? (int) $_POST['id'] : 0; // phpcs:ignore
	$kind = isset( $_POST['kind'] ) && 'email' === $_POST['kind'] ? 'email' : 'phone'; // phpcs:ignore
	if ( ! $id || 'listing' !== get_post_type( $id ) ) { // phpcs:ignore -- no nonce: pages may be served from page cache; abuse is limited per IP below
		wp_die( '', '', array( 'response' => 204 ) );
	}
	$ua = strtolower( (string) ( $_SERVER['HTTP_USER_AGENT'] ?? '' ) ); // phpcs:ignore
	if ( preg_match( '/bot|crawl|spider|slurp|preview/', $ua ) ) {
		wp_die( '', '', array( 'response' => 204 ) );
	}
	$key = 'htn_rv_' . md5( $id . $kind . ( $_SERVER['REMOTE_ADDR'] ?? '' ) ); // phpcs:ignore
	if ( ! get_transient( $key ) ) {
		set_transient( $key, 1, DAY_IN_SECONDS );
		update_post_meta( $id, 'htn_reveal_' . $kind, (int) get_post_meta( $id, 'htn_reveal_' . $kind, true ) + 1 );
		$log = get_post_meta( $id, 'htn_reveal_log', true );
		$log = is_array( $log ) ? $log : array();
		$m   = gmdate( 'Y-m' );
		$log[ $m ][ $kind ] = ( $log[ $m ][ $kind ] ?? 0 ) + 1;
		update_post_meta( $id, 'htn_reveal_log', $log );
	}
	wp_die( '', '', array( 'response' => 204 ) );
}
add_filter( 'manage_listing_posts_columns', function ( $c ) {
	$c['htn_reveals'] = 'Contact clicks';
	return $c;
}, 9999 );
add_action( 'manage_listing_posts_custom_column', function ( $col, $id ) {
	if ( 'htn_reveals' === $col ) {
		echo '📞 ' . (int) get_post_meta( $id, 'htn_reveal_phone', true ) . ' · ✉️ ' . (int) get_post_meta( $id, 'htn_reveal_email', true );
	}
}, 10, 2 );

/**
 * LiteSpeed Cache settings tuned for this site (applied once per version):
 * - public pages cached for 8 hours, so the nonces ListingPro prints in pages
 *   (contact form, reviews) are always still valid when a cached copy is served;
 * - front page 8 hours; logged-in users are never served cached pages;
 * - no CSS/JS optimisation (keeps the theme and HT Neon untouched).
 */
add_action( 'init', 'htn_tune_litespeed_cache', 5 );
function htn_tune_litespeed_cache() {
	if ( ! defined( 'LSCWP_V' ) || get_option( 'htn_lscache_tuned' ) === '2' ) {
		return;
	}
	$set = array(
		'cache'              => true,
		'cache-priv'         => true,
		'cache-commenter'    => true,
		'cache-rest'         => false,
		'cache-page_login'   => true,
		'cache-ttl_pub'      => 28800,
		'cache-ttl_frontpage'=> 28800,
		'cache-ttl_feed'     => 28800,
		'cache-ttl_rest'     => 28800,
		'cache-browser'      => false,
		'optm-css_min'       => false,
		'optm-css_comb'      => false,
		'optm-js_min'        => false,
		'optm-js_comb'       => false,
		'optm-html_min'      => false,
		'optm-qs_rm'         => false,
		'guest'              => false,
		'esi'                => false,
		'cache-exc'          => array( '/my-account', '/dashboard', '/checkout', '/cart', '/login', '/pricing-plan', '/submit-listing', '/add-listing' ),
	);
	foreach ( $set as $k => $v ) {
		update_option( 'litespeed.conf.' . $k, $v );
	}
	update_option( 'htn_lscache_tuned', '2' );
	if ( has_action( 'litespeed_purge_all' ) ) {
		do_action( 'litespeed_purge_all' );
	}
}

/**
 * Listings created by the site (still owned by an administrator, not yet claimed) never expire.
 * ListingPro expires listings in its daily cron with a direct SQL update (no status hooks fire),
 * so right after that cron (and once a day as a safety net) any expired listing that is still
 * owned by an administrator is put back to "publish". Claimed listings keep their plan's duration.
 */
add_action( 'lp_daily_cron_listings', 'htn_restore_unclaimed_listings', 99 );
add_action( 'init', function () {
	if ( ! get_transient( 'htn_restore_unclaimed_check' ) ) {
		set_transient( 'htn_restore_unclaimed_check', 1, 6 * HOUR_IN_SECONDS );
		htn_restore_unclaimed_listings();
	}
}, 99 );
function htn_restore_unclaimed_listings() {
	global $wpdb;
	$admins = get_users( array( 'role' => 'administrator', 'fields' => 'ID' ) );
	if ( empty( $admins ) ) {
		return;
	}
	$ids = $wpdb->get_col( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'listing' AND post_status = 'expired' AND post_author IN (" . implode( ',', array_map( 'intval', $admins ) ) . ')' ); // phpcs:ignore
	foreach ( $ids as $id ) {
		$o = get_post_meta( $id, 'lp_listingpro_options', true );
		if ( is_array( $o ) && ! empty( $o['claimed_section'] ) && 'not_claimed' === $o['claimed_section'] && '0' === (string) get_post_meta( $id, 'claimed', true ) && get_post_field( 'post_date', $id ) >= '2026-12-20' ) {
			$wpdb->update( $wpdb->posts, array( 'post_status' => 'publish' ), array( 'ID' => (int) $id ) ); // phpcs:ignore
			clean_post_cache( (int) $id );
		}
	}
}

/**
 * Search: when a visitor types a therapy name (e.g. "Counselling", "reiki", "counsellor")
 * into the keyword box without picking a category, ListingPro only matches tags. Map the
 * typed text to the matching listing category and redirect to the category search.
 */
add_action( 'template_redirect', 'htn_keyword_to_category_search', 2 );
function htn_keyword_to_category_search() {
	if ( is_admin() || empty( $_GET['post_type'] ) || 'listing' !== $_GET['post_type'] || ! isset( $_GET['select'] ) ) { // phpcs:ignore
		return;
	}
	if ( ! empty( $_GET['lp_s_cat'] ) ) { // phpcs:ignore
		return;
	}
	$q = strtolower( trim( sanitize_text_field( wp_unslash( $_GET['select'] ) ) ) ); // phpcs:ignore
	if ( '' === $q || strlen( $q ) < 3 ) {
		return;
	}
	$aliases = array(
		'counsellor' => 'counselling', 'counselor' => 'counselling', 'counseling' => 'counselling', 'therapist' => 'counselling',
		'psychotherapy' => 'psychotherapist', 'psychologist' => 'psychotherapist',
		'reflexologist' => 'reflexology', 'masseuse' => 'massage', 'shaman' => 'shamanism', 'shamanic' => 'shamanism',
		'kinesiologist' => 'kinesiology', 'hypnotherapy' => 'hypnotherapist', 'hypnosis' => 'hypnotherapist',
		'bioenergy' => 'bio-energy', 'bio energy' => 'bio-energy', 'acupuncturist' => 'acupuncture',
		'craniosacral' => 'craniosacral', 'cranio sacral' => 'craniosacral', 'sound bath' => 'sound healing',
		'nutritionist' => 'nutrition', 'herbal' => 'herbalist',
	);
	$norm  = function ( $s ) {
		return trim( preg_replace( '/[^a-z0-9]+/', ' ', strtolower( html_entity_decode( $s ) ) ) );
	};
	$qn    = $norm( $q );
	$qn    = isset( $aliases[ $qn ] ) ? $aliases[ $qn ] : $qn;
	$terms = get_terms( array( 'taxonomy' => 'listing-category', 'hide_empty' => true ) );
	if ( is_wp_error( $terms ) || ! $terms ) {
		return;
	}
	$best = null;
	foreach ( $terms as $t ) {
		$n = $norm( $t->name );
		$s = $norm( str_replace( '-', ' ', $t->slug ) );
		if ( $qn === $n || $qn === $s || rtrim( $qn, 's' ) === rtrim( $n, 's' ) ) {
			$best = $t;
			break;
		}
		if ( ! $best && strlen( $qn ) >= 5 && ( 0 === strpos( $n, $qn ) || 0 === strpos( $s, $qn ) ) ) {
			$best = $t;
		}
	}
	if ( ! $best ) {
		return;
	}
	$args = array_map( 'sanitize_text_field', wp_unslash( $_GET ) ); // phpcs:ignore
	$args['lp_s_cat'] = $best->term_id;
	$args['select']   = '';
	wp_safe_redirect( add_query_arg( $args, home_url( '/' ) ), 302 );
	exit;
}

/** Initials monogram (data URI SVG) used as listing logo when none was uploaded. */
function htn_listing_monogram_uri( $title ) {
	$t     = html_entity_decode( wp_strip_all_tags( (string) $title ), ENT_QUOTES, 'UTF-8' );
	$t     = preg_split( '/\s+[–—-]\s+/u', $t )[0];
	$stop  = array( 'the', 'and', 'of', 'a', 'an', 'for', 'with', 'by', '&' );
	$words = array_values( array_filter( preg_split( '/[\s\/]+/u', $t ), function ( $w ) use ( $stop ) {
		return '' !== $w && ! in_array( strtolower( $w ), $stop, true ) && preg_match( '/^\p{L}/u', $w );
	} ) );
	$ini = '';
	foreach ( array_slice( $words, 0, 2 ) as $w ) {
		$ini .= mb_strtoupper( mb_substr( $w, 0, 1 ) );
	}
	if ( '' === $ini ) {
		$ini = 'HT';
	}
	$svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 200 200"><defs><linearGradient id="g" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#4a7d47"/><stop offset="1" stop-color="#2c5230"/></linearGradient></defs>'
		. '<rect width="200" height="200" fill="url(#g)"/>'
		. '<g fill="none" stroke="#e3b75a" stroke-width="2.2" stroke-linejoin="round" opacity=".95" transform="translate(100 150)"><path d="M0 0c-6-9-6-19 0-27 6 8 6 18 0 27z"/><path d="M-3 1c-10-3-16-10-17-20 9 1 15 8 17 20z"/><path d="M3 1c10-3 16-10 17-20-9 1-15 8-17 20z"/></g>'
		. '<text x="100" y="112" text-anchor="middle" font-family="Georgia, \'Times New Roman\', serif" font-size="' . ( mb_strlen( $ini ) > 1 ? 64 : 76 ) . '" fill="#fff" letter-spacing="2">' . esc_html( $ini ) . '</text></svg>';
	return 'data:image/svg+xml;base64,' . base64_encode( $svg );
}

/* ---------- SEO polish (3.34.0) ---------- */

// Titles: drop the brand suffix when it would push the title past ~65 characters (Google truncates).
add_filter( 'rank_math/frontend/title', function ( $title ) {
	if ( mb_strlen( $title ) > 65 ) {
		$short = preg_replace( '/\s*[|\-–]\s*Holistic Therapists Ireland\s*$/u', '', $title );
		if ( $short && $short !== $title ) {
			return $short;
		}
	}
	return $title;
}, 99 );

// Descriptions: pad very short listing descriptions, trim long ones at a word boundary.
add_filter( 'rank_math/frontend/description', function ( $desc ) {
	$desc = trim( (string) $desc );
	if ( is_singular( 'listing' ) && mb_strlen( $desc ) < 70 ) {
		$id   = get_queried_object_id();
		$name = wp_strip_all_tags( get_the_title( $id ) );
		$loc  = wp_get_post_terms( $id, 'location', array( 'fields' => 'names' ) );
		$where = ( ! is_wp_error( $loc ) && $loc ) ? ' in ' . $loc[0] : ' in Ireland';
		// Prefer the listing's own words; fall back to name + therapy + place.
		$txt  = (string) get_post_field( 'post_content', $id );
		$txt  = preg_replace( '#<div[^>]*>\s*<h2[^>]*>\s*Is this your practice\?.*$#s', '', $txt );
		$txt  = preg_replace( '#<h[1-6][^>]*>.*?</h[1-6]>#s', ' ', $txt );
		$txt  = trim( preg_replace( '/\s+/', ' ', html_entity_decode( wp_strip_all_tags( $txt ), ENT_QUOTES ) ) );
		$cats = wp_get_post_terms( $id, 'listing-category', array( 'fields' => 'names' ) );
		$cat  = ( ! is_wp_error( $cats ) && $cats ) ? implode( ', ', array_slice( $cats, 0, 2 ) ) : 'Holistic therapy';
		if ( mb_strlen( $txt ) >= 80 && mb_strlen( $txt ) > mb_strlen( $desc ) ) {
			$desc = $txt;
		} else {
			$add  = $name . ' – ' . $cat . $where . '. See services and contact details, and get in touch directly.';
			$desc = $desc && false === stripos( $add, $desc ) ? rtrim( $desc, ' .' ) . '. ' . $add : $add;
		}
	} elseif ( is_singular( 'post' ) && mb_strlen( $desc ) < 70 ) {
		$name = wp_strip_all_tags( get_the_title( get_queried_object_id() ) );
		$desc = ( $desc ? rtrim( $desc, ' .' ) . '. ' : $name . ': ' ) . 'Holistic health tips and guidance from Holistic Therapists Ireland.';
	}
	if ( mb_strlen( $desc ) > 160 ) {
		$cut  = mb_substr( $desc, 0, 156 );
		$sp   = mb_strrpos( $cut, ' ' );
		$desc = rtrim( mb_substr( $cut, 0, $sp ?: 156 ), " ,.;:–-" ) . '…';
	}
	return $desc;
}, 99 );

// HTML fixes on buffered pages: share image fallback, missing alt text, a single <h1> on listings.
add_filter( 'htn_page_html', function ( $html ) {
	$head_end = stripos( $html, '</head>' );
	if ( false !== $head_end && ( is_singular() || is_front_page() || is_home() || is_archive() ) && false === stripos( substr( $html, 0, $head_end ), 'property="og:image"' ) ) {
		$img  = esc_url( HTN_URL . 'assets/img/og-default.jpg' );
		$meta = '<meta property="og:image" content="' . $img . '" />' . "\n" .
			'<meta property="og:image:width" content="1200" />' . "\n" .
			'<meta property="og:image:height" content="630" />' . "\n" .
			'<meta name="twitter:image" content="' . $img . '" />' . "\n";
		$html = substr_replace( $html, $meta, $head_end, 0 );
	}
	$alt  = is_singular() ? esc_attr( wp_strip_all_tags( get_the_title( get_queried_object_id() ) ) ) : '';
	$html = preg_replace( '/<img(?![^>]*\balt=)([^>]*?)(\/?)>/i', '<img alt="' . $alt . '"$1$2>', $html );
	if ( is_singular( 'listing' ) ) {
		$first = stripos( $html, '</h1>' );
		if ( false !== $first ) {
			$first += 5;
			$rest   = substr( $html, $first );
			if ( false !== stripos( $rest, '<h1' ) ) {
				$rest = preg_replace( array( '/<h1(\s|>)/i', '/<\/h1>/i' ), array( '<h2$1', '</h2>' ), $rest );
				$html = substr( $html, 0, $first ) . $rest;
			}
		}
	}
	return $html;
}, 50 );

/* =========================================================================
 * 3.35 — Remote abilities (WordPress Abilities API) for ListingPro claims.
 * Lets a connected assistant list claims and approve them (hand a listing
 * over to the person who claimed it). Administrators only.
 * ====================================================================== */

/** Claim post type used by ListingPro. */
function htn_claim_post_type() {
	foreach ( array( 'lp-claims', 'lp_claims', 'claims' ) as $pt ) {
		if ( post_type_exists( $pt ) ) {
			return $pt;
		}
	}
	return 'lp-claims';
}

/** ListingPro keeps claim details in the claim's lp_listingpro_options array. */
function htn_claim_opts( $id ) {
	$o = get_post_meta( $id, 'lp_listingpro_options', true );
	return is_array( $o ) ? $o : array();
}

/** Readable summary of one claim post. */
function htn_claim_summary( $post ) {
	$id      = (int) $post->ID;
	$o       = htn_claim_opts( $id );
	$listing = (int) ( $o['claimed_listing'] ?? 0 );
	$user_id = (int) ( $o['claimer'] ?? 0 );
	$user    = $user_id ? get_userdata( $user_id ) : false;
	$lopts   = $listing ? get_post_meta( $listing, 'lp_listingpro_options', true ) : array();
	return array(
		'claim_id'        => $id,
		'date'            => $post->post_date,
		'title'           => $post->post_title,
		'claim_status'    => (string) ( $o['claim_status'] ?? '' ),
		'listing_id'      => $listing,
		'listing_title'   => $listing ? get_the_title( $listing ) : '',
		'listing_url'     => $listing ? get_permalink( $listing ) : '',
		'listing_author'  => $listing ? (int) get_post_field( 'post_author', $listing ) : 0,
		'listing_claimed' => is_array( $lopts ) && 'claimed' === ( $lopts['claimed_section'] ?? '' ),
		'claimer'         => $user ? array( 'id' => $user->ID, 'login' => $user->user_login, 'email' => $user->user_email ) : null,
		'claimer_form'    => array(
			'name'    => trim( ( $o['claimer_fname'] ?? '' ) . ' ' . ( $o['claimer_lname'] ?? '' ) ),
			'email'   => (string) ( $o['claimer_bemail'] ?? '' ),
			'phone'   => (string) ( $o['claimer_phone'] ?? '' ),
			'details' => (string) ( $o['details'] ?? '' ),
		),
		'claim_plan'      => (int) ( $o['claim_plan'] ?? 0 ),
	);
}

/**
 * Hand a listing over to a user the way ListingPro's own "approved" claim save does
 * (save_lp_claims_meta in listingpro-plugin/inc/claims.php), minus its e-mails and
 * without overwriting the listing's public contact e-mail.
 */
function htn_assign_listing( $listing_id, $user_id, $claim_id = 0 ) {
	$before = (int) get_post_field( 'post_author', $listing_id );
	$opts   = get_post_meta( $listing_id, 'lp_listingpro_options', true );
	$fields = get_post_meta( $listing_id, 'lp_listingpro_options_fields', true );
	$update = array( 'ID' => $listing_id, 'post_author' => $user_id );
	// Drop the "Is this your practice? Claim it free" box added to unclaimed listings.
	$content = (string) get_post_field( 'post_content', $listing_id );
	$clean   = preg_replace( '#\s*<div[^>]*>\s*<h2[^>]*>\s*Is this your practice\?.*?</div>#s', '', $content );
	if ( is_string( $clean ) && $clean !== $content ) {
		$update['post_content'] = $clean;
	}
	$res    = wp_update_post( wp_slash( $update ), true );
	if ( is_wp_error( $res ) ) {
		return $res;
	}
	if ( is_array( $opts ) ) {
		$opts['claimed_section'] = 'claimed';
	}
	update_post_meta( $listing_id, 'lp_listingpro_options', $opts );
	update_post_meta( $listing_id, 'lp_listingpro_options_fields', $fields );
	update_post_meta( $listing_id, 'claimed', 1 );
	if ( function_exists( 'lp_change_listinguser_in_db' ) ) {
		lp_change_listinguser_in_db( $user_id, $listing_id, 'listing_orders' );
	}
	if ( $claim_id ) {
		$c                    = htn_claim_opts( $claim_id );
		$c['claim_status']    = 'approved';
		$c['owner']           = $user_id;
		$c['claimed_listing'] = $listing_id;
		update_post_meta( $claim_id, 'lp_listingpro_options', $c );
		if ( ! empty( $c['claim_plan'] ) ) {
			update_post_meta( $listing_id, 'plan_id', (int) $c['claim_plan'] );
		}
	}
	update_post_meta( $listing_id, '_htn_claim_approved', array( 'user' => $user_id, 'previous_author' => $before, 'claim' => $claim_id, 'time' => time() ) );
	clean_post_cache( $listing_id );
	return array( 'listing_id' => $listing_id, 'previous_author' => $before, 'new_author' => $user_id );
}

function htn_mp_sender() {
	$out = array( 'name' => get_bloginfo( 'name' ), 'address' => get_option( 'admin_email' ), 'reply_name' => get_bloginfo( 'name' ), 'reply_address' => get_option( 'admin_email' ) );
	$set = get_option( 'mailpoet_settings' );
	if ( ! is_array( $set ) ) {
		global $wpdb;
		$raw = $wpdb->get_var( "SELECT value FROM {$wpdb->prefix}mailpoet_settings WHERE name = 'sender'" );
		$snd = $raw ? maybe_unserialize( $raw ) : null;
		$raw = $wpdb->get_var( "SELECT value FROM {$wpdb->prefix}mailpoet_settings WHERE name = 'reply_to'" );
		$rep = $raw ? maybe_unserialize( $raw ) : null;
	} else {
		$snd = $set['sender'] ?? null;
		$rep = $set['reply_to'] ?? null;
	}
	if ( is_array( $snd ) && ! empty( $snd['address'] ) ) {
		$out['name'] = (string) ( $snd['name'] ?? $out['name'] );
		$out['address'] = (string) $snd['address'];
		$out['reply_name'] = $out['name'];
		$out['reply_address'] = $out['address'];
	}
	if ( is_array( $rep ) && ! empty( $rep['address'] ) ) {
		$out['reply_name'] = (string) ( $rep['name'] ?? $out['reply_name'] );
		$out['reply_address'] = (string) $rep['address'];
	}
	return $out;
}

add_action( 'wp_abilities_api_categories_init', function () {
	if ( function_exists( 'wp_register_ability_category' ) ) {
		wp_register_ability_category( 'ht-neon', array( 'label' => 'HT Neon (Holistic Therapists Ireland)', 'description' => 'Directory tools: listing claims.' ) );
	}
} );

add_action( 'wp_abilities_api_init', function () {
	if ( ! function_exists( 'wp_register_ability' ) ) {
		return;
	}
	$admin = function () {
		return current_user_can( 'manage_options' );
	};
	$meta = function ( $readonly ) {
		return array( 'show_in_rest' => true, 'annotations' => array( 'readonly' => $readonly, 'destructive' => false, 'idempotent' => true ) );
	};

	wp_register_ability( 'ht-neon/list-claims', array(
		'label'               => 'List listing claims',
		'description'         => 'Lists ListingPro listing claims (newest first) with claim status, the listing, its current author and the claiming user (id, login, e-mail). Filter by listing_id, user email or claim status.',
		'category'            => 'ht-neon',
		'input_schema'        => array( 'type' => 'object', 'properties' => array(
			'listing_id' => array( 'type' => 'integer' ),
			'email'      => array( 'type' => 'string' ),
			'status'     => array( 'type' => 'string', 'description' => 'Claim status to match, e.g. pending or approved. Empty = all.' ),
			'limit'      => array( 'type' => 'integer', 'minimum' => 1, 'maximum' => 100, 'default' => 20 ),
		) ),
		'execute_callback'    => function ( $in ) {
			$in    = is_array( $in ) ? $in : array();
			$posts = get_posts( array(
				'post_type'      => htn_claim_post_type(),
				'post_status'    => 'any',
				'posts_per_page' => 200,
				'orderby'        => 'date',
				'order'          => 'DESC',
			) );
			$out = array();
			foreach ( $posts as $p ) {
				$s = htn_claim_summary( $p );
				if ( ! empty( $in['listing_id'] ) && (int) $in['listing_id'] !== $s['listing_id'] ) {
					continue;
				}
				if ( ! empty( $in['email'] ) && ( ! $s['claimer'] || 0 !== strcasecmp( $s['claimer']['email'], trim( $in['email'] ) ) ) ) {
					continue;
				}
				if ( ! empty( $in['status'] ) && 0 !== strcasecmp( $s['claim_status'], $in['status'] ) ) {
					continue;
				}
				$out[] = $s;
				if ( count( $out ) >= (int) ( $in['limit'] ?? 20 ) ) {
					break;
				}
			}
			return array( 'post_type' => htn_claim_post_type(), 'count' => count( $out ), 'claims' => $out );
		},
		'permission_callback' => $admin,
		'meta'                => $meta( true ),
	) );

	wp_register_ability( 'ht-neon/approve-claim', array(
		'label'               => 'Approve a listing claim',
		'description'         => 'Hands a listing over to the person who claimed it: sets the listing author to the claiming user, marks the listing as claimed in ListingPro and the claim as approved, and removes the "Claim it free" box from the description. Give claim_id, or listing_id with the user\'s e-mail (also works when the person registered but did not use Claim). dry_run=true only shows what would change. Sends no e-mail.',
		'category'            => 'ht-neon',
		'input_schema'        => array( 'type' => 'object', 'properties' => array(
			'claim_id'   => array( 'type' => 'integer' ),
			'listing_id' => array( 'type' => 'integer' ),
			'email'      => array( 'type' => 'string', 'description' => 'E-mail of the existing site user who gets the listing.' ),
			'dry_run'    => array( 'type' => 'boolean', 'default' => false ),
		) ),
		'execute_callback'    => function ( $in ) {
			$in       = is_array( $in ) ? $in : array();
			$claim    = null;
			$listing  = (int) ( $in['listing_id'] ?? 0 );
			$user_id  = 0;
			if ( ! empty( $in['claim_id'] ) ) {
				$p = get_post( (int) $in['claim_id'] );
				if ( ! $p || htn_claim_post_type() !== $p->post_type ) {
					return new WP_Error( 'htn_no_claim', 'No claim with that ID.' );
				}
				$claim = htn_claim_summary( $p );
				$listing = $listing ? $listing : $claim['listing_id'];
				$user_id = $claim['claimer'] ? (int) $claim['claimer']['id'] : 0;
			}
			if ( ! empty( $in['email'] ) ) {
				$u = get_user_by( 'email', trim( $in['email'] ) );
				if ( ! $u ) {
					return new WP_Error( 'htn_no_user', 'No site user with that e-mail. The person has to register (or use Claim) first.' );
				}
				$user_id = (int) $u->ID;
			}
			if ( ! $listing || 'listing' !== get_post_type( $listing ) ) {
				return new WP_Error( 'htn_no_listing', 'Listing not found: give claim_id or a valid listing_id.' );
			}
			if ( ! $user_id ) {
				return new WP_Error( 'htn_no_user', 'Could not tell who claimed the listing: give the user\'s e-mail.' );
			}
			if ( user_can( $user_id, 'manage_options' ) ) {
				return new WP_Error( 'htn_admin_user', 'Refusing to hand a listing to an administrator account.' );
			}
			if ( ! $claim ) {
				foreach ( get_posts( array( 'post_type' => htn_claim_post_type(), 'post_status' => 'any', 'posts_per_page' => 200 ) ) as $p ) {
					$s = htn_claim_summary( $p );
					if ( $s['listing_id'] === $listing && $s['claimer'] && (int) $s['claimer']['id'] === $user_id ) {
						$claim = $s;
						break;
					}
				}
			}
			$u    = get_userdata( $user_id );
			$plan = array(
				'listing'      => array( 'id' => $listing, 'title' => get_the_title( $listing ), 'current_author' => (int) get_post_field( 'post_author', $listing ) ),
				'new_owner'    => array( 'id' => $user_id, 'login' => $u->user_login, 'email' => $u->user_email ),
				'claim_id'     => $claim ? $claim['claim_id'] : null,
				'claim_status' => $claim ? $claim['claim_status'] : null,
			);
			if ( ! empty( $in['dry_run'] ) ) {
				$plan['dry_run'] = true;
				return $plan;
			}
			$done = htn_assign_listing( $listing, $user_id, $claim ? (int) $claim['claim_id'] : 0 );
			if ( is_wp_error( $done ) ) {
				return $done;
			}
			$plan['result'] = $done;
			if ( $claim ) {
				$plan['claim_after'] = htn_claim_summary( get_post( $claim['claim_id'] ) );
			}
			return $plan;
		},
		'permission_callback' => $admin,
		'meta'                => $meta( false ),
	) );

	wp_register_ability( 'ht-neon/listing-contact', array(
		'label'               => 'Read or change a listing\'s contact e-mail',
		'description'         => 'Shows the public contact e-mail, phone and website stored by ListingPro for a listing (lp_listingpro_options). Give email to replace the contact e-mail (enquiries for unclaimed listings are routed there); dry_run=true only shows the change. The previous value is kept in meta _htn_contact_email_history.',
		'category'            => 'ht-neon',
		'input_schema'        => array( 'type' => 'object', 'required' => array( 'listing_id' ), 'properties' => array(
			'listing_id' => array( 'type' => 'integer' ),
			'email'      => array( 'type' => 'string', 'description' => 'New contact e-mail. Omit to only read.' ),
			'dry_run'    => array( 'type' => 'boolean', 'default' => false ),
		) ),
		'execute_callback'    => function ( $in ) {
			$in = is_array( $in ) ? $in : array();
			$id = (int) ( $in['listing_id'] ?? 0 );
			if ( ! $id || 'listing' !== get_post_type( $id ) ) {
				return new WP_Error( 'htn_no_listing', 'Listing not found.' );
			}
			$opts = get_post_meta( $id, 'lp_listingpro_options', true );
			$opts = is_array( $opts ) ? $opts : array();
			$out  = array(
				'listing_id' => $id,
				'title'      => get_the_title( $id ),
				'status'     => get_post_status( $id ),
				'email'      => (string) ( $opts['email'] ?? '' ),
				'phone'      => (string) ( $opts['phone'] ?? '' ),
				'website'    => (string) ( $opts['website'] ?? '' ),
			);
			if ( empty( $in['email'] ) ) {
				return $out;
			}
			$new = sanitize_email( trim( (string) $in['email'] ) );
			if ( ! is_email( $new ) ) {
				return new WP_Error( 'htn_bad_email', 'Not a valid e-mail address.' );
			}
			$out['new_email'] = $new;
			if ( ! empty( $in['dry_run'] ) ) {
				$out['dry_run'] = true;
				return $out;
			}
			$hist   = get_post_meta( $id, '_htn_contact_email_history', true );
			$hist   = is_array( $hist ) ? $hist : array();
			$hist[] = array( 'old' => $out['email'], 'new' => $new, 'time' => time() );
			update_post_meta( $id, '_htn_contact_email_history', $hist );
			$opts['email'] = $new;
			update_post_meta( $id, 'lp_listingpro_options', $opts );
			clean_post_cache( $id );
			$after          = get_post_meta( $id, 'lp_listingpro_options', true );
			$out['updated'] = is_array( $after ) && ( $after['email'] ?? '' ) === $new;
			return $out;
		},
		'permission_callback' => $admin,
		'meta'                => $meta( false ),
	) );

	wp_register_ability( 'ht-neon/mailpoet-lists', array(
		'label'               => 'List MailPoet lists and newsletters',
		'description'         => 'Shows MailPoet lists (segments) with the number of subscribed contacts, the default sender and the 15 newest newsletters (id, subject, type, status).',
		'category'            => 'ht-neon',
		'input_schema'        => array( 'type' => 'object', 'properties' => new stdClass() ),
		'execute_callback'    => function ( $in ) {
			global $wpdb;
			$p = $wpdb->prefix . 'mailpoet_';
			if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $p . 'segments' ) ) !== $p . 'segments' ) {
				return new WP_Error( 'htn_no_mailpoet', 'MailPoet tables not found.' );
			}
			$lists = $wpdb->get_results( "SELECT s.id, s.name, s.type, (SELECT COUNT(*) FROM {$p}subscriber_segment ss JOIN {$p}subscribers sb ON sb.id = ss.subscriber_id WHERE ss.segment_id = s.id AND ss.status = 'subscribed' AND sb.status = 'subscribed' AND sb.deleted_at IS NULL) AS subscribed FROM {$p}segments s WHERE s.deleted_at IS NULL ORDER BY s.id", ARRAY_A );
			$news  = $wpdb->get_results( "SELECT id, subject, type, status, created_at, sent_at FROM {$p}newsletters WHERE deleted_at IS NULL ORDER BY id DESC LIMIT 15", ARRAY_A );
			$total = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$p}subscribers WHERE status = 'subscribed' AND deleted_at IS NULL" );
			return array( 'subscribed_total' => $total, 'sender' => htn_mp_sender(), 'lists' => $lists, 'newsletters' => $news );
		},
		'permission_callback' => $admin,
		'meta'                => $meta( true ),
	) );

	wp_register_ability( 'ht-neon/mailpoet-draft', array(
		'label'               => 'Create or update a MailPoet newsletter draft',
		'description'         => 'Saves a standard MailPoet newsletter as a DRAFT (never sends or schedules). body = MailPoet editor JSON (object with content and globalStyles). Give newsletter_id to update an existing draft; segment_ids = lists it will go to when the admin sends it from MailPoet. Returns the edit link.',
		'category'            => 'ht-neon',
		'input_schema'        => array( 'type' => 'object', 'required' => array( 'subject', 'body' ), 'properties' => array(
			'subject'       => array( 'type' => 'string' ),
			'preheader'     => array( 'type' => 'string' ),
			'body'          => array( 'type' => 'object' ),
			'newsletter_id' => array( 'type' => 'integer' ),
			'segment_ids'   => array( 'type' => 'array', 'items' => array( 'type' => 'integer' ) ),
		) ),
		'execute_callback'    => function ( $in ) {
			global $wpdb;
			$in   = is_array( $in ) ? $in : array();
			$p    = $wpdb->prefix . 'mailpoet_';
			$body = $in['body'] ?? null;
			if ( ! is_array( $body ) || ( $body['content']['type'] ?? '' ) !== 'container' ) {
				return new WP_Error( 'htn_bad_body', 'body must be MailPoet editor JSON with content.type = container.' );
			}
			$json = wp_json_encode( $body );
			$now  = current_time( 'mysql' );
			$s    = htn_mp_sender();
			$row  = array(
				'subject'          => sanitize_text_field( (string) $in['subject'] ),
				'preheader'        => sanitize_text_field( (string) ( $in['preheader'] ?? '' ) ),
				'body'             => $json,
				'updated_at'       => $now,
			);
			$id = (int) ( $in['newsletter_id'] ?? 0 );
			if ( $id ) {
				$cur = $wpdb->get_row( $wpdb->prepare( "SELECT id, status, type FROM {$p}newsletters WHERE id = %d", $id ), ARRAY_A );
				if ( ! $cur || 'draft' !== $cur['status'] || 'standard' !== $cur['type'] ) {
					return new WP_Error( 'htn_not_draft', 'Only existing standard drafts can be updated.' );
				}
				$wpdb->update( $p . 'newsletters', $row, array( 'id' => $id ) );
			} else {
				$row += array(
					'type'             => 'standard',
					'status'           => 'draft',
					'sender_name'      => $s['name'],
					'sender_address'   => $s['address'],
					'reply_to_name'    => $s['reply_name'],
					'reply_to_address' => $s['reply_address'],
					'hash'             => substr( md5( wp_generate_password( 32, true, true ) . microtime() ), 0, 12 ),
					'created_at'       => $now,
				);
				$cols = $wpdb->get_col( "SHOW COLUMNS FROM {$p}newsletters" );
				if ( in_array( 'unsubscribe_token', $cols, true ) ) {
					$row['unsubscribe_token'] = substr( md5( wp_generate_password( 32, true, true ) . 'u' ), 0, 15 );
				}
				if ( false === $wpdb->insert( $p . 'newsletters', $row ) ) {
					return new WP_Error( 'htn_insert', 'Could not save: ' . $wpdb->last_error );
				}
				$id = (int) $wpdb->insert_id;
			}
			if ( isset( $in['segment_ids'] ) && is_array( $in['segment_ids'] ) ) {
				$wpdb->delete( $p . 'newsletter_segment', array( 'newsletter_id' => $id ) );
				foreach ( array_unique( array_map( 'intval', $in['segment_ids'] ) ) as $sid ) {
					if ( $sid > 0 ) {
						$wpdb->insert( $p . 'newsletter_segment', array( 'newsletter_id' => $id, 'segment_id' => $sid, 'created_at' => $now, 'updated_at' => $now ) );
					}
				}
			}
			$saved = $wpdb->get_row( $wpdb->prepare( "SELECT id, subject, status, type, CHAR_LENGTH(body) AS body_len FROM {$p}newsletters WHERE id = %d", $id ), ARRAY_A );
			$segs  = $wpdb->get_col( $wpdb->prepare( "SELECT segment_id FROM {$p}newsletter_segment WHERE newsletter_id = %d", $id ) );
			return array(
				'newsletter' => $saved,
				'segment_ids' => array_map( 'intval', $segs ),
				'edit_url'   => admin_url( 'admin.php?page=mailpoet-newsletter-editor&id=' . $id ),
				'preview_hint' => 'Open the edit link, check it, use Preview / send a test, then Next to choose lists and send.',
			);
		},
		'permission_callback' => $admin,
		'meta'                => $meta( false ),
	) );

} );

/* =========================================================================
 * 3.38 — Automatic claims with e-mail confirmation.
 * When someone claims a listing that is still owned by the site, a confirmation
 * link goes to the listing's own contact e-mail. Clicking it proves control of
 * that inbox, and the listing is handed to the claiming account straight away
 * (same steps as an approved claim). No match / no e-mail = left for the admin.
 * ====================================================================== */

define( 'HTN_AUTOCLAIM_TTL', 14 * DAY_IN_SECONDS );

/** Queue a check whenever ListingPro saves a claim's details. */
function htn_autoclaim_meta_hook( $meta_id, $object_id, $meta_key ) {
	if ( 'lp_listingpro_options' !== $meta_key || get_post_type( $object_id ) !== htn_claim_post_type() ) {
		return;
	}
	if ( ! wp_next_scheduled( 'htn_autoclaim_process', array( (int) $object_id ) ) ) {
		wp_schedule_single_event( time() + 30, 'htn_autoclaim_process', array( (int) $object_id ) );
	}
}
add_action( 'added_post_meta', 'htn_autoclaim_meta_hook', 10, 3 );
add_action( 'updated_post_meta', 'htn_autoclaim_meta_hook', 10, 3 );
add_action( 'htn_autoclaim_process', 'htn_autoclaim_process' );

/** Hourly sweep of pending claims (catches anything the hook missed). */
add_action( 'init', function () {
	if ( ! wp_next_scheduled( 'htn_autoclaim_sweep' ) ) {
		wp_schedule_event( time() + 300, 'hourly', 'htn_autoclaim_sweep' );
	}
} );
add_action( 'htn_autoclaim_sweep', function () {
	$posts = get_posts( array( 'post_type' => htn_claim_post_type(), 'post_status' => 'any', 'posts_per_page' => 50, 'orderby' => 'date', 'order' => 'DESC', 'date_query' => array( array( 'after' => '30 days ago' ) ) ) );
	foreach ( $posts as $p ) {
		htn_autoclaim_process( $p->ID );
	}
} );

function htn_autoclaim_listing_email( $listing_id ) {
	$o = get_post_meta( $listing_id, 'lp_listingpro_options', true );
	$e = is_array( $o ) && ! empty( $o['email'] ) ? sanitize_email( $o['email'] ) : '';
	return is_email( $e ) ? $e : '';
}

function htn_autoclaim_log( $claim_id, $msg ) {
	$log   = get_post_meta( $claim_id, '_htn_autoclaim_log', true );
	$log   = is_array( $log ) ? $log : array();
	$log[] = gmdate( 'Y-m-d H:i' ) . ' ' . $msg;
	update_post_meta( $claim_id, '_htn_autoclaim_log', array_slice( $log, -20 ) );
}

function htn_autoclaim_send( $to, $subject, $inner, $reply_admin = true ) {
	$headers = array( 'Content-Type: text/html; charset=UTF-8' );
	if ( $reply_admin ) {
		$headers[] = 'Reply-To: ' . get_option( 'admin_email' );
	}
	return wp_mail( $to, $subject, htn_mail_wrap( $inner ), $headers );
}

/** Decide what to do with one claim: approve, send a confirmation link, or leave it for the admin. */
function htn_autoclaim_process( $claim_id ) {
	$claim_id = (int) $claim_id;
	if ( get_post_type( $claim_id ) !== htn_claim_post_type() ) {
		return;
	}
	$c       = htn_claim_opts( $claim_id );
	$status  = strtolower( (string) ( $c['claim_status'] ?? '' ) );
	$listing = (int) ( $c['claimed_listing'] ?? 0 );
	$user_id = (int) ( $c['claimer'] ?? 0 );
	if ( 'approved' === $status || 'declined' === $status || ! $listing || 'listing' !== get_post_type( $listing ) ) {
		return;
	}
	$user = $user_id ? get_userdata( $user_id ) : false;
	if ( ! $user || user_can( $user, 'manage_options' ) ) {
		return; // No account to hand it to (or an admin): the site owner decides.
	}
	$author = (int) get_post_field( 'post_author', $listing );
	if ( $author === $user_id ) {
		// Already handed over by hand: finish the claim the proper way.
		htn_assign_listing( $listing, $user_id, $claim_id );
		htn_autoclaim_log( $claim_id, 'finalised (author already the claimer)' );
		return;
	}
	if ( ! $author || ! user_can( $author, 'manage_options' ) ) {
		htn_autoclaim_log( $claim_id, 'skipped: listing already owned by a practitioner' );
		return; // Owned by someone else: never move it automatically.
	}
	$email = htn_autoclaim_listing_email( $listing );
	if ( ! $email ) {
		htn_autoclaim_log( $claim_id, 'skipped: listing has no contact e-mail' );
		return;
	}
	if ( get_post_meta( $claim_id, '_htn_autoclaim_sent', true ) ) {
		return; // Link already sent once.
	}
	$token = wp_generate_password( 32, false, false );
	update_post_meta( $claim_id, '_htn_autoclaim_token', array( 'hash' => hash( 'sha256', $token ), 'expires' => time() + HTN_AUTOCLAIM_TTL, 'email' => $email ) );
	update_post_meta( $claim_id, '_htn_autoclaim_sent', time() );
	$link  = add_query_arg( array( 'htn_claim' => $claim_id, 'k' => $token ), home_url( '/' ) );
	$title = get_the_title( $listing );
	$inner = '<p>Hi,</p>'
		. '<p>Someone has asked to take over the free listing <strong>' . esc_html( $title ) . '</strong> on Holistic Therapists Ireland, using the account <strong>' . esc_html( $user->user_email ) . '</strong>.</p>'
		. '<p>This e-mail address is the contact address shown on the listing, so we need your confirmation. If this was you, click the button and the listing will be yours straight away:</p>'
		. '<p style="text-align:center;margin:24px 0"><a href="' . esc_url( $link ) . '" style="background:#3b6b3a;color:#fff;padding:12px 22px;border-radius:6px;text-decoration:none;font-weight:bold">Confirm and claim my listing</a></p>'
		. '<p>The link works for 14 days. If you did not ask for this, just ignore this e-mail and nothing will change.</p>'
		. '<p>Kind regards,<br>Rafal<br>Holistic Therapists Ireland</p>';
	$ok = htn_autoclaim_send( $email, 'Confirm your claim – ' . wp_specialchars_decode( $title, ENT_QUOTES ), $inner );
	htn_autoclaim_log( $claim_id, ( $ok ? 'confirmation link sent to ' : 'FAILED to send link to ' ) . $email );
	if ( ! $ok ) {
		delete_post_meta( $claim_id, '_htn_autoclaim_sent' );
	}
}

/** The confirmation link. */
add_action( 'template_redirect', function () {
	if ( empty( $_GET['htn_claim'] ) || empty( $_GET['k'] ) ) { // phpcs:ignore
		return;
	}
	$claim_id = (int) $_GET['htn_claim']; // phpcs:ignore
	$token    = sanitize_text_field( wp_unslash( $_GET['k'] ) ); // phpcs:ignore
	$stored   = get_post_meta( $claim_id, '_htn_autoclaim_token', true );
	$c        = htn_claim_opts( $claim_id );
	$listing  = (int) ( $c['claimed_listing'] ?? 0 );
	$user_id  = (int) ( $c['claimer'] ?? 0 );
	$page     = function ( $title, $body ) {
		nocache_headers();
		status_header( 200 );
		echo '<!DOCTYPE html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>' . esc_html( $title ) . '</title></head>'
			. '<body style="font-family:Arial,sans-serif;background:#f4f1ea;margin:0;padding:40px 16px"><div style="max-width:560px;margin:auto;background:#fff;border-radius:12px;padding:28px 30px;box-shadow:0 2px 12px rgba(0,0,0,.06)">'
			. '<h1 style="color:#3b6b3a;font-size:24px;margin:0 0 14px">' . esc_html( $title ) . '</h1>' . $body . '</div></body></html>';
		exit;
	};
	if ( ! is_array( $stored ) || empty( $stored['hash'] ) || ! hash_equals( $stored['hash'], hash( 'sha256', $token ) ) ) {
		$page( 'Link not valid', '<p>This confirmation link is not valid. Please reply to our e-mail and we will sort it out for you.</p>' );
	}
	if ( 'approved' === strtolower( (string) ( $c['claim_status'] ?? '' ) ) ) {
		$page( 'Already confirmed', '<p>This listing is already yours. <a href="' . esc_url( wp_login_url( get_permalink( $listing ) ) ) . '">Log in</a> to edit it.</p>' );
	}
	if ( time() > (int) $stored['expires'] ) {
		$page( 'Link expired', '<p>This link has expired. Please reply to our e-mail and we will send a new one.</p>' );
	}
	$author = (int) get_post_field( 'post_author', $listing );
	$user   = $user_id ? get_userdata( $user_id ) : false;
	if ( ! $listing || ! $user || user_can( $user, 'manage_options' ) || ( $author !== $user_id && ( ! $author || ! user_can( $author, 'manage_options' ) ) ) ) {
		$page( 'Cannot complete', '<p>We could not complete this claim automatically. We have been notified and will be in touch.</p>' );
	}
	$res = htn_assign_listing( $listing, $user_id, $claim_id );
	if ( is_wp_error( $res ) ) {
		htn_autoclaim_log( $claim_id, 'ERROR on confirm: ' . $res->get_error_message() );
		$page( 'Something went wrong', '<p>We could not complete the claim just now. We have been notified and will finish it for you.</p>' );
	}
	delete_post_meta( $claim_id, '_htn_autoclaim_token' );
	htn_autoclaim_log( $claim_id, 'confirmed and approved' );
	$title = get_the_title( $listing );
	$url   = get_permalink( $listing );
	htn_autoclaim_send( $user->user_email, 'Your listing is now yours – ' . wp_specialchars_decode( $title, ENT_QUOTES ),
		'<p>Hi,</p><p>Thank you for confirming. <strong>' . esc_html( $title ) . '</strong> is now linked to your account, so you can log in and add your own photos, logo, prices, opening hours and events.</p>'
		. '<p style="text-align:center;margin:24px 0"><a href="' . esc_url( wp_login_url( $url ) ) . '" style="background:#3b6b3a;color:#fff;padding:12px 22px;border-radius:6px;text-decoration:none;font-weight:bold">Log in to edit my listing</a></p>'
		. '<p>Your listing: <a href="' . esc_url( $url ) . '">' . esc_html( $url ) . '</a></p>' . htn_growth_tips( $listing ) . '<p>Kind regards,<br>Rafal<br>Holistic Therapists Ireland</p>' );
	wp_mail( get_option( 'admin_email' ), '[Claim auto-approved] ' . wp_specialchars_decode( $title, ENT_QUOTES ),
		"Listing: {$title}\n{$url}\nNew owner: {$user->user_login} ({$user->user_email})\nConfirmed by clicking the link sent to: " . ( $stored['email'] ?? '' ) . "\nClaim ID: {$claim_id}" );
	$page( 'Your listing is now yours', '<p>Thank you, <strong>' . esc_html( $title ) . '</strong> is now linked to your account.</p><p><a href="' . esc_url( wp_login_url( $url ) ) . '" style="display:inline-block;background:#3b6b3a;color:#fff;padding:12px 22px;border-radius:6px;text-decoration:none;font-weight:bold">Log in to edit it</a></p><p><a href="' . esc_url( $url ) . '">View your listing</a></p>' );
} );

/* =========================================================================
 * 3.39 — Listing statistics and a monthly report e-mail that promotes Premium.
 * Counts listing views (beacon, works with page cache, skips bots, one per
 * visitor per day) and contact-form enquiries per month. On the 1st of each
 * month a queue is built of listings with at least 5 views last month; up to
 * 50 reports go out per day (site mail goes through the Gmail account).
 * Each report has a one-click opt-out. First report: February 2027 (January).
 * ====================================================================== */

define( 'HTN_STATS_MIN_VIEWS', 5 );
define( 'HTN_STATS_PER_DAY', 50 );
define( 'HTN_STATS_FIRST_MONTH', '2027-01' );

function htn_stats_bump( $id, $kind ) {
	$log = get_post_meta( $id, 'htn_stats_log', true );
	$log = is_array( $log ) ? $log : array();
	$m   = gmdate( 'Y-m' );
	$log[ $m ][ $kind ] = ( $log[ $m ][ $kind ] ?? 0 ) + 1;
	// Keep 18 months.
	if ( count( $log ) > 18 ) {
		ksort( $log );
		$log = array_slice( $log, -18, null, true );
	}
	update_post_meta( $id, 'htn_stats_log', $log );
}

/** View beacon on every listing page (not for logged-in admins). */
add_action( 'wp_footer', function () {
	if ( ! is_singular( 'listing' ) || current_user_can( 'manage_options' ) ) {
		return;
	}
	$id = get_queried_object_id();
	echo '<script>(function(){try{if(/bot|crawl|spider/i.test(navigator.userAgent))return;var f=new FormData();f.append("action","htn_view");f.append("id","' . (int) $id . '");var u=' . wp_json_encode( admin_url( 'admin-ajax.php' ) ) . ';navigator.sendBeacon?navigator.sendBeacon(u,f):fetch(u,{method:"POST",body:f});}catch(e){}})();</script>';
}, 100 );
add_action( 'wp_ajax_htn_view', 'htn_view_count' );
add_action( 'wp_ajax_nopriv_htn_view', 'htn_view_count' );
function htn_view_count() {
	$id = isset( $_POST['id'] ) ? (int) $_POST['id'] : 0; // phpcs:ignore
	$ua = strtolower( (string) ( $_SERVER['HTTP_USER_AGENT'] ?? '' ) ); // phpcs:ignore
	if ( $id && 'listing' === get_post_type( $id ) && ! preg_match( '/bot|crawl|spider|slurp|preview|headless/', $ua ) ) {
		$key = 'htn_vw_' . md5( $id . ( $_SERVER['REMOTE_ADDR'] ?? '' ) . $ua ); // phpcs:ignore
		if ( ! get_transient( $key ) ) {
			set_transient( $key, 1, DAY_IN_SECONDS );
			htn_stats_bump( $id, 'view' );
		}
	}
	wp_die( '', '', array( 'response' => 204 ) );
}

/** Count "Contact owner" enquiries per listing. */
function htn_lead_count() {
	if ( empty( $_POST['formData'] ) ) { // phpcs:ignore
		return;
	}
	$form = array();
	parse_str( (string) wp_unslash( $_POST['formData'] ), $form ); // phpcs:ignore
	$id = ! empty( $form['post_id'] ) ? (int) $form['post_id'] : 0;
	if ( ! $id && ! empty( $form['post_url'] ) ) {
		$id = url_to_postid( esc_url_raw( $form['post_url'] ) );
	}
	if ( $id && 'listing' === get_post_type( $id ) ) {
		htn_stats_bump( $id, 'lead' );
	}
}
add_action( 'wp_ajax_listingpro_contactowner', 'htn_lead_count', 1 );
add_action( 'wp_ajax_nopriv_listingpro_contactowner', 'htn_lead_count', 1 );

/** Numbers for one listing and month (views, contact clicks, enquiries). */
function htn_stats_for( $id, $month ) {
	$s = get_post_meta( $id, 'htn_stats_log', true );
	$r = get_post_meta( $id, 'htn_reveal_log', true );
	$s = is_array( $s ) && isset( $s[ $month ] ) ? $s[ $month ] : array();
	$r = is_array( $r ) && isset( $r[ $month ] ) ? $r[ $month ] : array();
	return array(
		'views'  => (int) ( $s['view'] ?? 0 ),
		'clicks' => (int) ( $r['phone'] ?? 0 ) + (int) ( $r['email'] ?? 0 ),
		'leads'  => (int) ( $s['lead'] ?? 0 ),
	);
}

function htn_stats_optouts() {
	$o = get_option( 'htn_stats_optout', array() );
	return is_array( $o ) ? $o : array();
}

function htn_stats_recipient( $id ) {
	if ( htn_listing_is_unclaimed( $id ) ) {
		return htn_autoclaim_listing_email( $id );
	}
	$e = (string) get_the_author_meta( 'user_email', (int) get_post_field( 'post_author', $id ) );
	return is_email( $e ) ? $e : '';
}

function htn_stats_is_premium( $id ) {
	return in_array( (int) get_post_meta( $id, 'plan_id', true ), array( 113, 153 ), true );
}

/** Builds the report e-mail. Returns array( subject, html ) or null. */
function htn_stats_mail( $id, $month, $email ) {
	$n = htn_stats_for( $id, $month );
	if ( $n['views'] < 1 ) {
		return null;
	}
	$title   = wp_specialchars_decode( get_the_title( $id ), ENT_QUOTES );
	$url     = get_permalink( $id );
	$mname   = date_i18n( 'F', strtotime( $month . '-01' ) );
	$pricing = home_url( '/pricing-plan/' );
	$off     = add_query_arg( array( 'htn_stats_off' => rawurlencode( $email ), 'k' => substr( hash_hmac( 'sha256', strtolower( $email ), wp_salt( 'auth' ) ), 0, 20 ) ), home_url( '/' ) );
	$btn     = function ( $href, $label ) {
		return '<p style="text-align:center;margin:22px 0"><a href="' . esc_url( $href ) . '" style="background:#3b6b3a;color:#fff;padding:12px 22px;border-radius:6px;text-decoration:none;font-weight:bold">' . esc_html( $label ) . '</a></p>';
	};
	$box = '<table role="presentation" width="100%" style="border-collapse:collapse;margin:18px 0"><tr>'
		. '<td style="background:#f4f1ea;border-radius:8px;padding:14px;text-align:center"><div style="font-size:28px;font-weight:bold;color:#3b6b3a">' . $n['views'] . '</div><div style="font-size:13px;color:#555">people viewed your listing</div></td><td width="8"></td>'
		. '<td style="background:#f4f1ea;border-radius:8px;padding:14px;text-align:center"><div style="font-size:28px;font-weight:bold;color:#3b6b3a">' . $n['clicks'] . '</div><div style="font-size:13px;color:#555">clicked to see your phone or e-mail</div></td><td width="8"></td>'
		. '<td style="background:#f4f1ea;border-radius:8px;padding:14px;text-align:center"><div style="font-size:28px;font-weight:bold;color:#3b6b3a">' . $n['leads'] . '</div><div style="font-size:13px;color:#555">sent you an enquiry</div></td></tr></table>';
	$premium = '<p><strong>Turn more of these visitors into clients with Premium +</strong> (€24.99 per 30 days, or €249 per year):</p><ul>'
		. '<li>Online bookings and an enquiry form on your listing</li><li>Offers and campaigns to attract new clients</li><li>Photo gallery and video</li>'
		. '<li>A featured post about your practice every month on our Facebook, LinkedIn and Instagram</li><li>No ads on your listing</li></ul>';
	$unclaimed = htn_listing_is_unclaimed( $id );
	$inner     = '<p>Hi,</p><p>Here is how <strong>' . esc_html( $title ) . '</strong> did on Holistic Therapists Ireland in ' . esc_html( $mname ) . ':</p>' . $box;
	if ( $unclaimed ) {
		$inner .= '<p>Your listing is still unclaimed, so you can\'t yet add your own photos, prices or opening hours. Claiming it is free and takes a minute: open your listing, click <strong>Claim</strong>, and confirm with the link we e-mail you.</p>'
			. $btn( $url, 'Claim my free listing' ) . $premium . $btn( $pricing, 'See Premium +' );
	} elseif ( htn_stats_is_premium( $id ) ) {
		$inner .= '<p>Thank you for being a Premium + member. Log in any time to add new offers or events, and they will be shared with our community.</p>' . $btn( wp_login_url( $url ), 'Update my listing' );
	} else {
		$inner .= '<p>To make the most of this interest, keep your listing up to date with photos, prices and opening hours.</p>' . $premium . $btn( $pricing, 'Upgrade to Premium +' );
	}
	if ( ! $unclaimed ) {
		$inner .= htn_growth_tips( $id );
	}
	$inner .= '<p>Kind regards,<br>Rafal<br>Holistic Therapists Ireland</p>'
		. '<p style="font-size:12px;color:#888;margin-top:24px">You get this monthly summary because your practice is listed on holistictherapists.ie. <a href="' . esc_url( $off ) . '" style="color:#888">Stop these e-mails</a>.</p>';
	$subject = 'Your listing in ' . $mname . ': ' . $n['views'] . ' ' . ( 1 === $n['views'] ? 'view' : 'views' ) . ( $n['clicks'] ? ', ' . $n['clicks'] . ' contact ' . ( 1 === $n['clicks'] ? 'click' : 'clicks' ) : '' );
	return array( $subject, $inner );
}

/** Daily: build the queue on the 1st, then send up to HTN_STATS_PER_DAY. */
add_action( 'init', function () {
	if ( ! wp_next_scheduled( 'htn_stats_daily' ) ) {
		$t = strtotime( 'tomorrow 09:40' );
		wp_schedule_event( $t ? $t : time() + DAY_IN_SECONDS, 'daily', 'htn_stats_daily' );
	}
} );
add_action( 'htn_stats_daily', 'htn_stats_daily' );
function htn_stats_daily() {
	$month = gmdate( 'Y-m', strtotime( 'first day of last month' ) );
	$state = get_option( 'htn_stats_queue', array() );
	if ( $month >= HTN_STATS_FIRST_MONTH && ( $state['month'] ?? '' ) !== $month ) {
		global $wpdb;
		$ids   = $wpdb->get_col( "SELECT post_id FROM {$wpdb->postmeta} m JOIN {$wpdb->posts} p ON p.ID=m.post_id WHERE m.meta_key='htn_stats_log' AND p.post_status='publish' AND p.post_type='listing'" ); // phpcs:ignore
		$queue = array();
		foreach ( $ids as $id ) {
			if ( htn_stats_for( (int) $id, $month )['views'] >= HTN_STATS_MIN_VIEWS ) {
				$queue[] = (int) $id;
			}
		}
		$state = array( 'month' => $month, 'queue' => $queue, 'sent' => 0, 'built' => time() );
		update_option( 'htn_stats_queue', $state, false );
		wp_mail( get_option( 'admin_email' ), '[Stats] ' . count( $queue ) . ' monthly reports queued for ' . $month, 'Reports go out ' . HTN_STATS_PER_DAY . " per day.\nPreview one in your browser while logged in: " . home_url( '/?htn_stats_preview=' . ( $queue[0] ?? 0 ) ) );
	}
	if ( empty( $state['queue'] ) ) {
		return;
	}
	$opt  = array_map( 'strtolower', htn_stats_optouts() );
	$done = 0;
	$seen = array();
	while ( $done < HTN_STATS_PER_DAY && ! empty( $state['queue'] ) ) {
		$id    = (int) array_shift( $state['queue'] );
		$email = htn_stats_recipient( $id );
		if ( ! $email || in_array( strtolower( $email ), $opt, true ) || isset( $seen[ strtolower( $email ) ] ) || 'publish' !== get_post_status( $id ) ) {
			continue;
		}
		$mail = htn_stats_mail( $id, $state['month'], $email );
		if ( ! $mail ) {
			continue;
		}
		$seen[ strtolower( $email ) ] = 1;
		if ( htn_autoclaim_send( $email, $mail[0], $mail[1] ) ) {
			++$done;
			$state['sent'] = (int) ( $state['sent'] ?? 0 ) + 1;
		}
	}
	update_option( 'htn_stats_queue', $state, false );
}

/** Opt-out link and admin preview. */
add_action( 'template_redirect', function () {
	if ( ! empty( $_GET['htn_stats_off'] ) && ! empty( $_GET['k'] ) ) { // phpcs:ignore
		$email = strtolower( sanitize_email( wp_unslash( $_GET['htn_stats_off'] ) ) ); // phpcs:ignore
		$ok    = $email && hash_equals( substr( hash_hmac( 'sha256', $email, wp_salt( 'auth' ) ), 0, 20 ), (string) $_GET['k'] ); // phpcs:ignore
		if ( $ok ) {
			$o = htn_stats_optouts();
			if ( ! in_array( $email, $o, true ) ) {
				$o[] = $email;
				update_option( 'htn_stats_optout', $o, false );
			}
		}
		nocache_headers();
		echo '<!DOCTYPE html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>Unsubscribed</title></head><body style="font-family:Arial,sans-serif;background:#f4f1ea;padding:40px 16px"><div style="max-width:520px;margin:auto;background:#fff;border-radius:12px;padding:26px">'
			. ( $ok ? '<h1 style="color:#3b6b3a;font-size:22px">Done</h1><p>You won\'t receive monthly listing summaries any more.</p>' : '<h1 style="font-size:22px">Link not valid</h1><p>Please reply to any of our e-mails and we will remove you.</p>' )
			. '</div></body></html>';
		exit;
	}
	if ( ! empty( $_GET['htn_stats_preview'] ) && current_user_can( 'manage_options' ) ) { // phpcs:ignore
		$id    = (int) $_GET['htn_stats_preview']; // phpcs:ignore
		$month = ! empty( $_GET['m'] ) ? sanitize_text_field( wp_unslash( $_GET['m'] ) ) : gmdate( 'Y-m' ); // phpcs:ignore
		$email = htn_stats_recipient( $id );
		$mail  = $id ? htn_stats_mail( $id, $month, $email ? $email : 'preview@example.com' ) : null;
		nocache_headers();
		echo $mail ? '<p style="font:14px Arial;padding:8px 16px;background:#ffe">To: ' . esc_html( $email ) . ' · Subject: ' . esc_html( $mail[0] ) . '</p>' . htn_mail_wrap( $mail[1] ) : 'No views for this listing in ' . esc_html( $month ) . '.'; // phpcs:ignore
		exit;
	}
} );

/** Admin list column: views this month. */
add_filter( 'manage_listing_posts_columns', function ( $c ) {
	// Put "Views" right after the title so it is visible without scrolling.
	$out = array();
	foreach ( $c as $k => $v ) {
		$out[ $k ] = $v;
		if ( 'title' === $k ) {
			$out['htn_views'] = 'Views (this month)';
		}
	}
	if ( ! isset( $out['htn_views'] ) ) {
		$out['htn_views'] = 'Views (this month)';
	}
	return $out;
}, 10000 );
add_filter( 'manage_edit-listing_columns', function ( $c ) {
	if ( ! isset( $c['htn_views'] ) ) {
		$c['htn_views'] = 'Views (this month)';
	}
	if ( ! isset( $c['htn_reveals'] ) ) {
		$c['htn_reveals'] = 'Contact clicks';
	}
	return $c;
}, 10000 );
add_action( 'manage_listing_posts_custom_column', function ( $col, $id ) {
	if ( 'htn_views' === $col ) {
		$n = htn_stats_for( $id, gmdate( 'Y-m' ) );
		echo (int) $n['views'] . ' · ✉ ' . (int) $n['leads'];
	}
}, 10, 2 );

/** Growth tips for claimed listings: reviews, "Featured on" badge, referrals. */
function htn_growth_tips( $id ) {
	$url   = get_permalink( $id );
	$badge = HTN_URL . 'assets/img/featured-badge.png';
	$code  = '<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener"><img src="' . esc_url( $badge ) . '" alt="Featured on Holistic Therapists Ireland" width="240" height="72"></a>';
	return '<h3 style="color:#3b6b3a;font-size:17px;margin:26px 0 8px">3 quick ways to get more from your listing</h3>'
		. '<p><strong>1. Ask happy clients for a review.</strong> Listings with reviews get more clicks. Send them this link: <a href="' . esc_url( $url ) . '#reviews">' . esc_html( $url ) . '</a></p>'
		. '<p><strong>2. Add our badge to your website.</strong> It shows clients you are listed in Ireland\'s holistic directory and helps your listing rank in Google.</p>'
		. '<p style="text-align:center"><a href="' . esc_url( $url ) . '"><img src="' . esc_url( $badge ) . '" alt="Featured on Holistic Therapists Ireland" width="240" style="width:240px;height:auto"></a></p>'
		. '<p style="font-size:13px">Copy this code into your website (or just reply and ask us for help):</p>'
		. '<pre style="white-space:pre-wrap;word-break:break-all;background:#f4f1ea;padding:10px;border-radius:6px;font-size:12px">' . esc_html( $code ) . '</pre>'
		. '<p><strong>3. Recommend a colleague.</strong> Know a therapist who should be listed? Reply with their name and practice. If they join, you get a month of Premium + free.</p>';
}

/** 3.40.1 — Contact page map: ListingPro demo values (New York + demo pin) → Cornmarket Street, Cork. */
add_filter( 'htn_page_html', function ( $html ) {
	if ( false === strpos( $html, 'id="cpmap"' ) ) {
		return $html;
	}
	$html = preg_replace( '#(<div class="cp-lat" data-lat=")[^"]*(")#', '${1}51.8996${2}', $html, 1 );
	$html = preg_replace( '#(<div class="cp-lan" data-lan=")[^"]*(")#', '${1}-8.4762${2}', $html, 1 );
	$pin  = get_template_directory_uri() . '/assets/images/pins/pin.png';
	return preg_replace( '#data-pinicon\s*=\s*"http://studio\.listingprowp\.com[^"]*"#', 'data-pinicon="' . esc_url( $pin ) . '"', $html, 1 );
}, 60 );

/** 3.41 — Views badge on the listing page: always for admins and the listing owner, for visitors from 10 views a month. */
define( 'HTN_VIEWS_PUBLIC_MIN', 10 );
add_action( 'wp_footer', function () {
	if ( ! is_singular( 'listing' ) ) {
		return;
	}
	$id    = get_queried_object_id();
	$n     = htn_stats_for( $id, gmdate( 'Y-m' ) );
	$owner = is_user_logged_in() && ( current_user_can( 'manage_options' ) || get_current_user_id() === (int) get_post_field( 'post_author', $id ) );
	if ( ! $owner && $n['views'] < HTN_VIEWS_PUBLIC_MIN ) {
		return;
	}
	$txt = $owner
		? sprintf( '👁 %d views this month · ✉ %d enquiries · 📞 %d contact clicks (only you see this)', $n['views'], $n['leads'], $n['clicks'] )
		: sprintf( '👁 Viewed by %d people this month', $n['views'] );
	?>
<div id="htn-views" style="display:none;margin:0 0 16px;padding:10px 14px;background:#f4f1ea;border-radius:10px;color:#3b6b3a;font:600 14px/1.4 inherit"><?php echo esc_html( $txt ); ?></div>
<script>(function(){var b=document.getElementById('htn-views');if(!b)return;var t=document.querySelector('.post-detail-content')||document.querySelector('.lp-listing-detail, .listing-detail, article');if(t&&t.parentNode){t.parentNode.insertBefore(b,t);b.style.display='block';}})();</script>
	<?php
}, 101 );

/** 3.42 — 301 redirects from duplicate listings removed on 31.12.2026 to the listing that was kept. */
add_action( 'template_redirect', function () {
	if ( ! is_404() ) {
		return;
	}
	$path = trim( (string) wp_parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH ), '/' ); // phpcs:ignore
	if ( 0 !== strpos( $path, 'listing/' ) ) {
		return;
	}
	$map = array(
		'a-change-of-mind-2'                     => 'a-change-of-mind',
		'balanced-heart-healing-center-inc-2'    => 'balanced-heart-healing-center-inc',
		'genuine-angel-card-readings-from-the-heart-2' => 'genuine-angel-card-readings-from-the-heart',
		'london-osteo-2'                         => 'london-osteo',
		'london-osteo-3'                         => 'london-osteo',
		'reiki-galway-with-norah-coyne-reiki-usui-ascension-angel-and-fairy-reiki-healing-2' => 'reiki-galway-with-norah-coyne-reiki-usui-ascension-angel-and-fairy-reiki-healing',
		'rock-on-divas-2'                        => 'rock-on-divas',
		'spiritual-image-productions-2'          => 'spiritual-image-productions',
		'aoife-mannion-holistic-massage-healing-2' => 'aoife-mannion-holistic-massage-healing',
		'somatic-therapy-ireland-integrative-somatic-therapy-inner-child-healing' => 'somatic-therapy-ireland-integrative-somatic-therapy-inner-child-healing-2',
		'counselling-works-noeleen-odriscoll'    => 'counselling-works-noeleen-odriscoll-2',
		'daizan-therapy-michael-kaski'           => 'daizan-therapy-michael-kaski-2',
		'darach-mac-lochlainn-counselling'       => 'darach-mac-lochlainn-counselling-2',
		'hopesfield-counselling-noelle-neylon-walsh' => 'hopesfield-counselling-noelle-neylon-walsh-2',
		'mairead-mallon-counselling'             => 'mairead-mallon-counselling-2',
		'therapy-and-coaching-marie-osullivan'   => 'therapy-and-coaching-marie-osullivan-2',
		'ann-kelly-psychotherapy-2'              => 'ann-kelly-psychotherapy',
		'midlands-counselling-clinic-brian-walsh-2' => 'midlands-counselling-clinic-brian-walsh',
	);
	$slug = substr( $path, strlen( 'listing/' ) );
	if ( isset( $map[ $slug ] ) ) {
		wp_safe_redirect( home_url( '/listing/' . $map[ $slug ] . '/' ), 301 );
		exit;
	}
}, 1 );

/**
 * TEMPORARY (3.50.0): create unclaimed listings from a POST JSON payload (?htn_lc=TOKEN). Removed in the next version.
 */
add_action( 'init', 'htn_listing_creator_tool', 99 );
function htn_listing_creator_tool() {
	if ( empty( $_GET['htn_lc'] ) ) { // phpcs:ignore
		return;
	}
	if ( ! hash_equals( '9b3a477e7ad659cafd3d67bcfd5caed07ec51a24ec44df0ed81b1e8881838ed1', hash( 'sha256', (string) wp_unslash( $_GET['htn_lc'] ) ) ) ) { // phpcs:ignore
		status_header( 404 );
		exit;
	}
	nocache_headers();
	$in  = json_decode( (string) file_get_contents( 'php://input' ), true );
	$res = array();
	if ( ! is_array( $in ) ) {
		wp_send_json( array( 'error' => 'no payload' ) );
	}
	foreach ( (array) ( $in['items'] ?? array() ) as $it ) {
		$id = 0;
		$postarr = array(
			'post_type'    => 'listing',
			'post_title'   => $it['title'],
			'post_content' => $it['content'],
			'post_excerpt' => $it['excerpt'] ?? '',
			'post_status'  => 'publish',
			'post_author'  => (int) ( $in['author'] ?? 1 ),
		);
		if ( $id ) {
			$postarr['ID'] = $id;
			$id = wp_update_post( $postarr, true );
		} else {
			$id = wp_insert_post( $postarr, true );
		}
		if ( is_wp_error( $id ) ) {
			$res[] = array( 'title' => $it['title'], 'error' => $id->get_error_message() );
			continue;
		}
		$opts = get_post_meta( $id, 'lp_listingpro_options', true );
		if ( ! is_array( $opts ) ) {
			$opts = array();
		}
		foreach ( (array) ( $it['opts'] ?? array() ) as $k => $v ) {
			$opts[ $k ] = $v;
		}
		update_post_meta( $id, 'lp_listingpro_options', $opts );
		foreach ( (array) ( $it['meta'] ?? array() ) as $k => $v ) {
			update_post_meta( $id, $k, $v );
		}
		foreach ( (array) ( $it['terms'] ?? array() ) as $tax => $ids ) {
			wp_set_object_terms( $id, array_map( 'intval', (array) $ids ), $tax, false );
		}
		if ( ! empty( $it['thumb_url'] ) ) {
			require_once ABSPATH . 'wp-admin/includes/media.php';
			require_once ABSPATH . 'wp-admin/includes/file.php';
			require_once ABSPATH . 'wp-admin/includes/image.php';
			$tmp = download_url( $it['thumb_url'] );
			if ( ! is_wp_error( $tmp ) ) {
				$att = media_handle_sideload( array( 'name' => sanitize_file_name( $it['thumb_name'] ), 'tmp_name' => $tmp ), $id, $it['title'] );
				if ( ! is_wp_error( $att ) ) {
					update_post_meta( $att, '_wp_attachment_image_alt', $it['thumb_alt'] ?? $it['title'] );
					$it['thumb'] = $att;
				}
			}
		}
		if ( ! empty( $it['thumb'] ) ) {
			set_post_thumbnail( $id, (int) $it['thumb'] );
		}
		$res[] = array( 'title' => $it['title'], 'id' => $id, 'link' => get_permalink( $id ) );
	}
	wp_send_json( $res );
}
