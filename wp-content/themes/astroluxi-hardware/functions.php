<?php
/**
 * AstroLuxi Hardware - functions & definitions
 *
 * @package AstroLuxi_Hardware
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

define( 'ASTROLUXI_VERSION', '1.9.2' );

// Landing Pages (custom post type + admin editor).
require_once get_template_directory() . '/inc/landing.php';

// Shop features: wishlist, compare, quick view.
require_once get_template_directory() . '/inc/shop-features.php';

// Front-end performance tweaks.
require_once get_template_directory() . '/inc/performance.php';

/* ---------------------------------------------------------
 * Theme setup
 * ------------------------------------------------------- */
function astroluxi_setup() {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script' ) );
	add_theme_support( 'custom-logo', array( 'height' => 48, 'width' => 200, 'flex-width' => true ) );

	// WooCommerce
	add_theme_support( 'woocommerce' );
	add_theme_support( 'wc-product-gallery-zoom' );
	add_theme_support( 'wc-product-gallery-lightbox' );
	add_theme_support( 'wc-product-gallery-slider' );

	register_nav_menus( array(
		'primary' => __( 'Primary Menu', 'astroluxi-hardware' ),
		'footer'  => __( 'Footer Menu', 'astroluxi-hardware' ),
	) );
}
add_action( 'after_setup_theme', 'astroluxi_setup' );

/* ---------------------------------------------------------
 * Assets
 * ------------------------------------------------------- */
function astroluxi_assets() {
	wp_enqueue_style(
		'inter-font',
		'https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800;900&display=swap',
		array(),
		null
	);
	wp_enqueue_style( 'astroluxi-style', get_stylesheet_uri(), array(), ASTROLUXI_VERSION );

	// CSS riêng cho WooCommerce (nền tối) - chỉ nạp khi WooCommerce hoạt động
	if ( class_exists( 'WooCommerce' ) ) {
		wp_enqueue_style(
			'astroluxi-woo',
			get_template_directory_uri() . '/assets/woocommerce.css',
			array( 'astroluxi-style' ),
			ASTROLUXI_VERSION
		);
		// Bật thanh trượt giá trên trang Shop / danh mục
		if ( function_exists( 'is_shop' ) && ( is_shop() || is_product_taxonomy() ) ) {
			wp_enqueue_script( 'wc-price-slider' );
		}
	}

	wp_enqueue_script(
		'astroluxi-main',
		get_template_directory_uri() . '/assets/main.js',
		array(),
		ASTROLUXI_VERSION,
		true
	);
}
add_action( 'wp_enqueue_scripts', 'astroluxi_assets' );

/* ---------------------------------------------------------
 * Widget area (footer)
 * ------------------------------------------------------- */
function astroluxi_widgets() {
	register_sidebar( array(
		'name'          => __( 'Footer Column', 'astroluxi-hardware' ),
		'id'            => 'footer-1',
		'before_widget' => '<div class="footer-widget">',
		'after_widget'  => '</div>',
		'before_title'  => '<h4>',
		'after_title'   => '</h4>',
	) );

	register_sidebar( array(
		'name'          => __( 'Shop Filters', 'astroluxi-hardware' ),
		'id'            => 'shop-sidebar',
		'description'   => __( 'Displayed in the left column on shop / category pages.', 'astroluxi-hardware' ),
		'before_widget' => '<div class="filter-widget %2$s">',
		'after_widget'  => '</div>',
		'before_title'  => '<h4 class="filter-widget__title">',
		'after_title'   => '</h4>',
	) );
}
add_action( 'widgets_init', 'astroluxi_widgets' );

/* ---------------------------------------------------------
 * WooCommerce tweaks
 * ------------------------------------------------------- */
// Số sản phẩm mỗi trang
add_filter( 'loop_shop_per_page', function () { return 12; } );

// Bộ lọc Availability: On sale (?filter_sale=1) & In stock (?filter_stock=1).
add_action( 'woocommerce_product_query', function ( $q ) {
	if ( ! empty( $_GET['filter_sale'] ) ) {
		$on_sale = wc_get_product_ids_on_sale();
		$q->set( 'post__in', array_merge( array( 0 ), $on_sale ) );
	}
	if ( ! empty( $_GET['filter_stock'] ) ) {
		$meta_query   = (array) $q->get( 'meta_query' );
		$meta_query[] = array( 'key' => '_stock_status', 'value' => 'instock' );
		$q->set( 'meta_query', $meta_query );
	}
} );

// Số cột lưới sản phẩm
add_filter( 'loop_shop_columns', function () { return 4; } );

// Bỏ wrapper mặc định của WooCommerce; layout do woocommerce.php của theme đảm nhiệm.
remove_action( 'woocommerce_before_main_content', 'woocommerce_output_content_wrapper', 10 );
remove_action( 'woocommerce_after_main_content', 'woocommerce_output_content_wrapper_end', 10 );

// Bỏ sidebar mặc định của WooCommerce (theme tự xử lý).
remove_action( 'woocommerce_sidebar', 'woocommerce_get_sidebar', 10 );

// Clear "Add to cart" button label.
add_filter( 'woocommerce_product_add_to_cart_text', function ( $text ) {
	return __( 'Add to cart', 'astroluxi-hardware' );
} );

/* ---- Trang sản phẩm đơn nâng cao ---- */

// Cấu hình sản phẩm liên quan: 4 sản phẩm, 4 cột.
add_filter( 'woocommerce_output_related_products_args', function ( $args ) {
	$args['posts_per_page'] = 4;
	$args['columns']        = 4;
	return $args;
} );

// Customise tabs: rename, reorder, add a Specifications tab.
add_filter( 'woocommerce_product_tabs', function ( $tabs ) {
	if ( isset( $tabs['description'] ) ) {
		$tabs['description']['title']    = __( 'Description', 'astroluxi-hardware' );
		$tabs['description']['priority'] = 10;
	}
	// Replace default "Additional information" with a custom Details tab.
	unset( $tabs['additional_information'] );

	global $product;
	if ( $product && $product->has_attributes() ) {
		$tabs['astro_specs'] = array(
			'title'    => __( 'Details', 'astroluxi-hardware' ),
			'priority' => 20,
			'callback' => 'astroluxi_specs_tab_content',
		);
	}

	if ( isset( $tabs['reviews'] ) ) {
		$tabs['reviews']['title']    = __( 'Reviews', 'astroluxi-hardware' );
		$tabs['reviews']['priority'] = 30;
	}
	return $tabs;
}, 20 );

// Details tab content.
function astroluxi_specs_tab_content() {
	global $product;
	if ( ! $product ) { return; }

	echo '<h2>Product Details</h2>';

	// Standard WooCommerce attributes table.
	wc_display_product_attributes( $product );

	// Extra info: SKU, stock.
	echo '<table class="shop_attributes astro-extra-specs"><tbody>';
	if ( $product->get_sku() ) {
		printf( '<tr><th>SKU</th><td>%s</td></tr>', esc_html( $product->get_sku() ) );
	}
	printf(
		'<tr><th>Availability</th><td>%s</td></tr>',
		$product->is_in_stock()
			? esc_html( sprintf( 'In stock (%d available)', (int) $product->get_stock_quantity() ) )
			: 'Out of stock'
	);
	echo '</tbody></table>';
}

/* ---------------------------------------------------------
 * Helper: lấy danh sách sản phẩm WooCommerce (nếu có)
 *
 * Trả về mảng các sản phẩm; nếu chưa cài WooCommerce hoặc
 * chưa có sản phẩm thì trả về mảng rỗng để template dùng
 * dữ liệu mẫu thay thế.
 * ------------------------------------------------------- */
function astroluxi_get_products( $limit = 8 ) {
	if ( ! class_exists( 'WooCommerce' ) || ! function_exists( 'wc_get_products' ) ) {
		return array();
	}
	$products = wc_get_products( array(
		'status'  => 'publish',
		'limit'   => $limit,
		'orderby' => 'date',
		'order'   => 'DESC',
	) );
	return is_array( $products ) ? $products : array();
}

/**
 * Dữ liệu sản phẩm mẫu (fallback khi chưa có sản phẩm thật)
 */
function astroluxi_demo_products() {
	return array(
		array( 'cat' => 'Mainboard', 'name' => 'ASUS ROG Maximus IX', 'price' => '12.490.000₫', 'old' => '', 'sale' => false ),
		array( 'cat' => 'VGA',       'name' => 'NVIDIA TITAN V 12GB',  'price' => '28.990.000₫', 'old' => '', 'sale' => true ),
		array( 'cat' => 'Case',      'name' => 'NZXT H440 Mid-Tower',   'price' => '3.290.000₫',  'old' => '3.990.000₫', 'sale' => true ),
		array( 'cat' => 'CPU',       'name' => 'Intel Core i9-14900K',  'price' => '14.190.000₫', 'old' => '', 'sale' => false ),
		array( 'cat' => 'RAM',       'name' => 'Corsair Vengeance 32GB','price' => '2.690.000₫',  'old' => '', 'sale' => false ),
		array( 'cat' => 'SSD',       'name' => 'Samsung 990 Pro 2TB',   'price' => '4.490.000₫',  'old' => '5.290.000₫', 'sale' => true ),
		array( 'cat' => 'PSU',       'name' => 'Seasonic Prime 850W',   'price' => '3.890.000₫',  'old' => '', 'sale' => false ),
		array( 'cat' => 'Cooler',    'name' => 'NZXT Kraken X63 AIO',   'price' => '3.190.000₫',  'old' => '', 'sale' => false ),
	);
}

/**
 * Lấy danh mục sản phẩm WooCommerce (cấp cha) cho mega menu / sidebar.
 */
function astroluxi_product_cats( $args = array() ) {
	if ( ! taxonomy_exists( 'product_cat' ) ) {
		return array();
	}
	$defaults = array(
		'taxonomy'   => 'product_cat',
		'hide_empty' => false,
		'parent'     => 0,
		'orderby'    => 'name',
		'order'      => 'ASC',
	);
	$terms = get_terms( wp_parse_args( $args, $defaults ) );
	return is_wp_error( $terms ) ? array() : $terms;
}

/**
 * Inline SVG icon set (Feather-style line icons, stroke = currentColor).
 * Usage: echo astroluxi_svg( 'search' );
 */
function astroluxi_svg( $name, $size = 20 ) {
	$paths = array(
		'search'    => '<circle cx="11" cy="11" r="7"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>',
		'heart'     => '<path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.6l-1-1a5.5 5.5 0 1 0-7.8 7.8l1 1L12 21l7.8-7.6 1-1a5.5 5.5 0 0 0 0-7.8z"/>',
		'compare'   => '<polyline points="17 1 21 5 17 9"/><path d="M3 11V9a4 4 0 0 1 4-4h14"/><polyline points="7 23 3 19 7 15"/><path d="M21 13v2a4 4 0 0 1-4 4H3"/>',
		'user'      => '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
		'bag'       => '<path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/>',
		'chevron'   => '<polyline points="6 9 12 15 18 9"/>',
		'eye'       => '<path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7-11-7-11-7z"/><circle cx="12" cy="12" r="3"/>',
		'x'         => '<line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>',
		'trash'     => '<polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>',
		'grid'      => '<rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/>',
		'facebook'  => '<path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"/>',
		'instagram' => '<rect x="2" y="2" width="20" height="20" rx="5"/><circle cx="12" cy="12" r="4"/><line x1="17.5" y1="6.5" x2="17.5" y2="6.5"/>',
		'twitter'   => '<path d="M23 3a10.9 10.9 0 0 1-3.14 1.53 4.48 4.48 0 0 0-7.86 3v1A10.66 10.66 0 0 1 3 4s-4 9 5 13a11.64 11.64 0 0 1-7 2c9 5 20 0 20-11.5a4.5 4.5 0 0 0-.08-.83A7.72 7.72 0 0 0 23 3z"/>',
		'youtube'   => '<path d="M22.5 6.4a2.8 2.8 0 0 0-1.9-2C18.9 4 12 4 12 4s-6.9 0-8.6.4a2.8 2.8 0 0 0-1.9 2A29 29 0 0 0 1 12a29 29 0 0 0 .5 5.6 2.8 2.8 0 0 0 1.9 2C5.1 20 12 20 12 20s6.9 0 8.6-.4a2.8 2.8 0 0 0 1.9-2A29 29 0 0 0 23 12a29 29 0 0 0-.5-5.6z"/><polygon points="9.75 15.02 15.5 12 9.75 8.98 9.75 15.02"/>',
	);
	if ( ! isset( $paths[ $name ] ) ) { return ''; }
	return sprintf(
		'<svg class="al-ico al-ico--%1$s" width="%2$d" height="%2$d" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">%3$s</svg>',
		esc_attr( $name ),
		(int) $size,
		$paths[ $name ]
	);
}

/**
 * Emoji icon gợi ý theo slug danh mục (cho mega menu).
 */
function astroluxi_cat_icon( $slug ) {
	$map = array(
		'mainboard' => '🖥️', 'cpu' => '⚙️', 'vga' => '🎮', 'ram' => '🧠',
		'ssd' => '💾', 'psu' => '🔌', 'case' => '📦', 'cooler' => '❄️',
		'monitor' => '🖵', 'accessory' => '🕹️',
	);
	return isset( $map[ $slug ] ) ? $map[ $slug ] : '🔧';
}

/**
 * Render bộ lọc trang Shop (gọi trong woocommerce.php).
 * Dùng trực tiếp các widget WooCommerce + một khối danh mục tùy chỉnh,
 * không phụ thuộc cấu hình widget trong admin.
 */
function astroluxi_shop_filters() {
	if ( ! class_exists( 'WooCommerce' ) ) { return; }

	$current = is_product_category() ? get_queried_object_id() : 0;

	// --- Block: Categories ---
	echo '<div class="filter-widget">';
	echo '<h4 class="filter-widget__title">Categories</h4>';
	echo '<ul class="filter-cats">';
	printf(
		'<li class="%s"><a href="%s">All products</a></li>',
		( is_shop() ? 'is-active' : '' ),
		esc_url( wc_get_page_permalink( 'shop' ) )
	);
	foreach ( astroluxi_product_cats( array( 'hide_empty' => true ) ) as $cat ) {
		printf(
			'<li class="%s"><a href="%s"><span>%s %s</span><em>%d</em></a></li>',
			( $current === (int) $cat->term_id ? 'is-active' : '' ),
			esc_url( get_term_link( $cat ) ),
			esc_html( astroluxi_cat_icon( $cat->slug ) ),
			esc_html( $cat->name ),
			(int) $cat->count
		);
	}
	echo '</ul></div>';

	// --- Block: Availability (On sale / In stock) ---
	$base       = is_product_category() ? get_term_link( get_queried_object() ) : wc_get_page_permalink( 'shop' );
	$is_sale    = ! empty( $_GET['filter_sale'] );
	$is_stock   = ! empty( $_GET['filter_stock'] );
	echo '<div class="filter-widget">';
	echo '<h4 class="filter-widget__title">Availability</h4>';
	echo '<ul class="filter-toggles">';
	printf(
		'<li class="%s"><a href="%s"><span class="filter-toggles__box"></span> On sale</a></li>',
		( $is_sale ? 'is-active' : '' ),
		esc_url( $is_sale ? remove_query_arg( 'filter_sale', $base ) : add_query_arg( 'filter_sale', 1, $base ) )
	);
	printf(
		'<li class="%s"><a href="%s"><span class="filter-toggles__box"></span> In stock only</a></li>',
		( $is_stock ? 'is-active' : '' ),
		esc_url( $is_stock ? remove_query_arg( 'filter_stock', $base ) : add_query_arg( 'filter_stock', 1, $base ) )
	);
	echo '</ul></div>';

	// --- Block: Active filters (layered nav) ---
	if ( class_exists( 'WC_Widget_Layered_Nav_Filters' ) ) {
		the_widget( 'WC_Widget_Layered_Nav_Filters', array( 'title' => 'Active filters' ) );
	}

	// --- Block: Shop by Intention (global attribute) ---
	if ( class_exists( 'WC_Widget_Layered_Nav' ) && taxonomy_exists( 'pa_intention' ) ) {
		the_widget( 'WC_Widget_Layered_Nav', array(
			'title'        => 'Shop by Intention',
			'attribute'    => 'intention',
			'query_type'   => 'or',
			'display_type' => 'list',
		) );
	}

	// --- Block: Filter by price ---
	if ( class_exists( 'WC_Widget_Price_Filter' ) ) {
		the_widget( 'WC_Widget_Price_Filter', array( 'title' => 'Filter by price' ) );
	}

	// --- Block: Filter by rating ---
	if ( class_exists( 'WC_Widget_Rating_Filter' ) ) {
		the_widget( 'WC_Widget_Rating_Filter', array( 'title' => 'Rating' ) );
	}

	// --- Block: Bestsellers ---
	if ( class_exists( 'WC_Widget_Products' ) ) {
		the_widget( 'WC_Widget_Products', array(
			'title'   => 'Bestsellers',
			'number'  => 4,
			'show'    => 'featured',
			'orderby' => 'date',
		) );
	}
}

/* ---------------------------------------------------------
 * Xử lý form Liên hệ
 * ------------------------------------------------------- */
function astroluxi_handle_contact() {
	$referer = ! empty( $_POST['al_redirect'] )
		? esc_url_raw( wp_unslash( $_POST['al_redirect'] ) )
		: ( wp_get_referer() ? wp_get_referer() : home_url( '/' ) );

	// Kiểm tra nonce.
	if ( ! isset( $_POST['astroluxi_contact_nonce'] ) ||
		! wp_verify_nonce( $_POST['astroluxi_contact_nonce'], 'astroluxi_contact' ) ) {
		wp_safe_redirect( add_query_arg( 'contact', 'error', $referer ) );
		exit;
	}

	$name    = sanitize_text_field( wp_unslash( $_POST['al_name'] ?? '' ) );
	$email   = sanitize_email( wp_unslash( $_POST['al_email'] ?? '' ) );
	$phone   = sanitize_text_field( wp_unslash( $_POST['al_phone'] ?? '' ) );
	$subject = sanitize_text_field( wp_unslash( $_POST['al_subject'] ?? '' ) );
	$message = sanitize_textarea_field( wp_unslash( $_POST['al_message'] ?? '' ) );

	if ( empty( $name ) || ! is_email( $email ) || empty( $message ) ) {
		wp_safe_redirect( add_query_arg( 'contact', 'error', $referer ) );
		exit;
	}

	// Lưu lại thành bản ghi (custom post) để không mất dù email chưa cấu hình SMTP.
	wp_insert_post( array(
		'post_type'    => 'astro_contact',
		'post_status'  => 'private',
		'post_title'   => sprintf( '%s - %s', $name, $subject ? $subject : 'Contact' ),
		'post_content' => sprintf( "Tên: %s\nEmail: %s\nSĐT: %s\n\n%s", $name, $email, $phone, $message ),
	) );

	// Gửi email (best-effort - cần SMTP để thực sự gửi).
	$admin_email = get_option( 'admin_email' );
	$body        = "Tên: $name\nEmail: $email\nSĐT: $phone\nChủ đề: $subject\n\n$message";
	wp_mail( $admin_email, '[AstroLuxi] New contact from ' . $name, $body, array( 'Reply-To: ' . $email ) );

	wp_safe_redirect( add_query_arg( 'contact', 'sent', $referer ) );
	exit;
}
add_action( 'admin_post_astroluxi_contact', 'astroluxi_handle_contact' );
add_action( 'admin_post_nopriv_astroluxi_contact', 'astroluxi_handle_contact' );

// Đăng ký post type lưu liên hệ (ẩn, chỉ để lưu trữ).
add_action( 'init', function () {
	register_post_type( 'astro_contact', array(
		'label'    => 'Contact Messages',
		'public'   => false,
		'show_ui'  => true,
		'supports' => array( 'title', 'editor' ),
		'menu_icon'=> 'dashicons-email',
	) );
} );

/* ---------------------------------------------------------
 * Build PC tương tác
 * ------------------------------------------------------- */

/**
 * Danh sách hạng mục linh kiện cho công cụ Build PC (theo thứ tự lắp).
 */
function astroluxi_build_config() {
	return array(
		'crystals'   => array( 'label' => 'Crystal',      'icon' => '🔮', 'required' => true ),
		'tarot'      => array( 'label' => 'Tarot Deck',   'icon' => '🃏', 'required' => true ),
		'candles'    => array( 'label' => 'Candle',       'icon' => '🕯️', 'required' => true ),
		'incense'    => array( 'label' => 'Incense',      'icon' => '🌿', 'required' => true ),
		'jewelry'    => array( 'label' => 'Jewelry',      'icon' => '📿', 'required' => false ),
		'books'      => array( 'label' => 'Book',         'icon' => '📖', 'required' => false ),
	);
}

/**
 * Lấy sản phẩm trong một danh mục (dùng cho dropdown Build PC).
 */
function astroluxi_products_in_cat( $slug, $limit = 30 ) {
	if ( ! function_exists( 'wc_get_products' ) ) { return array(); }
	$products = wc_get_products( array(
		'status'   => 'publish',
		'limit'    => $limit,
		'category' => array( $slug ),
		'orderby'  => 'price',
		'order'    => 'ASC',
	) );
	return is_array( $products ) ? $products : array();
}

/**
 * Handler: thêm nhiều sản phẩm vào giỏ qua ?al_build=ID1,ID2,...
 */
add_action( 'template_redirect', function () {
	if ( empty( $_GET['al_build'] ) || ! class_exists( 'WooCommerce' ) || ! WC()->cart ) {
		return;
	}
	$ids   = array_filter( array_map( 'absint', explode( ',', sanitize_text_field( wp_unslash( $_GET['al_build'] ) ) ) ) );
	$added = 0;
	foreach ( array_unique( $ids ) as $id ) {
		if ( 'product' === get_post_type( $id ) ) {
			if ( WC()->cart->add_to_cart( $id ) ) { $added++; }
		}
	}
	wc_add_notice( sprintf( 'Added %d item(s) to your cart.', $added ), $added ? 'success' : 'error' );
	wp_safe_redirect( $added ? wc_get_cart_url() : wc_get_page_permalink( 'shop' ) );
	exit;
} );

/* ---------------------------------------------------------
 * Body class
 * ------------------------------------------------------- */
add_filter( 'body_class', function ( $classes ) {
	$classes[] = 'astroluxi';
	return $classes;
} );
