<?php
/**
 * Seed sample data for AstroLuxi — Astrology & Mystic Shop
 * Run: docker compose run --rm wpcli eval-file wp-content/seed-data.php
 *
 * - Creates astrology product categories
 * - Creates / updates products (price in USD, description, stock, attributes)
 * - Generates featured images with GD (offline)
 * Idempotent: running again won't create duplicates.
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }
if ( ! class_exists( 'WooCommerce' ) ) { WP_CLI::error( 'WooCommerce is not active.' ); }

/* =========================================================
 *  Colour palette per category (used for generated images)
 *  Tuned to the navy / gold / blue brand palette.
 * ========================================================= */
$CAT_COLORS = array(
	'tarot'      => array( 0xD4, 0xAF, 0x37 ), // gold
	'crystals'   => array( 0x9B, 0x7A, 0xE6 ), // amethyst
	'jewelry'    => array( 0xE0, 0xBE, 0x4F ), // light gold
	'candles'    => array( 0xE8, 0x8A, 0x5A ), // warm amber
	'incense'    => array( 0x6E, 0xC8, 0xA8 ), // sage green
	'books'      => array( 0x25, 0x63, 0xEB ), // blue
	'divination' => array( 0xC0, 0x84, 0xE0 ), // violet
	'decor'      => array( 0x60, 0xA5, 0xFA ), // celestial blue
);

/* =========================================================
 *  1. Categories
 * ========================================================= */
$categories = array(
	'tarot'      => 'Tarot & Oracle',
	'crystals'   => 'Crystals & Stones',
	'jewelry'    => 'Zodiac Jewelry',
	'candles'    => 'Candles',
	'incense'    => 'Incense & Sage',
	'books'      => 'Astrology Books',
	'divination' => 'Pendulums & Divination',
	'decor'      => 'Celestial Decor',
);

$cat_term_ids = array();
foreach ( $categories as $slug => $name ) {
	$term = term_exists( $slug, 'product_cat' );
	if ( ! $term ) {
		$term = wp_insert_term( $name, 'product_cat', array( 'slug' => $slug ) );
	}
	if ( ! is_wp_error( $term ) ) {
		$cat_term_ids[ $slug ] = (int) $term['term_id'];
	}
}
WP_CLI::log( 'Categories ready: ' . count( $cat_term_ids ) );

/* =========================================================
 *  2. GD image generator
 * ========================================================= */
function al_make_image( $title, $subtitle, $rgb, $path ) {
	$W = 800; $H = 800;
	$img = imagecreatetruecolor( $W, $H );

	// Vertical dark navy gradient background.
	for ( $y = 0; $y < $H; $y++ ) {
		$t = $y / $H;
		$r = (int) ( 0x13 * ( 1 - $t ) + 0x0b * $t );
		$g = (int) ( 0x21 * ( 1 - $t ) + 0x1f * $t );
		$b = (int) ( 0x3b * ( 1 - $t ) + 0x3a * $t );
		$col = imagecolorallocate( $img, $r, $g, $b );
		imageline( $img, 0, $y, $W, $y, $col );
	}

	// Soft accent glow (top-right).
	$accent = imagecolorallocatealpha( $img, $rgb[0], $rgb[1], $rgb[2], 105 );
	$pts = array( $W * 0.55, 0, $W, 0, $W, $H * 0.45, $W * 0.30, $H );
	imagefilledpolygon( $img, $pts, 4, $accent );

	// Decorative celestial ring + a few "stars".
	$accent_solid = imagecolorallocate( $img, $rgb[0], $rgb[1], $rgb[2] );
	imagesetthickness( $img, 5 );
	imageellipse( $img, $W / 2, $H / 2 - 40, 300, 300, $accent_solid );
	imagesetthickness( $img, 2 );
	imageellipse( $img, $W / 2, $H / 2 - 40, 220, 220, $accent_solid );
	$white = imagecolorallocate( $img, 0xff, 0xff, 0xff );
	foreach ( array( array(160,150), array(640,120), array(120,560), array(680,600), array(560,260) ) as $star ) {
		imagefilledellipse( $img, $star[0], $star[1], 6, 6, $white );
	}

	$muted = imagecolorallocate( $img, 0x94, 0xa3, 0xb8 );

	$font_candidates = array(
		WP_CONTENT_DIR . '/themes/twentytwentythree/assets/fonts/inter/Inter-VariableFont_slnt,wght.ttf',
		'/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf',
	);
	$font = '';
	foreach ( $font_candidates as $fc ) {
		if ( file_exists( $fc ) ) { $font = $fc; break; }
	}
	if ( $font ) {
		// Star glyph in the ring.
		$bbox = imagettfbbox( 96, 0, $font, '✦' );
		$tw = $bbox[2] - $bbox[0];
		imagettftext( $img, 96, 0, ( $W - $tw ) / 2, $H / 2 - 5, $accent_solid, $font, '✦' );

		// Product name near the bottom.
		$name = mb_strimwidth( $title, 0, 34, '…', 'UTF-8' );
		$bbox = imagettfbbox( 30, 0, $font, $name );
		$tw = $bbox[2] - $bbox[0];
		imagettftext( $img, 30, 0, ( $W - $tw ) / 2, $H - 90, $white, $font, $name );

		// Category label.
		$bbox = imagettfbbox( 18, 0, $font, $subtitle );
		$tw = $bbox[2] - $bbox[0];
		imagettftext( $img, 18, 0, ( $W - $tw ) / 2, $H - 50, $muted, $font, $subtitle );
	} else {
		al_big_string( $img, strtoupper( $subtitle ), $W / 2, $H / 2 - 30, $accent_solid, 6 );
		al_big_string( $img, $title, $W / 2, $H - 90, $white, 3 );
	}

	imagejpeg( $img, $path, 90 );
	imagedestroy( $img );
	return file_exists( $path );
}

/** Draw a scaled built-in font string (fallback when no TTF). */
function al_big_string( $img, $text, $cx, $cy, $color, $scale ) {
	$fw = imagefontwidth( 5 ); $fh = imagefontheight( 5 );
	$tw = strlen( $text ) * $fw;
	$tmp = imagecreatetruecolor( max( 1, $tw ), $fh );
	$bg  = imagecolorallocate( $tmp, 0, 0, 0 );
	imagecolortransparent( $tmp, $bg );
	imagestring( $tmp, 5, 0, 0, $text, $color );
	imagecopyresized( $img, $tmp, $cx - ( $tw * $scale ) / 2, $cy, 0, 0, $tw * $scale, $fh * $scale, $tw, $fh );
	imagedestroy( $tmp );
}

/** Attach an image to a product as its featured image. */
function al_attach_image( $product_id, $tmp_path, $filename ) {
	$upload = wp_upload_bits( $filename, null, file_get_contents( $tmp_path ) );
	if ( ! empty( $upload['error'] ) ) { return false; }

	$wp_filetype = wp_check_filetype( $upload['file'], null );
	$attach_id   = wp_insert_attachment( array(
		'post_mime_type' => $wp_filetype['type'],
		'post_title'     => sanitize_file_name( $filename ),
		'post_status'    => 'inherit',
	), $upload['file'], $product_id );
	require_once ABSPATH . 'wp-admin/includes/image.php';
	wp_update_attachment_metadata( $attach_id, wp_generate_attachment_metadata( $attach_id, $upload['file'] ) );
	set_post_thumbnail( $product_id, $attach_id );
	return $attach_id;
}

/* =========================================================
 *  3. Products (price in USD; 4th column > 0 = original price for sale)
 * ========================================================= */
$products = array(
	array( 'Rider-Waite Tarot Deck',           'tarot',      24, 0,  'The classic 78-card tarot deck — timeless imagery for intuitive readings.' ),
	array( 'Celestial Oracle Card Set',        'tarot',      29, 0,  'A 44-card oracle deck adorned with lunar and stellar symbolism.' ),
	array( 'Amethyst Crystal Cluster',         'crystals',   39, 0,  'Raw amethyst cluster for calm, clarity and spiritual protection.' ),
	array( 'Rose Quartz Sphere',               'crystals',   28, 34, 'Polished rose quartz sphere — the stone of unconditional love.' ),
	array( 'Clear Quartz Point',               'crystals',   18, 0,  'Master healer crystal that amplifies energy and intention.' ),
	array( 'Black Obsidian Palm Stone',        'crystals',   15, 0,  'Grounding obsidian to shield your aura from negativity.' ),
	array( 'Zodiac Constellation Necklace',    'jewelry',    45, 0,  'Dainty gold-tone necklace featuring your star sign constellation.' ),
	array( 'Moon Phase Bracelet',              'jewelry',    32, 0,  'Adjustable bracelet charting the phases of the moon.' ),
	array( 'Birthstone Signet Ring',           'jewelry',    38, 0,  'Handcrafted ring set with your personal birthstone.' ),
	array( 'Full Moon Ritual Candle',          'candles',    22, 0,  'Hand-poured soy candle infused with jasmine and sandalwood.' ),
	array( 'Chakra Soy Candle Set',            'candles',    34, 42, 'Seven aligned candles to balance and cleanse your energy centres.' ),
	array( 'White Sage Smudge Stick',          'incense',    12, 0,  'Ethically harvested sage bundle for cleansing your space.' ),
	array( 'Palo Santo Bundle',                'incense',    16, 0,  'Sacred wood sticks with a warm, grounding aroma.' ),
	array( 'Lavender Incense Sticks',          'incense',     9, 0,  'Calming lavender incense — 40 hand-rolled sticks.' ),
	array( 'The Complete Astrology Guide',     'books',      27, 0,  'A modern beginner-to-advanced handbook of the zodiac.' ),
	array( 'Moonology Journal',                'books',      21, 0,  'Guided journal to work with lunar cycles and manifest intentions.' ),
	array( 'Rose Quartz Pendulum',             'divination', 19, 0,  'Faceted rose quartz pendulum for dowsing and yes/no guidance.' ),
	array( 'Brass Dowsing Pendulum',           'divination', 23, 0,  'Weighted brass pendulum with a chambered core for messages.' ),
	array( 'Moon Phase Wall Hanging',          'decor',      42, 0,  'Metal wall art depicting the eight phases of the moon.' ),
	array( 'Celestial Star Map Print',         'decor',      35, 0,  'Fine-art print of the night sky — customise to any date.' ),
);

/* Category-specific attribute hints for the Specifications tab. */
$material_by_cat = array(
	'tarot'      => 'Premium card stock',
	'crystals'   => 'Natural gemstone',
	'jewelry'    => '18k gold-plated brass',
	'candles'    => 'Natural soy wax',
	'incense'    => 'Ethically sourced herbs',
	'books'      => 'Paperback',
	'divination' => 'Gemstone & brass',
	'decor'      => 'Metal / fine-art paper',
);

$created = 0; $imaged = 0;
foreach ( $products as $p ) {
	list( $name, $cat_slug, $price, $sale, $desc ) = $p;

	$found = get_posts( array(
		'post_type'      => 'product',
		'title'          => $name,
		'post_status'    => 'any',
		'posts_per_page' => 1,
		'fields'         => 'ids',
	) );
	if ( ! empty( $found ) ) {
		$product = wc_get_product( $found[0] );
	} else {
		$product = new WC_Product_Simple();
		$created++;
	}

	$product->set_name( $name );
	$product->set_status( 'publish' );
	if ( $sale ) {
		$product->set_regular_price( $sale );   // original price (struck through)
		$product->set_sale_price( $price );     // sale price
	} else {
		$product->set_regular_price( $price );
		$product->set_sale_price( '' );
	}
	$product->set_short_description( $desc );
	$product->set_description( $desc . ' Every AstroLuxi piece is chosen with intention and ethically sourced.' );

	// Attributes for the Specifications tab.
	$specs = array(
		'Type'         => $categories[ $cat_slug ],
		'Material'     => $material_by_cat[ $cat_slug ],
		'Zodiac'       => 'All signs',
		'Sourcing'     => 'Ethically sourced',
		'Returns'      => '30-day returns',
	);
	$attributes = array();
	$pos = 0;
	foreach ( $specs as $label => $value ) {
		$attr = new WC_Product_Attribute();
		$attr->set_id( 0 );
		$attr->set_name( $label );
		$attr->set_options( array( $value ) );
		$attr->set_position( $pos++ );
		$attr->set_visible( true );
		$attr->set_variation( false );
		$attributes[] = $attr;
	}
	$product->set_attributes( $attributes );

	$product->set_manage_stock( true );
	$product->set_stock_quantity( wp_rand( 8, 60 ) );
	$product->set_stock_status( 'instock' );
	if ( isset( $cat_term_ids[ $cat_slug ] ) ) {
		$product->set_category_ids( array( $cat_term_ids[ $cat_slug ] ) );
	}
	$pid = $product->save();

	if ( $pid && ! has_post_thumbnail( $pid ) ) {
		$rgb = isset( $CAT_COLORS[ $cat_slug ] ) ? $CAT_COLORS[ $cat_slug ] : array( 0xD4, 0xAF, 0x37 );
		$tmp = wp_tempnam( 'al-' . $pid . '.jpg' );
		if ( al_make_image( $name, $categories[ $cat_slug ], $rgb, $tmp ) ) {
			if ( al_attach_image( $pid, $tmp, sanitize_title( $name ) . '.jpg' ) ) { $imaged++; }
		}
		@unlink( $tmp );
	}
}

/* =========================================================
 *  4. Category thumbnails
 * ========================================================= */
$cat_imaged = 0;
foreach ( $cat_term_ids as $slug => $tid ) {
	if ( get_term_meta( $tid, 'thumbnail_id', true ) ) { continue; }
	$rgb = isset( $CAT_COLORS[ $slug ] ) ? $CAT_COLORS[ $slug ] : array( 0xD4, 0xAF, 0x37 );
	$tmp = wp_tempnam( 'al-cat-' . $slug . '.jpg' );
	if ( al_make_image( $categories[ $slug ], strtoupper( $slug ), $rgb, $tmp ) ) {
		$upload = wp_upload_bits( 'cat-' . $slug . '.jpg', null, file_get_contents( $tmp ) );
		if ( empty( $upload['error'] ) ) {
			$ft  = wp_check_filetype( $upload['file'], null );
			$aid = wp_insert_attachment( array(
				'post_mime_type' => $ft['type'],
				'post_title'     => 'cat-' . $slug,
				'post_status'    => 'inherit',
			), $upload['file'] );
			require_once ABSPATH . 'wp-admin/includes/image.php';
			wp_update_attachment_metadata( $aid, wp_generate_attachment_metadata( $aid, $upload['file'] ) );
			update_term_meta( $tid, 'thumbnail_id', $aid );
			$cat_imaged++;
		}
	}
	@unlink( $tmp );
}

WP_CLI::success( sprintf(
	'Done: %d new products, %d product images, %d category images. Total products: %d.',
	$created, $imaged, $cat_imaged, count( wc_get_products( array( 'limit' => -1, 'return' => 'ids' ) ) )
) );
