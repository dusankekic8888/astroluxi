<?php
/**
 * Landing Pages — custom post type with an admin editor for
 * building standalone product landing pages (content, images, video).
 *
 * @package AstroLuxi_Hardware
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/* ---------------------------------------------------------
 * 1. Register the "Landing Pages" post type
 * ------------------------------------------------------- */
function astroluxi_register_landing_cpt() {
	register_post_type( 'al_landing', array(
		'labels' => array(
			'name'               => __( 'Landing Pages', 'astroluxi-hardware' ),
			'singular_name'      => __( 'Landing Page', 'astroluxi-hardware' ),
			'menu_name'          => __( 'Landing Pages', 'astroluxi-hardware' ),
			'add_new'            => __( 'Add New', 'astroluxi-hardware' ),
			'add_new_item'       => __( 'Add New Landing Page', 'astroluxi-hardware' ),
			'edit_item'          => __( 'Edit Landing Page', 'astroluxi-hardware' ),
			'new_item'           => __( 'New Landing Page', 'astroluxi-hardware' ),
			'view_item'          => __( 'View Landing Page', 'astroluxi-hardware' ),
			'search_items'       => __( 'Search Landing Pages', 'astroluxi-hardware' ),
			'all_items'          => __( 'All Landing Pages', 'astroluxi-hardware' ),
		),
		'public'        => true,
		'has_archive'   => false,
		'menu_icon'     => 'dashicons-align-wide',
		'menu_position' => 25,
		'supports'      => array( 'title', 'editor', 'thumbnail', 'excerpt' ),
		'rewrite'       => array( 'slug' => 'landing' ),
		'show_in_rest'  => true,
	) );
}
add_action( 'init', 'astroluxi_register_landing_cpt' );

/* ---------------------------------------------------------
 * 2. Field definitions (single source of truth)
 * ------------------------------------------------------- */
function astroluxi_landing_fields() {
	return array(
		'tagline'   => array( 'label' => 'Tagline / subtitle', 'type' => 'text', 'desc' => 'Short line shown under the title in the hero.' ),
		'price'     => array( 'label' => 'Price', 'type' => 'text', 'desc' => 'e.g. $1,999 (leave empty to hide).' ),
		'cta_label' => array( 'label' => 'Button label', 'type' => 'text', 'desc' => 'e.g. Pre-order now.' ),
		'cta_url'   => array( 'label' => 'Button link', 'type' => 'text', 'desc' => 'URL the main button points to.' ),
		'youtube'   => array( 'label' => 'YouTube video', 'type' => 'text', 'desc' => 'Full YouTube URL or just the video ID (leave empty to hide the video section).' ),
		'product'   => array( 'label' => 'Linked product (for ordering)', 'type' => 'select', 'desc' => 'The "Order Now" button adds this WooCommerce product to the cart and goes to checkout. Leave empty to just use the button link above.' ),
		'features'  => array( 'label' => 'Features', 'type' => 'textarea', 'desc' => 'One per line, format: <code>Title | Description</code>' ),
		'specs'     => array( 'label' => 'Specifications', 'type' => 'textarea', 'desc' => 'One per line, format: <code>Label | Value</code>' ),
		'gallery'   => array( 'label' => 'Gallery images', 'type' => 'gallery', 'desc' => 'One image URL per line. Use the button to pick from the Media Library.' ),
	);
}

/* ---------------------------------------------------------
 * 3. Meta box
 * ------------------------------------------------------- */
add_action( 'add_meta_boxes', function () {
	add_meta_box(
		'astroluxi_landing_box',
		__( 'Landing Page Content', 'astroluxi-hardware' ),
		'astroluxi_landing_box_render',
		'al_landing',
		'normal',
		'high'
	);
} );

function astroluxi_landing_box_render( $post ) {
	wp_nonce_field( 'astroluxi_landing_save', 'astroluxi_landing_nonce' );
	echo '<style>
		.al-field{margin:0 0 18px}
		.al-field label{display:block;font-weight:600;margin-bottom:5px}
		.al-field input[type=text],.al-field textarea{width:100%}
		.al-field textarea{min-height:120px;font-family:monospace}
		.al-field .description{color:#666;margin-top:4px}
		.al-grid{display:grid;grid-template-columns:1fr 1fr;gap:18px}
	</style>';

	$fields = astroluxi_landing_fields();

	echo '<div class="al-grid">';
	foreach ( array( 'tagline', 'price', 'cta_label', 'cta_url', 'youtube' ) as $key ) {
		$f   = $fields[ $key ];
		$val = get_post_meta( $post->ID, '_al_' . $key, true );
		printf(
			'<div class="al-field"><label for="al_%1$s">%2$s</label><input type="text" id="al_%1$s" name="al_%1$s" value="%3$s"><p class="description">%4$s</p></div>',
			esc_attr( $key ), esc_html( $f['label'] ), esc_attr( $val ), wp_kses_post( $f['desc'] )
		);
	}
	echo '</div>';

	// Linked product dropdown.
	$sel = (int) get_post_meta( $post->ID, '_al_product', true );
	echo '<div class="al-field"><label for="al_product">' . esc_html( $fields['product']['label'] ) . '</label>';
	echo '<select id="al_product" name="al_product" style="max-width:520px">';
	echo '<option value="">— None (use button link above) —</option>';
	if ( function_exists( 'wc_get_products' ) ) {
		$products = wc_get_products( array( 'limit' => -1, 'status' => 'publish', 'orderby' => 'title', 'order' => 'ASC' ) );
		foreach ( $products as $prod ) {
			printf(
				'<option value="%d" %s>%s — %s</option>',
				$prod->get_id(),
				selected( $sel, $prod->get_id(), false ),
				esc_html( $prod->get_name() ),
				esc_html( wp_strip_all_tags( $prod->get_price_html() ) )
			);
		}
	}
	echo '</select>';
	printf( '<p class="description">%s</p></div>', wp_kses_post( $fields['product']['desc'] ) );

	foreach ( array( 'features', 'specs', 'gallery' ) as $key ) {
		$f   = $fields[ $key ];
		$val = get_post_meta( $post->ID, '_al_' . $key, true );
		echo '<div class="al-field">';
		printf( '<label for="al_%1$s">%2$s</label>', esc_attr( $key ), esc_html( $f['label'] ) );
		if ( 'gallery' === $key ) {
			echo '<p><button type="button" class="button" id="al_gallery_pick">＋ Select images from Media Library</button></p>';
		}
		printf( '<textarea id="al_%1$s" name="al_%1$s">%2$s</textarea>', esc_attr( $key ), esc_textarea( $val ) );
		printf( '<p class="description">%s</p>', wp_kses_post( $f['desc'] ) );
		echo '</div>';
	}
}

/* ---------------------------------------------------------
 * 4. Save
 * ------------------------------------------------------- */
add_action( 'save_post_al_landing', function ( $post_id ) {
	if ( ! isset( $_POST['astroluxi_landing_nonce'] ) ||
		! wp_verify_nonce( $_POST['astroluxi_landing_nonce'], 'astroluxi_landing_save' ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) { return; }
	if ( ! current_user_can( 'edit_post', $post_id ) ) { return; }

	foreach ( array_keys( astroluxi_landing_fields() ) as $key ) {
		if ( ! isset( $_POST[ 'al_' . $key ] ) ) { continue; }
		$raw = wp_unslash( $_POST[ 'al_' . $key ] );
		if ( in_array( $key, array( 'features', 'specs', 'gallery' ), true ) ) {
			$value = sanitize_textarea_field( $raw );
		} elseif ( 'cta_url' === $key ) {
			$value = esc_url_raw( $raw );
		} elseif ( 'product' === $key ) {
			$value = absint( $raw );
		} else {
			$value = sanitize_text_field( $raw );
		}
		update_post_meta( $post_id, '_al_' . $key, $value );
	}
} );

/* ---------------------------------------------------------
 * 5. Admin assets (media picker for the gallery field)
 * ------------------------------------------------------- */
add_action( 'admin_enqueue_scripts', function ( $hook ) {
	$screen = get_current_screen();
	if ( ! $screen || 'al_landing' !== $screen->post_type ) { return; }
	wp_enqueue_media();
	wp_add_inline_script( 'jquery-core', "
		jQuery(function($){
			$('#al_gallery_pick').on('click', function(e){
				e.preventDefault();
				var frame = wp.media({ title:'Select images', multiple:true, library:{type:'image'} });
				frame.on('select', function(){
					var urls = [];
					frame.state().get('selection').each(function(a){
						var s = a.toJSON();
						urls.push((s.sizes && s.sizes.large ? s.sizes.large.url : s.url));
					});
					var ta = $('#al_gallery');
					ta.val(($.trim(ta.val()) ? ta.val().replace(/\\s+$/,'') + '\\n' : '') + urls.join('\\n'));
				});
				frame.open();
			});
		});
	" );
} );

/* ---------------------------------------------------------
 * 6. Helpers used by the template
 * ------------------------------------------------------- */

/** Parse "A | B" lines into an array of [A, B] pairs. */
function astroluxi_landing_pairs( $meta ) {
	$rows = array();
	foreach ( preg_split( '/\r\n|\r|\n/', (string) $meta ) as $line ) {
		$line = trim( $line );
		if ( '' === $line ) { continue; }
		$parts = array_map( 'trim', explode( '|', $line, 2 ) );
		$rows[] = array( $parts[0], isset( $parts[1] ) ? $parts[1] : '' );
	}
	return $rows;
}

/** Return a list of non-empty lines. */
function astroluxi_landing_lines( $meta ) {
	return array_values( array_filter( array_map( 'trim', preg_split( '/\r\n|\r|\n/', (string) $meta ) ) ) );
}

/** Extract a YouTube video ID from a URL or raw ID. */
function astroluxi_youtube_id( $input ) {
	$input = trim( (string) $input );
	if ( '' === $input ) { return ''; }
	if ( preg_match( '/[a-zA-Z0-9_-]{11}/', $input ) && ! preg_match( '#[/.?=&]#', $input ) ) {
		return $input; // looks like a bare ID
	}
	if ( preg_match( '#(?:youtu\.be/|v/|embed/|watch\?v=|&v=)([a-zA-Z0-9_-]{11})#', $input, $m ) ) {
		return $m[1];
	}
	return '';
}
