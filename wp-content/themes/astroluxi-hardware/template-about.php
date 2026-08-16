<?php
/**
 * Template Name: About
 *
 * @package AstroLuxi_Hardware
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

get_header();
?>

<!-- Page hero -->
<section class="page-hero">
	<div class="container">
		<span class="eyebrow">About Us</span>
		<h1>AstroLuxi</h1>
		<p>Celestial treasures for your cosmic journey — where seekers, dreamers and stargazers find tools to align with the universe.</p>
	</div>
</section>

<div class="container about-body">

	<!-- Story -->
	<section class="about-story">
		<div class="about-story__media"><div class="ph"></div></div>
		<div class="about-story__copy">
			<span class="eyebrow">Our Story</span>
			<h2>Guided by the stars, grounded in care</h2>
			<p>Founded in 2018, AstroLuxi began as a small candle-lit studio run by astrologers and crystal lovers. Today we've guided more than <strong>50,000 readings</strong> and shipped ethically sourced treasures to seekers all over the world.</p>
			<p>We believe spirituality should feel personal, welcoming and beautiful. That's why every crystal is hand-selected, every reading is written with intention, and every order is packaged like the little ritual it is.</p>
		</div>
	</section>

	<!-- Stats -->
	<section class="about-stats">
		<div class="stat"><b>50K+</b><span>Readings delivered</span></div>
		<div class="stat"><b>120K+</b><span>Happy customers</span></div>
		<div class="stat"><b>100%</b><span>Ethically sourced</span></div>
		<div class="stat"><b>24/7</b><span>Cosmic support</span></div>
	</section>

	<!-- Core values -->
	<section class="about-values">
		<div class="section-head">
			<span class="eyebrow">Why AstroLuxi</span>
			<h2>What We Stand For</h2>
		</div>
		<div class="value-grid">
			<div class="value-card"><span class="value-card__ico">🔮</span><h3>Authentic Crystals</h3><p>Every stone is genuine, hand-selected and cleansed before it reaches you.</p></div>
			<div class="value-card"><span class="value-card__ico">🌙</span><h3>Expert Astrologers</h3><p>Real readings written by certified astrologers — never automated.</p></div>
			<div class="value-card"><span class="value-card__ico">🌿</span><h3>Ethically Sourced</h3><p>Sustainably harvested herbs and fair-trade partners, always.</p></div>
			<div class="value-card"><span class="value-card__ico">✨</span><h3>Worldwide Shipping</h3><p>Lovingly packaged and shipped globally — free over $75.</p></div>
		</div>
	</section>

	<!-- CTA -->
	<section class="about-cta">
		<h2>Ready to begin your cosmic journey?</h2>
		<p>Explore our collections or let our astrologers guide you with a personal reading.</p>
		<div class="slide__btns" style="justify-content:center;">
			<a class="btn btn--primary" href="<?php echo esc_url( class_exists( 'WooCommerce' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' ) ); ?>">Shop Now</a>
			<a class="btn btn--ghost" href="<?php echo esc_url( home_url( '/contact/' ) ); ?>">Contact Us</a>
		</div>
	</section>

</div>

<?php
get_footer();
