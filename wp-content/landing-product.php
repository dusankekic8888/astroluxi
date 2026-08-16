<?php
/**
 * Create the AM5 WooCommerce product and link it to the landing page
 * so the "Order Now" button becomes a real, orderable purchase.
 * Run: docker compose run --rm wpcli eval-file wp-content/landing-product.php
 * Idempotent.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
if ( ! class_exists( 'WooCommerce' ) ) { WP_CLI::error( 'WooCommerce not active.' ); }

/* 1. Category "Astrophotography". */
$cat = term_exists( 'astrophotography', 'product_cat' );
if ( ! $cat ) { $cat = wp_insert_term( 'Astrophotography', 'product_cat', array( 'slug' => 'astrophotography' ) ); }
$cat_id = is_wp_error( $cat ) ? 0 : (int) $cat['term_id'];

/* 2. Imported image attachment IDs (by _al_source meta). */
function al_att_id( $needle ) {
	$q = get_posts( array(
		'post_type' => 'attachment', 'posts_per_page' => 1, 'fields' => 'ids',
		'meta_query' => array( array( 'key' => '_al_source', 'value' => $needle, 'compare' => 'LIKE' ) ),
	) );
	return $q ? (int) $q[0] : 0;
}
$featured_id = al_att_id( 'complete-setup' );
$gallery_ids = array_values( array_filter( array(
	al_att_id( 'side-view' ), al_att_id( 'telescope-setup' ), al_att_id( 'hand-controller' ),
	al_att_id( 'polar-alignment' ), al_att_id( 'tc40-carbon-fiber-tripod-head' ),
	al_att_id( 'tripod-folded' ), al_att_id( 'tracking-mount' ),
) ) );

/* 3. Create / update the product. */
$name  = 'AstroLuxi AM5 Harmonic Equatorial Mount + TC40 Carbon Tripod';
$found = get_posts( array( 'post_type' => 'product', 'title' => $name, 'post_status' => 'any', 'posts_per_page' => 1, 'fields' => 'ids' ) );
$product = $found ? wc_get_product( $found[0] ) : new WC_Product_Simple();

$product->set_name( $name );
$product->set_status( 'publish' );
$product->set_catalog_visibility( 'visible' );
$product->set_regular_price( 1999 );
$product->set_sku( 'ALX-AM5-TC40' );
$product->set_short_description( 'Grab-and-go harmonic equatorial mount with a TC40 carbon-fiber tripod — no counterweights, 13 kg payload, Wi-Fi control.' );
$product->set_description( 'The AstroLuxi AM5 is a harmonic (strain-wave) equatorial mount that carries up to 13 kg with zero counterweight. Paired with the TC40 carbon-fiber tripod, it is a full imaging rig you can carry in one hand. Includes mount head, TC40 tripod, hand controller and USB-C cable.' );
$product->set_manage_stock( true );
$product->set_stock_quantity( 25 );
$product->set_stock_status( 'instock' );
if ( $cat_id ) { $product->set_category_ids( array( $cat_id ) ); }
if ( $featured_id ) { $product->set_image_id( $featured_id ); }
if ( $gallery_ids ) { $product->set_gallery_image_ids( $gallery_ids ); }
$pid = $product->save();

/* 4. Link the product to the landing page + set the button label. */
$landing = get_posts( array( 'post_type' => 'al_landing', 'name' => 'harmonic-equatorial-mount', 'post_status' => 'any', 'posts_per_page' => 1, 'fields' => 'ids' ) );
if ( $landing ) {
	update_post_meta( $landing[0], '_al_product', $pid );
	update_post_meta( $landing[0], '_al_cta_label', 'Order Now' );
}

WP_CLI::success( sprintf( 'Product #%d created (%s) and linked to landing #%d. Order Now is now live.', $pid, wc_price( 1999 ), $landing ? $landing[0] : 0 ) );
