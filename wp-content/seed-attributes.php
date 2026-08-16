<?php
/**
 * Create a global "Intention" attribute and assign it to products,
 * so the layered-nav filter works on the shop sidebar.
 * Run: docker compose run --rm wpcli eval-file wp-content/seed-attributes.php
 * Idempotent.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
if ( ! class_exists( 'WooCommerce' ) ) { WP_CLI::error( 'WooCommerce is not active.' ); }

/* 1. Ensure global attribute taxonomy `pa_intention` exists. */
$attr_id = wc_attribute_taxonomy_id_by_name( 'intention' );
if ( ! $attr_id ) {
	$attr_id = wc_create_attribute( array(
		'name'         => 'Intention',
		'slug'         => 'intention',
		'type'         => 'select',
		'order_by'     => 'name',
		'has_archives' => false,
	) );
	if ( is_wp_error( $attr_id ) ) { WP_CLI::error( $attr_id->get_error_message() ); }
	WP_CLI::log( 'Created attribute Intention (#' . $attr_id . ')' );
}

$taxonomy = 'pa_intention';
if ( ! taxonomy_exists( $taxonomy ) ) {
	register_taxonomy( $taxonomy, 'product', array( 'hierarchical' => false, 'show_ui' => false, 'query_var' => true ) );
}

/* 2. Ensure the intention terms exist. */
$intentions = array( 'Love', 'Protection', 'Clarity', 'Abundance', 'Calm', 'Energy' );
foreach ( $intentions as $t ) {
	if ( ! term_exists( $t, $taxonomy ) ) {
		wp_insert_term( $t, $taxonomy );
	}
}

/* 3. Map each product (by name) to 1–2 intentions. */
$map = array(
	'Rider-Waite Tarot Deck'        => array( 'Clarity' ),
	'Celestial Oracle Card Set'     => array( 'Clarity', 'Energy' ),
	'Amethyst Crystal Cluster'      => array( 'Calm', 'Protection' ),
	'Rose Quartz Sphere'            => array( 'Love' ),
	'Clear Quartz Point'            => array( 'Clarity', 'Energy' ),
	'Black Obsidian Palm Stone'     => array( 'Protection' ),
	'Zodiac Constellation Necklace' => array( 'Abundance' ),
	'Moon Phase Bracelet'           => array( 'Calm' ),
	'Birthstone Signet Ring'        => array( 'Love', 'Abundance' ),
	'Full Moon Ritual Candle'       => array( 'Calm', 'Love' ),
	'Chakra Soy Candle Set'         => array( 'Energy', 'Calm' ),
	'White Sage Smudge Stick'       => array( 'Protection' ),
	'Palo Santo Bundle'             => array( 'Protection', 'Calm' ),
	'Lavender Incense Sticks'       => array( 'Calm' ),
	'The Complete Astrology Guide'  => array( 'Clarity' ),
	'Moonology Journal'             => array( 'Clarity', 'Abundance' ),
	'Rose Quartz Pendulum'          => array( 'Love', 'Clarity' ),
	'Brass Dowsing Pendulum'        => array( 'Clarity' ),
	'Moon Phase Wall Hanging'       => array( 'Calm' ),
	'Celestial Star Map Print'      => array( 'Abundance' ),
);

$done = 0;
foreach ( $map as $name => $terms ) {
	$found = get_posts( array(
		'post_type' => 'product', 'title' => $name, 'post_status' => 'any',
		'posts_per_page' => 1, 'fields' => 'ids',
	) );
	if ( empty( $found ) ) { continue; }
	$pid = $found[0];

	// Attach the taxonomy terms to the product.
	wp_set_object_terms( $pid, $terms, $taxonomy, false );

	// Register the taxonomy attribute on the product (keep existing custom attributes).
	$product     = wc_get_product( $pid );
	$attributes  = $product->get_attributes();

	$term_ids = array();
	foreach ( $terms as $t ) {
		$term = get_term_by( 'name', $t, $taxonomy );
		if ( $term ) { $term_ids[] = $term->term_id; }
	}

	$a = new WC_Product_Attribute();
	$a->set_id( wc_attribute_taxonomy_id_by_name( 'intention' ) );
	$a->set_name( $taxonomy );
	$a->set_options( $term_ids );
	$a->set_position( 10 );
	$a->set_visible( true );
	$a->set_variation( false );

	$attributes[ $taxonomy ] = $a;
	$product->set_attributes( $attributes );
	$product->save();
	$done++;
}

WP_CLI::success( "Assigned Intention to {$done} products." );
