<?php
/**
 * Shop features: Wishlist, Compare and Quick View.
 * Wishlist/Compare persist in the browser (localStorage); Quick View and the
 * list panels fetch product data over AJAX.
 *
 * @package AstroLuxi_Hardware
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/* ---------------------------------------------------------
 * 1. Reusable action buttons (wishlist / compare / quick view)
 * ------------------------------------------------------- */
function astroluxi_product_actions( $product_id ) {
	$product_id = (int) $product_id;
	ob_start();
	?>
	<div class="pc-actions">
		<button type="button" class="pc-act" data-act="wishlist" data-id="<?php echo esc_attr( $product_id ); ?>" title="Add to wishlist" aria-label="Add to wishlist"><?php echo astroluxi_svg( 'heart', 18 ); ?></button>
		<button type="button" class="pc-act" data-act="compare" data-id="<?php echo esc_attr( $product_id ); ?>" title="Compare" aria-label="Compare"><?php echo astroluxi_svg( 'compare', 18 ); ?></button>
		<button type="button" class="pc-act" data-act="quickview" data-id="<?php echo esc_attr( $product_id ); ?>" title="Quick view" aria-label="Quick view"><?php echo astroluxi_svg( 'eye', 18 ); ?></button>
	</div>
	<?php
	return ob_get_clean();
}

/* Add the buttons onto WooCommerce shop-loop cards (overlaid on the image). */
add_action( 'woocommerce_before_shop_loop_item_title', function () {
	global $product;
	if ( $product ) {
		echo astroluxi_product_actions( $product->get_id() ); // phpcs:ignore WordPress.Security.EscapeOutput
	}
}, 15 );

/* ---------------------------------------------------------
 * 2. Assets
 * ------------------------------------------------------- */
add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_script(
		'astroluxi-shop',
		get_template_directory_uri() . '/assets/shop.js',
		array(),
		ASTROLUXI_VERSION,
		true
	);
	wp_localize_script( 'astroluxi-shop', 'AL_SHOP', array(
		'ajax'  => admin_url( 'admin-ajax.php' ),
		'icons' => array(
			'x'     => astroluxi_svg( 'x', 18 ),
			'trash' => astroluxi_svg( 'trash', 16 ),
		),
	) );
} );

/* ---------------------------------------------------------
 * 3. AJAX: Quick View (returns HTML)
 * ------------------------------------------------------- */
function astroluxi_ajax_quickview() {
	$id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
	$p  = $id ? wc_get_product( $id ) : null;
	if ( ! $p ) { wp_send_json_error( 'not_found' ); }

	$desc = $p->get_short_description();
	if ( ! $desc ) { $desc = wp_trim_words( $p->get_description(), 40 ); }

	ob_start();
	?>
	<div class="qv">
		<div class="qv__media"><?php echo $p->get_image( 'large' ); // phpcs:ignore ?></div>
		<div class="qv__info">
			<h2 class="qv__title"><?php echo esc_html( $p->get_name() ); ?></h2>
			<?php if ( wc_review_ratings_enabled() && $p->get_average_rating() ) : ?>
				<div class="qv__rating"><?php echo wc_get_rating_html( $p->get_average_rating() ); // phpcs:ignore ?></div>
			<?php endif; ?>
			<div class="qv__price"><?php echo $p->get_price_html(); // phpcs:ignore ?></div>
			<div class="qv__desc"><?php echo wp_kses_post( wpautop( $desc ) ); ?></div>
			<div class="qv__meta">
				<span><?php echo $p->is_in_stock() ? '✔ In stock' : '✖ Out of stock'; ?></span>
				<?php if ( $p->get_sku() ) : ?><span>SKU: <?php echo esc_html( $p->get_sku() ); ?></span><?php endif; ?>
			</div>
			<div class="qv__actions">
				<a class="btn btn--primary" href="<?php echo esc_url( $p->add_to_cart_url() ); ?>"><?php echo esc_html( $p->add_to_cart_text() ); ?></a>
				<a class="btn btn--ghost" href="<?php echo esc_url( get_permalink( $id ) ); ?>">View full details</a>
			</div>
		</div>
	</div>
	<?php
	wp_send_json_success( ob_get_clean() );
}
add_action( 'wp_ajax_al_quickview', 'astroluxi_ajax_quickview' );
add_action( 'wp_ajax_nopriv_al_quickview', 'astroluxi_ajax_quickview' );

/* ---------------------------------------------------------
 * 4. AJAX: product cards (JSON) for wishlist & compare panels
 * ------------------------------------------------------- */
function astroluxi_ajax_cards() {
	$ids = isset( $_GET['ids'] ) ? array_filter( array_map( 'absint', explode( ',', sanitize_text_field( wp_unslash( $_GET['ids'] ) ) ) ) ) : array();
	$out = array();
	foreach ( array_slice( array_unique( $ids ), 0, 20 ) as $id ) {
		$p = wc_get_product( $id );
		if ( ! $p ) { continue; }

		// Collect attribute specs for the compare table.
		$specs = array();
		foreach ( $p->get_attributes() as $attr ) {
			if ( ! is_object( $attr ) ) { continue; }
			$label = wc_attribute_label( $attr->get_name() );
			if ( $attr->is_taxonomy() ) {
				$terms = wp_get_post_terms( $id, $attr->get_name(), array( 'fields' => 'names' ) );
				$value = is_wp_error( $terms ) ? '' : implode( ', ', $terms );
			} else {
				$value = implode( ', ', (array) $attr->get_options() );
			}
			if ( $value ) { $specs[ $label ] = $value; }
		}

		$img = $p->get_image_id() ? wp_get_attachment_image_url( $p->get_image_id(), 'woocommerce_thumbnail' ) : wc_placeholder_img_src();

		$out[] = array(
			'id'        => $id,
			'title'     => $p->get_name(),
			'price'     => $p->get_price_html(),
			'img'       => $img,
			'permalink' => get_permalink( $id ),
			'add'       => $p->add_to_cart_url(),
			'cat'       => wp_strip_all_tags( wc_get_product_category_list( $id ) ),
			'stock'     => $p->is_in_stock() ? 'In stock' : 'Out of stock',
			'rating'    => (float) $p->get_average_rating(),
			'specs'     => $specs,
		);
	}
	wp_send_json_success( $out );
}
add_action( 'wp_ajax_al_cards', 'astroluxi_ajax_cards' );
add_action( 'wp_ajax_nopriv_al_cards', 'astroluxi_ajax_cards' );
