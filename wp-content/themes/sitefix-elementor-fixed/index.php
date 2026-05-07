<?php
/**
 * Index template.
 *
 * @package sitefix-elementor-fixed
 */

get_header();
?>
<div class="content-shell">
	<?php if ( have_posts() ) : ?>
		<?php while ( have_posts() ) : ?>
			<?php the_post(); ?>
			<article id="post-<?php the_ID(); ?>" <?php post_class(); ?>>
				<h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
				<?php the_excerpt(); ?>
			</article>
		<?php endwhile; ?>
		<?php the_posts_pagination(); ?>
	<?php else : ?>
		<h1>No dummy posts found</h1>
	<?php endif; ?>
</div>
<?php
get_footer();
