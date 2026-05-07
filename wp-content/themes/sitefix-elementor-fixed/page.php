<?php
/**
 * Page template.
 *
 * @package sitefix-elementor-fixed
 */

get_header();

while ( have_posts() ) :
	the_post();
	?>
	<article id="post-<?php the_ID(); ?>" <?php post_class(); ?>>
		<?php if ( ! get_post_meta( get_the_ID(), '_elementor_edit_mode', true ) ) : ?>
			<div class="content-shell">
				<h1><?php the_title(); ?></h1>
		<?php endif; ?>

		<div class="entry-content">
			<?php the_content(); ?>
		</div>

		<?php if ( ! get_post_meta( get_the_ID(), '_elementor_edit_mode', true ) ) : ?>
			</div>
		<?php endif; ?>
	</article>
	<?php
endwhile;

get_footer();
