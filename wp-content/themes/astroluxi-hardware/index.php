<?php
/**
 * Template chung (blog / archive / search)
 *
 * @package AstroLuxi_Hardware
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

get_header();
?>
<div class="page-wrap">
	<?php if ( is_search() ) : ?>
		<div class="section-head" style="text-align:left;margin-bottom:24px;">
			<h2>Search results: <?php echo esc_html( get_search_query() ); ?></h2>
		</div>
	<?php elseif ( is_archive() ) : ?>
		<div class="section-head" style="text-align:left;margin-bottom:24px;">
			<h2><?php the_archive_title(); ?></h2>
		</div>
	<?php else : ?>
		<div class="section-head" style="text-align:left;margin-bottom:24px;">
			<h2>From The Journal</h2>
		</div>
	<?php endif; ?>

	<?php if ( have_posts() ) : ?>
		<div class="blog-grid">
			<?php while ( have_posts() ) : the_post(); ?>
			<article class="post-card">
				<a href="<?php the_permalink(); ?>" class="media">
					<?php if ( has_post_thumbnail() ) { the_post_thumbnail( 'medium_large' ); } ?>
				</a>
				<div class="body">
					<div class="meta"><?php echo esc_html( get_the_date() ); ?> • <?php the_author(); ?></div>
					<h3><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
					<p style="color:var(--muted);font-size:14px;"><?php echo esc_html( wp_trim_words( get_the_excerpt(), 18 ) ); ?></p>
				</div>
			</article>
			<?php endwhile; ?>
		</div>

		<div style="margin-top:36px;text-align:center;">
			<?php the_posts_pagination( array( 'mid_size' => 1, 'prev_text' => '‹', 'next_text' => '›' ) ); ?>
		</div>
	<?php else : ?>
		<p>Nothing found.</p>
	<?php endif; ?>
</div>
<?php
get_footer();
