<?php
/**
 * Single Landing Page template.
 *
 * @package AstroLuxi_Hardware
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

get_header();

while ( have_posts() ) :
	the_post();

	$id        = get_the_ID();
	$tagline   = get_post_meta( $id, '_al_tagline', true );
	$price     = get_post_meta( $id, '_al_price', true );
	$cta_label = get_post_meta( $id, '_al_cta_label', true );
	$cta_url   = get_post_meta( $id, '_al_cta_url', true );
	$yt_id     = astroluxi_youtube_id( get_post_meta( $id, '_al_youtube', true ) );
	$features  = astroluxi_landing_pairs( get_post_meta( $id, '_al_features', true ) );
	$specs     = astroluxi_landing_pairs( get_post_meta( $id, '_al_specs', true ) );
	$gallery   = astroluxi_landing_lines( get_post_meta( $id, '_al_gallery', true ) );

	// Linked WooCommerce product -> real ordering.
	$product_id = (int) get_post_meta( $id, '_al_product', true );
	$product    = ( $product_id && function_exists( 'wc_get_product' ) ) ? wc_get_product( $product_id ) : null;

	$cta_label  = $cta_label ? $cta_label : 'Order Now';
	if ( $product && $product->is_purchasable() && $product->is_in_stock() ) {
		$cta_url = add_query_arg( 'add-to-cart', $product_id, wc_get_checkout_url() );
		if ( ! $price ) { $price = wp_strip_all_tags( $product->get_price_html() ); }
	} else {
		$cta_url = $cta_url ? $cta_url : '#lp-cta';
	}
?>

<article class="lp">

	<!-- HERO -->
	<section class="lp-hero">
		<div class="container lp-hero__inner">
			<div class="lp-hero__copy">
				<span class="eyebrow">AstroLuxi Astrophotography</span>
				<h1><?php the_title(); ?></h1>
				<?php if ( $tagline ) : ?><p class="lp-hero__tagline"><?php echo esc_html( $tagline ); ?></p><?php endif; ?>
				<?php if ( $price ) : ?><div class="lp-hero__price"><?php echo esc_html( $price ); ?></div><?php endif; ?>
				<div class="slide__btns">
					<a class="btn btn--primary" href="<?php echo esc_url( $cta_url ); ?>"><?php echo esc_html( $cta_label ); ?></a>
					<?php if ( $yt_id ) : ?><a class="btn btn--ghost" href="#lp-video">▶ Watch Video</a><?php endif; ?>
				</div>
			</div>
			<div class="lp-hero__media">
				<?php if ( has_post_thumbnail() ) : ?>
					<?php the_post_thumbnail( 'large' ); ?>
				<?php else : ?>
					<div class="lp-hero__ph"></div>
				<?php endif; ?>
			</div>
		</div>
	</section>

	<!-- OVERVIEW + VIDEO -->
	<?php if ( trim( get_the_content() ) || $yt_id ) : ?>
	<section class="section" id="lp-video">
		<div class="container lp-overview">
			<?php if ( trim( get_the_content() ) ) : ?>
			<div class="lp-overview__text">
				<span class="eyebrow">Overview</span>
				<div class="entry-content"><?php the_content(); ?></div>
			</div>
			<?php endif; ?>
			<?php if ( $yt_id ) : ?>
			<div class="lp-video">
				<iframe src="https://www.youtube-nocookie.com/embed/<?php echo esc_attr( $yt_id ); ?>"
					title="<?php echo esc_attr( get_the_title() ); ?>"
					frameborder="0" loading="lazy"
					allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
					allowfullscreen></iframe>
			</div>
			<?php endif; ?>
		</div>
	</section>
	<?php endif; ?>

	<!-- FEATURES -->
	<?php if ( $features ) : ?>
	<section class="section" style="background:var(--bg-2);">
		<div class="container">
			<div class="section-head">
				<span class="eyebrow">Why You'll Love It</span>
				<h2>Key Features</h2>
			</div>
			<div class="lp-features">
				<?php foreach ( $features as $i => $f ) : ?>
				<div class="lp-feature">
					<span class="lp-feature__num"><?php echo esc_html( sprintf( '%02d', $i + 1 ) ); ?></span>
					<h3><?php echo esc_html( $f[0] ); ?></h3>
					<?php if ( $f[1] ) : ?><p><?php echo esc_html( $f[1] ); ?></p><?php endif; ?>
				</div>
				<?php endforeach; ?>
			</div>
		</div>
	</section>
	<?php endif; ?>

	<!-- GALLERY -->
	<?php if ( $gallery ) : ?>
	<section class="section">
		<div class="container">
			<div class="section-head">
				<span class="eyebrow">Gallery</span>
				<h2>See It In Detail</h2>
			</div>
			<div class="lp-gallery">
				<?php foreach ( $gallery as $i => $url ) : ?>
				<a class="lp-gallery__item" href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener">
					<img src="<?php echo esc_url( $url ); ?>" alt="<?php echo esc_attr( get_the_title() . ' — image ' . ( $i + 1 ) ); ?>" loading="lazy">
				</a>
				<?php endforeach; ?>
			</div>
		</div>
	</section>
	<?php endif; ?>

	<!-- SPECS -->
	<?php if ( $specs ) : ?>
	<section class="section" style="background:var(--bg-2);">
		<div class="container">
			<div class="section-head">
				<span class="eyebrow">Technical</span>
				<h2>Specifications</h2>
			</div>
			<div class="lp-specs">
				<?php foreach ( $specs as $s ) : ?>
				<div class="lp-spec"><span class="lp-spec__k"><?php echo esc_html( $s[0] ); ?></span><span class="lp-spec__v"><?php echo esc_html( $s[1] ); ?></span></div>
				<?php endforeach; ?>
			</div>
		</div>
	</section>
	<?php endif; ?>

	<!-- CTA BAND -->
	<section class="lp-cta" id="lp-cta">
		<div class="container">
			<h2><?php the_title(); ?></h2>
			<?php if ( $price ) : ?><div class="lp-cta__price"><?php echo esc_html( $price ); ?></div><?php endif; ?>
			<a class="btn btn--primary" href="<?php echo esc_url( $cta_url ); ?>"><?php echo esc_html( $cta_label ); ?></a>
		</div>
	</section>

</article>

<?php
endwhile;

get_footer();
