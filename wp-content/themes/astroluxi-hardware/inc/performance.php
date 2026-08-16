<?php
/**
 * Front-end performance tweaks (classic theme).
 * Reduces HTTP requests, kills unused WordPress/WooCommerce assets and
 * speeds up font loading — without changing how the site looks.
 *
 * @package AstroLuxi_Hardware
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/* 1. Disable the emoji detection script + styles (loads on every page). */
add_action( 'init', function () {
	remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
	remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
	remove_action( 'admin_print_styles', 'print_emoji_styles' );
	remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
	remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );
	remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );
	add_filter( 'tiny_mce_plugins', function ( $plugins ) {
		return is_array( $plugins ) ? array_diff( $plugins, array( 'wpemoji' ) ) : $plugins;
	} );
	add_filter( 'wp_resource_hints', function ( $urls, $rel ) {
		if ( 'dns-prefetch' === $rel ) {
			$urls = array_diff( $urls, array( 'https://s.w.org/' ) );
		}
		return $urls;
	}, 10, 2 );
} );

/* 2. Trim clutter from wp_head. */
remove_action( 'wp_head', 'wp_generator' );
remove_action( 'wp_head', 'wlwmanifest_link' );
remove_action( 'wp_head', 'rsd_link' );
remove_action( 'wp_head', 'wp_shortlink_wp_head' );
remove_action( 'wp_head', 'feed_links_extra', 3 );

/* 3. Remove oEmbed discovery links + the wp-embed.js script. */
add_action( 'init', function () {
	remove_action( 'wp_head', 'wp_oembed_add_discovery_links' );
	remove_action( 'wp_head', 'wp_oembed_add_host_js' );
}, 20 );
add_action( 'wp_footer', function () { wp_dequeue_script( 'wp-embed' ); } );

/* 4. Preconnect to the Google Fonts hosts (faster font fetch). */
add_filter( 'wp_resource_hints', function ( $hints, $rel ) {
	if ( 'preconnect' === $rel ) {
		$hints[] = 'https://fonts.googleapis.com';
		$hints[] = array( 'href' => 'https://fonts.gstatic.com', 'crossorigin' );
	}
	return $hints;
}, 10, 2 );

/* 5. Dequeue styles a classic theme doesn't need. */
add_action( 'wp_enqueue_scripts', function () {
	wp_dequeue_style( 'classic-theme-styles' );
	wp_dequeue_style( 'global-styles' );
	if ( ! is_user_logged_in() ) {
		wp_dequeue_style( 'dashicons' );
	}

	// Block-library CSS only on pages we know never contain blocks.
	$woo          = function_exists( 'is_shop' );
	$classic_page = is_front_page()
		|| ( $woo && ( is_shop() || is_product() || is_product_taxonomy() || is_cart() || is_checkout() ) )
		|| is_page_template( array( 'template-about.php', 'template-contact.php' ) );
	if ( $classic_page ) {
		wp_dequeue_style( 'wp-block-library' );
		wp_dequeue_style( 'wp-block-library-theme' );
		wp_dequeue_style( 'wc-blocks-style' );
	}
}, 100 );

/* 6. Drop WooCommerce cart-fragments AJAX on content pages.
      (The header cart count is rendered server-side, so we don't need the
      per-page AJAX call. Kept on real shopping pages where live totals matter.) */
add_action( 'wp_enqueue_scripts', function () {
	if ( ! function_exists( 'is_woocommerce' ) ) { return; }
	if ( is_woocommerce() || is_cart() || is_checkout() || is_shop() ) { return; }
	wp_dequeue_script( 'wc-cart-fragments' );
}, 100 );

/* 7. Lighten the admin heartbeat + cap post revisions (DB hygiene). */
add_action( 'init', function () {
	if ( ! defined( 'WP_POST_REVISIONS' ) ) { define( 'WP_POST_REVISIONS', 5 ); }
} );
add_filter( 'heartbeat_settings', function ( $settings ) {
	$settings['interval'] = 60;
	return $settings;
} );
