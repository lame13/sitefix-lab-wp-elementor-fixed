<?php
/**
 * Single post template.
 *
 * @package sitefix-elementor-fixed
 */

get_header();
?>
<div class="content-shell">
	<?php
	while ( have_posts() ) :
		the_post();
		?>
		<article id="post-<?php the_ID(); ?>" <?php post_class(); ?>>
			<h1><?php the_title(); ?></h1>
			<div class="entry-content">
				<?php the_content(); ?>
			</div>
		</article>
		<?php
	endwhile;
	?>
</div>
<?php
get_footer();
