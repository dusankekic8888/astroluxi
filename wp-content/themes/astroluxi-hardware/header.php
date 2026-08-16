<?php
/**
 * Header
 *
 * @package AstroLuxi_Hardware
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

$cart_count = 0;
if ( class_exists( 'WooCommerce' ) && WC()->cart ) {
	$cart_count = WC()->cart->get_cart_contents_count();
}
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php $al_fav = get_template_directory_uri() . '/favicon.png?v=' . ASTROLUXI_VERSION; ?>
	<link rel="icon" type="image/png" href="<?php echo esc_url( $al_fav ); ?>">
	<link rel="shortcut icon" type="image/png" href="<?php echo esc_url( $al_fav ); ?>">
	<link rel="apple-touch-icon" href="<?php echo esc_url( $al_fav ); ?>">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<!-- Top bar -->
<div class="topbar">
	<div class="container">
		<!-- <div class="topbar__left">
			<span>English ▾</span>
			<span>USD ▾</span>
			<span class="topbar__ship">FREE WORLDWIDE SHIPPING ON ORDERS OVER $75</span>
		</div> -->
		<div class="topbar__links">
			<span class="topbar__socials">
				<a href="#" aria-label="Facebook"><?php echo astroluxi_svg( 'facebook', 14 ); ?></a>
				<a href="#" aria-label="Twitter"><?php echo astroluxi_svg( 'twitter', 14 ); ?></a>
				<a href="#" aria-label="Instagram"><?php echo astroluxi_svg( 'instagram', 14 ); ?></a>
				<a href="#" aria-label="YouTube"><?php echo astroluxi_svg( 'youtube', 14 ); ?></a>
			</span>
			<a class="topbar__account" href="<?php echo esc_url( class_exists( 'WooCommerce' ) ? wc_get_account_endpoint_url( 'dashboard' ) : '#' ); ?>">Login / Register</a>
			<a href="#">Help</a>
		</div>
	</div>
</div>

<!-- Header -->
<header class="site-header">
	<div class="container">
		<a class="brand" href="<?php echo esc_url( home_url( '/' ) ); ?>">
			<?php
			if ( has_custom_logo() ) {
				the_custom_logo();
			} else {
				echo 'Astro<span>Luxi</span>';
			}
			?>
		</a>

		<form class="site-search" role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
			<input type="search" name="s" placeholder="Search crystals, tarot, jewelry..." value="<?php echo get_search_query(); ?>">
			<?php if ( class_exists( 'WooCommerce' ) ) : ?><input type="hidden" name="post_type" value="product"><?php endif; ?>
			<button type="submit" aria-label="Search"><?php echo astroluxi_svg( 'search', 20 ); ?></button>
		</form>

		<div class="header-actions">
			<a class="icon-btn" id="al-wl-open" href="#" title="Wishlist" aria-label="Wishlist"><?php echo astroluxi_svg( 'heart' ); ?><span class="badge al-wl-count" hidden>0</span></a>
			<a class="icon-btn" id="al-cmp-open" href="#" title="Compare" aria-label="Compare"><?php echo astroluxi_svg( 'compare' ); ?><span class="badge al-cmp-count" hidden>0</span></a>
			<a class="icon-btn" href="<?php echo esc_url( class_exists( 'WooCommerce' ) ? wc_get_account_endpoint_url( 'dashboard' ) : '#' ); ?>" title="Account" aria-label="Account"><?php echo astroluxi_svg( 'user' ); ?></a>
			<a class="icon-btn icon-btn--cart" href="<?php echo esc_url( class_exists( 'WooCommerce' ) ? wc_get_cart_url() : '#' ); ?>" title="Cart" aria-label="Cart">
				<?php echo astroluxi_svg( 'bag' ); ?><span class="badge"><?php echo esc_html( $cart_count ); ?></span>
			</a>
		</div>
	</div>
</header>

<!-- Main nav -->
<nav class="mainnav">
	<div class="container">
		<?php
		if ( has_nav_menu( 'primary' ) ) {
			wp_nav_menu( array(
				'theme_location' => 'primary',
				'container'      => false,
				'menu_class'     => '',
				'fallback_cb'    => false,
			) );
		} else {
			?>
			<ul>
				<li><a href="<?php echo esc_url( home_url( '/' ) ); ?>">Home</a></li>
				<li><a href="#">Tarot</a></li>
				<li><a href="#">Crystals</a></li>
				<li><a href="#">Jewelry</a></li>
				<li><a href="#">Readings</a></li>
				<li><a href="#">Books</a></li>
				<li><a href="#">Sale</a></li>
				<li><a href="#">Contact</a></li>
			</ul>
			<?php
		}
		?>
	</div>
</nav>

<main id="content" class="site-main">
