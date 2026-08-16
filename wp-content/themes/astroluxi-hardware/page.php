<?php
/**
 * Template trang đơn (page)
 *
 * @package AstroLuxi_Hardware
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

get_header();
?>
<div class="page-wrap">
	<?php while ( have_posts() ) : the_post(); ?>
		<article>
			<h1 style="font-size:clamp(28px,4vw,42px);margin-bottom:24px;"><?php the_title(); ?></h1>
			<div class="entry-content"><?php the_content(); ?></div>
		</article>
	<?php endwhile; ?>
</div>
<?php
get_footer();
