<?php
/**
 * Front page — AstroLuxi astrology & mystic shop homepage.
 *
 * @package AstroLuxi_Hardware
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

get_header();

$shop_url = class_exists( 'WooCommerce' ) ? wc_get_page_permalink( 'shop' ) : '#';

/* ----- Hero slider -----
 * Mỗi slide: eyebrow, title, desc, rgb (màu quầng sáng), và 'image' (tuỳ chọn).
 * Nếu 'image' có URL → hiển thị ảnh thật; nếu không → hiển thị cảnh thiên thể CSS.
 */
$slides = array(
	array( 'eyebrow' => 'Crystals & Stones', 'title' => 'DISCOVER<br>YOUR ENERGY', 'desc' => 'Hand-picked healing crystals to align your mind, body and spirit.', 'rgb' => '155,122,230', 'image' => '' ),
	array( 'eyebrow' => 'Tarot & Oracle',    'title' => 'READ<br>THE STARS',    'desc' => 'Timeless decks and oracle cards to illuminate your path.', 'rgb' => '212,175,55', 'image' => '' ),
	array( 'eyebrow' => 'Candles & Ritual',  'title' => 'ALIGN WITH<br>THE MOON', 'desc' => 'Hand-poured candles and sacred herbs for every lunar phase.', 'rgb' => '96,165,250', 'image' => '' ),
);

/* ----- Real categories (up to 6) ----- */
$real_cats = astroluxi_product_cats( array( 'hide_empty' => true, 'number' => 6 ) );

/* ----- Products ----- */
$wc_products = astroluxi_get_products( 8 );
?>

<!-- ===================== HERO SLIDER ===================== -->
<section class="hero" id="hero">
	<button class="hero__arrow hero__arrow--prev" data-hero-prev aria-label="Previous">‹</button>
	<button class="hero__arrow hero__arrow--next" data-hero-next aria-label="Next">›</button>
	<div class="hero__track" data-hero-track>
		<?php foreach ( $slides as $s ) : ?>
		<div class="slide" style="--glow: rgb(<?php echo esc_attr( $s['rgb'] ); ?>);">
			<div class="container slide__inner">
				<div class="slide__media">
					<?php if ( ! empty( $s['image'] ) ) : ?>
						<img class="slide__img" src="<?php echo esc_url( $s['image'] ); ?>" alt="<?php echo esc_attr( wp_strip_all_tags( $s['title'] ) ); ?>">
					<?php else : ?>
						<div class="slide__scene" aria-hidden="true">
							<span class="slide__glow"></span>
							<span class="slide__ring slide__ring--1"></span>
							<span class="slide__ring slide__ring--2"></span>
							<span class="slide__orb"></span>
							<span class="slide__stars"></span>
						</div>
					<?php endif; ?>
				</div>
				<div class="slide__copy">
					<span class="eyebrow"><?php echo esc_html( $s['eyebrow'] ); ?></span>
					<h1><?php echo wp_kses( $s['title'], array( 'br' => array() ) ); ?></h1>
					<p><?php echo esc_html( $s['desc'] ); ?></p>
					<div class="slide__btns">
						<a class="btn btn--primary" href="<?php echo esc_url( $shop_url ); ?>">Shop Now</a>
						<a class="btn btn--ghost" href="#products">Explore</a>
					</div>
				</div>
			</div>
		</div>
		<?php endforeach; ?>
	</div>
	<div class="hero__dots" data-hero-dots></div>
</section>

<!-- ===================== CATEGORY TILES ===================== -->
<?php if ( $real_cats ) : ?>
<section class="cat-tiles">
	<?php foreach ( $real_cats as $c ) :
		$tid = get_term_meta( $c->term_id, 'thumbnail_id', true );
		$img = $tid ? wp_get_attachment_image_url( $tid, 'large' ) : '';
	?>
	<a class="cat-tile" href="<?php echo esc_url( get_term_link( $c ) ); ?>"
	   <?php if ( $img ) : ?>style="background-image:url('<?php echo esc_url( $img ); ?>');"<?php endif; ?>>
		<span class="cat-tile__label"><?php echo esc_html( $c->name ); ?></span>
	</a>
	<?php endforeach; ?>
</section>
<?php endif; ?>

<!-- ===================== BESTSELLERS ===================== -->
<section class="section" id="products">
	<div class="container">
		<div class="section-head">
			<span class="eyebrow">Written In The Stars</span>
			<h2>BESTSELLERS</h2>
			<p>The pieces our community reaches for again and again.</p>
		</div>
		<div class="product-grid">
			<?php if ( ! empty( $wc_products ) ) : ?>
				<?php foreach ( $wc_products as $product ) :
					$cat_name = wp_strip_all_tags( wc_get_product_category_list( $product->get_id() ) );
				?>
				<div class="product-card">
					<a href="<?php echo esc_url( get_permalink( $product->get_id() ) ); ?>" class="media">
						<?php
						echo $product->get_image_id()
							? wp_get_attachment_image( $product->get_image_id(), 'woocommerce_thumbnail' )
							: 'Product image';
						?>
						<?php if ( $product->is_on_sale() ) : ?><span class="badge-sale">SALE</span><?php endif; ?>
					</a>
					<?php echo astroluxi_product_actions( $product->get_id() ); ?>
					<div class="body" style="text-align:center;">
						<h3><a href="<?php echo esc_url( get_permalink( $product->get_id() ) ); ?>"><?php echo esc_html( $product->get_name() ); ?></a></h3>
						<span class="cat"><?php echo esc_html( $cat_name ); ?></span>
						<div class="price"><?php echo wp_kses_post( $product->get_price_html() ); ?></div>
					</div>
				</div>
				<?php endforeach; ?>
			<?php else : ?>
				<p style="color:var(--muted);text-align:center;">No products yet.</p>
			<?php endif; ?>
		</div>
		<div style="text-align:center;margin-top:36px;">
			<a class="btn btn--ghost" href="<?php echo esc_url( $shop_url ); ?>">View All Products</a>
		</div>
	</div>
</section>


<!-- ===================== ELEVATE YOUR PRACTICE ===================== -->
<section class="gearup">
	<div class="container gearup__inner">
		<div class="gearup__copy">
			<span class="eyebrow">Rituals & Guides</span>
			<h2>ELEVATE YOUR PRACTICE</h2>
			<p>From new-moon intentions to daily card pulls — explore our video guides and rituals to deepen your connection with the cosmos.</p>
			<div class="slide__btns">
				<a class="btn btn--primary" href="#">Watch Now</a>
				<a class="btn btn--ghost" href="<?php echo esc_url( $shop_url ); ?>">Go To Shop</a>
			</div>
		</div>
		<a class="gearup__video" href="#" aria-label="Play video"><span class="gearup__play">▶</span></a>
	</div>
</section>

<!-- ===================== TESTIMONIAL ===================== -->
<section class="powerbeauty">
	<div class="container powerbeauty__inner">
		<div class="powerbeauty__media">
			<div class="ph ph--lg"></div>
			<div class="ph ph--sm"></div>
		</div>
		<div class="powerbeauty__copy">
			<h2>ALIGNED<br><span>&amp; INSPIRED</span></h2>
			<blockquote>"My AstroLuxi natal chart reading was breathtakingly accurate, and the crystals arrived beautifully packaged. It genuinely shifted how I move through my days."</blockquote>
			<div class="powerbeauty__who">— Kate Abrams, Los Angeles</div>
		</div>
	</div>
</section>

<!-- ===================== FROM THE JOURNAL (BLOG) ===================== -->
<section class="section">
	<div class="container">
		<div class="section-head">
			<span class="eyebrow">Cosmic Insights</span>
			<h2>FROM THE JOURNAL</h2>
		</div>
		<div class="blog-grid">
			<?php
			$recent = get_posts( array( 'numberposts' => 4 ) );
			if ( $recent ) :
				foreach ( $recent as $post ) : setup_postdata( $post ); ?>
				<article class="post-card">
					<a href="<?php the_permalink(); ?>" class="media">
						<?php if ( has_post_thumbnail() ) { the_post_thumbnail( 'medium_large' ); } ?>
						<span class="post-card__date"><b><?php echo esc_html( get_the_date( 'd' ) ); ?></b><?php echo esc_html( get_the_date( 'M' ) ); ?></span>
					</a>
					<div class="body">
						<div class="meta"><?php the_author(); ?> • Astrology</div>
						<h3><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
						<a class="post-card__more" href="<?php the_permalink(); ?>">Read more →</a>
					</div>
				</article>
				<?php endforeach;
				wp_reset_postdata();
			else :
				$demo_posts = array(
					array( '23', 'Nov', 'Your 2026 Zodiac Forecast' ),
					array( '18', 'Nov', 'How To Cleanse Your Crystals' ),
					array( '09', 'Nov', 'A Beginner Guide To Tarot' ),
					array( '02', 'Nov', 'New Moon Ritual For Manifesting' ),
				);
				foreach ( $demo_posts as $dp ) : ?>
				<article class="post-card">
					<div class="media"><span class="post-card__date"><b><?php echo esc_html( $dp[0] ); ?></b><?php echo esc_html( $dp[1] ); ?></span></div>
					<div class="body">
						<div class="meta">AstroLuxi • Astrology</div>
						<h3><?php echo esc_html( $dp[2] ); ?></h3>
						<a class="post-card__more" href="#">Read more →</a>
					</div>
				</article>
				<?php endforeach;
			endif; ?>
		</div>
	</div>
</section>

<!-- ===================== NEWSLETTER ===================== -->
<section class="section newsletter">
	<div class="container">
		<span class="eyebrow">Join The Circle</span>
		<h2>Get moon phases, rituals &amp; exclusive offers in your inbox</h2>
		<form onsubmit="return false;">
			<input type="email" placeholder="Enter your email" required>
			<button class="btn btn--primary" type="submit">Subscribe</button>
		</form>
	</div>
</section>

<?php
get_footer();
