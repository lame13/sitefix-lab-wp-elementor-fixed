<?php
/**
 * Theme functions for the clean Elementor repair lab.
 *
 * @package sitefix-elementor-fixed
 */

add_action(
	'after_setup_theme',
	function(): void {
		add_theme_support( 'title-tag' );
		add_theme_support( 'post-thumbnails' );
		add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script' ) );
		add_theme_support( 'elementor' );

		register_nav_menus(
			array(
				'primary' => 'Primary Lab Navigation',
			)
		);
	}
);

add_action(
	'wp_enqueue_scripts',
	function(): void {
		$theme_dir = get_template_directory();
		$theme_uri = get_template_directory_uri();

		wp_enqueue_style(
			'sitefix-elementor-fixed-style',
			get_stylesheet_uri(),
			array(),
			filemtime( $theme_dir . '/style.css' )
		);

		if ( is_page( 'reviews' ) ) {
			wp_enqueue_style(
				'nsd-reviews',
				$theme_uri . '/assets/css/reviews.css',
				array( 'sitefix-elementor-fixed-style' ),
				filemtime( $theme_dir . '/assets/css/reviews.css' )
			);
		}

		if ( is_page( 'demo-form' ) ) {
			wp_enqueue_script(
				'nsd-demo-form',
				$theme_uri . '/assets/js/demo-form.js',
				array(),
				filemtime( $theme_dir . '/assets/js/demo-form.js' ),
				true
			);
		}
	}
);

add_action(
	'wp_head',
	function(): void {
		echo '<link rel="icon" type="image/png" sizes="32x32" href="' . esc_url( sitefix_elementor_fixed_asset( 'icons/favicon-32x32.png' ) ) . '">' . "\n";
		echo '<link rel="icon" type="image/png" sizes="192x192" href="' . esc_url( sitefix_elementor_fixed_asset( 'icons/favicon-192x192.png' ) ) . '">' . "\n";
		echo '<link rel="apple-touch-icon" sizes="180x180" href="' . esc_url( sitefix_elementor_fixed_asset( 'icons/apple-touch-icon.png' ) ) . '">' . "\n";
	},
	1
);

add_filter( 'elementor/frontend/print_google_fonts', '__return_false' );

add_filter(
	'wp_get_attachment_image_attributes',
	function( array $attr, WP_Post $attachment ): array {
		$hero_id = (int) get_option( 'sitefix_nsd_hero_attachment_id', 0 );

		if ( $hero_id && $hero_id === (int) $attachment->ID ) {
			$attr['loading'] = 'eager';
			$attr['decoding'] = 'async';
			$attr['fetchpriority'] = 'high';
		}

		return $attr;
	},
	20,
	2
);

add_filter(
	'body_class',
	function( array $classes ): array {
		$classes[] = 'sitefix-elementor-fixed-lab';
		$classes[] = 'clean-elementor-lab';

		return $classes;
	}
);

add_shortcode(
	'sitefix_elementor_demo_form',
	function(): string {
		ob_start();
		?>
		<form class="sitefix-demo-form" action="" method="post" onsubmit="return false;" novalidate>
			<p class="form-note">Demo form only. Local browser interaction only. No route, storage, email, CRM, webhook, booking, or contact path exists.</p>
			<label>
				Sample visitor name
				<input type="text" value="Demo Buyer" autocomplete="off" readonly>
			</label>
			<label>
				Sample email
				<input type="email" value="lead@example.invalid" autocomplete="off" readonly>
			</label>
			<label>
				Dummy topic
				<select aria-label="Dummy topic">
					<option>Cleaning layout demo</option>
					<option>Whitening layout demo</option>
					<option>Emergency layout demo</option>
				</select>
			</label>
			<label>
				Sample note
				<textarea rows="4" readonly>Dummy message for local validation only.</textarea>
			</label>
			<button type="button" data-demo-validate>Run local demo validation</button>
			<p class="form-result" role="status" aria-live="polite">Local demo state passed. Nothing was stored or sent.</p>
		</form>
		<?php
		return (string) ob_get_clean();
	}
);

add_shortcode(
	'sitefix_elementor_badge_row',
	function( array $atts ): string {
		$atts = shortcode_atts(
			array(
				'count' => 4,
			),
			$atts,
			'sitefix_elementor_badge_row'
		);

		$count = min( 8, max( 1, (int) $atts['count'] ) );
		$output = '<div class="nsd-badge-grid" aria-label="Static dummy badge row">';

		for ( $i = 1; $i <= $count; $i++ ) {
			$output .= '<div class="nsd-badge">';
			$output .= '<img src="' . esc_url( sitefix_elementor_fixed_asset( 'badges/badge-' . $i . '.png' ) ) . '" width="64" height="64" alt="" decoding="async">';
			$output .= '<span>Dummy badge ' . esc_html( (string) $i ) . '</span>';
			$output .= '</div>';
		}

		$output .= '</div>';

		return $output;
	}
);

add_shortcode(
	'sitefix_elementor_reviews_grid',
	function(): string {
		$reviews = sitefix_elementor_fixed_reviews();
		$output = '<div class="nsd-review-grid" aria-label="Synthetic review grid">';

		foreach ( $reviews as $review ) {
			$output .= '<article class="nsd-review">';
			$output .= '<strong>' . esc_html( $review['name'] ) . '</strong>';
			$output .= '<span>' . esc_html( $review['label'] ) . '</span>';
			$output .= '<p>' . esc_html( $review['text'] ) . '</p>';
			$output .= '</article>';
		}

		$output .= '</div>';

		return $output;
	}
);

function sitefix_elementor_fixed_reviews(): array {
	return array(
		array(
			'name'  => 'Synthetic reviewer A',
			'label' => 'Example patient',
			'text'  => 'Placeholder review copy used to test card rhythm, wrapping, and responsive Elementor spacing.',
		),
		array(
			'name'  => 'Synthetic reviewer B',
			'label' => 'Example patient',
			'text'  => 'Dummy testimonial text. It is not a real review and does not represent a client result.',
		),
		array(
			'name'  => 'Synthetic reviewer C',
			'label' => 'Example patient',
			'text'  => 'Static layout copy that keeps the fixed page comparable to the broken Elementor lab.',
		),
		array(
			'name'  => 'Synthetic reviewer D',
			'label' => 'Example patient',
			'text'  => 'Short card content for checking mobile line breaks without any external provider widget.',
		),
		array(
			'name'  => 'Synthetic reviewer E',
			'label' => 'Example patient',
			'text'  => 'Dummy feedback block used only to prove a compact, stable review grid.',
		),
		array(
			'name'  => 'Synthetic reviewer F',
			'label' => 'Example patient',
			'text'  => 'Local placeholder text. No account, script, iframe, or real review source is connected.',
		),
		array(
			'name'  => 'Synthetic reviewer G',
			'label' => 'Example patient',
			'text'  => 'Review-card copy for the full reviews page, loaded only where the grid is useful.',
		),
		array(
			'name'  => 'Synthetic reviewer H',
			'label' => 'Example patient',
			'text'  => 'Final dummy review card for comparing fixed layout density against the broken page.',
		),
	);
}

function sitefix_elementor_fixed_asset( string $path ): string {
	return get_template_directory_uri() . '/assets/' . ltrim( $path, '/' );
}

function sitefix_elementor_fixed_page_url( string $slug ): string {
	$page = get_page_by_path( $slug );

	return $page ? get_permalink( $page ) : home_url( '/' . trim( $slug, '/' ) . '/' );
}
