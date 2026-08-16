<?php
/**
 * Template bài viết đơn
 *
 * @package AstroLuxi_Hardware
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

get_header();
?>
<div class="page-wrap">
	<?php while ( have_posts() ) : the_post(); ?>
		<article>
			<div class="meta" style="color:var(--muted);font-size:13px;margin-bottom:10px;">
				<?php echo esc_html( get_the_date() ); ?> • <?php the_author(); ?>
			</div>
			<h1 style="font-size:clamp(28px,4vw,42px);margin-bottom:24px;"><?php the_title(); ?></h1>
			<?php if ( has_post_thumbnail() ) : ?>
				<div style="margin-bottom:24px;border-radius:var(--radius);overflow:hidden;"><?php the_post_thumbnail( 'large' ); ?></div>
			<?php endif; ?>
			<div class="entry-content"><?php the_content(); ?></div>
		</article>

		<?php
		if ( comments_open() || get_comments_number() ) {
			comments_template();
		}
		?>
	<?php endwhile; ?>
</div>
<?php
get_footer();
