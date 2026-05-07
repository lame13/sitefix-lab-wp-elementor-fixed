<?php
/**
 * Header for the fixed Elementor lab.
 *
 * @package sitefix-elementor-fixed
 */
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link" href="#content">Skip to content</a>
<header class="site-header">
	<div class="site-label">Clean Elementor lab - dummy data only</div>
	<div class="site-header-inner">
		<a class="site-brand" href="<?php echo esc_url( home_url( '/' ) ); ?>">
			<strong>Northstar Dental Studio</strong>
			<span>WordPress + Elementor repair lab</span>
		</a>
		<nav aria-label="Primary navigation">
			<?php
			wp_nav_menu(
				array(
					'theme_location' => 'primary',
					'container'      => false,
					'menu_class'     => 'primary-menu',
					'fallback_cb'    => false,
					'depth'          => 1,
				)
			);
			?>
		</nav>
	</div>
</header>
<main id="content" class="site-main sitefix-elementor-page">
