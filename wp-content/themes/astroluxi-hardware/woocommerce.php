<?php
/**
 * Wrapper cho toàn bộ trang WooCommerce (shop, danh mục, sản phẩm, giỏ, thanh toán).
 *
 * @package AstroLuxi_Hardware
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

get_header();

// Có sidebar bộ lọc trên trang cửa hàng & trang danh mục/thẻ sản phẩm.
$with_sidebar = is_shop() || is_product_taxonomy();
?>
<div class="page-wrap wc-wrap <?php echo $with_sidebar ? 'wc-wrap--sidebar' : ''; ?>">

	<?php if ( $with_sidebar ) : ?>
		<aside class="shop-sidebar">
			<button class="shop-sidebar__toggle" data-filter-toggle>⚙ Filters</button>
			<div class="shop-sidebar__inner" data-filter-panel>
				<?php astroluxi_shop_filters(); ?>
			</div>
		</aside>
	<?php endif; ?>

	<div class="wc-main">
		<?php woocommerce_content(); ?>
	</div>

</div>
<?php
get_footer();
