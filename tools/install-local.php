<?php
/**
 * Install and seed the local fixed WordPress + Elementor lab without WP-CLI.
 */

define( 'WP_INSTALLING', true );

$theme_dir = dirname( __DIR__ ) . '/wp-content/themes/sitefix-elementor-fixed';
$database_dir = dirname( __DIR__ ) . '/wp-content/database';

if ( ! is_dir( $database_dir ) ) {
	mkdir( $database_dir, 0775, true );
}

require_once __DIR__ . '/generate-assets.php';
sitefix_elementor_fixed_generate_assets( $theme_dir );

require_once dirname( __DIR__ ) . '/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/upgrade.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';
require_once ABSPATH . 'wp-admin/includes/taxonomy.php';
require_once ABSPATH . 'wp-admin/includes/post.php';
require_once ABSPATH . 'wp-admin/includes/user.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/image.php';

function sitefix_seed_page( string $title, string $slug, string $content, int $parent = 0 ): int {
	$page = get_page_by_path( $slug, OBJECT, 'page' );

	$data = array(
		'post_title'     => $title,
		'post_name'      => $slug,
		'post_content'   => $content,
		'post_status'    => 'publish',
		'post_type'      => 'page',
		'post_parent'    => $parent,
		'comment_status' => 'closed',
		'ping_status'    => 'closed',
	);

	if ( $page ) {
		$data['ID'] = $page->ID;
		wp_update_post( wp_slash( $data ) );
		return (int) $page->ID;
	}

	$result = wp_insert_post( wp_slash( $data ), true );

	if ( is_wp_error( $result ) ) {
		throw new RuntimeException( $result->get_error_message() );
	}

	return (int) $result;
}

function sitefix_activate_plugin_or_fail( string $plugin ): void {
	$path = WP_PLUGIN_DIR . '/' . $plugin;

	if ( ! file_exists( $path ) ) {
		throw new RuntimeException( 'Required plugin missing: ' . $plugin );
	}

	if ( is_plugin_active( $plugin ) ) {
		return;
	}

	$result = activate_plugin( $plugin, '', false, true );

	if ( is_wp_error( $result ) ) {
		throw new RuntimeException( 'Unable to activate ' . $plugin . ': ' . $result->get_error_message() );
	}
}

function sitefix_seed_attachment_from_theme_asset( string $relative_path, string $title, string $alt = '' ): array {
	$source = get_theme_file_path( 'assets/images/' . $relative_path );

	if ( ! is_readable( $source ) && str_ends_with( $relative_path, '.webp' ) ) {
		$source = get_theme_file_path( 'assets/images/' . preg_replace( '/\.webp$/', '.jpg', $relative_path ) );
	}

	if ( ! is_readable( $source ) ) {
		throw new RuntimeException( 'Missing generated theme asset: ' . $source );
	}

	$upload = wp_upload_dir();

	if ( ! empty( $upload['error'] ) ) {
		throw new RuntimeException( $upload['error'] );
	}

	if ( ! is_dir( $upload['path'] ) ) {
		wp_mkdir_p( $upload['path'] );
	}

	$target = trailingslashit( $upload['path'] ) . basename( $source );
	copy( $source, $target );

	$attached_file = ltrim( str_replace( trailingslashit( $upload['basedir'] ), '', $target ), '/' );
	$existing = get_posts(
		array(
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'meta_key'       => '_wp_attached_file',
			'meta_value'     => $attached_file,
		)
	);

	if ( $existing ) {
		$attachment_id = (int) $existing[0];
		wp_update_post(
			wp_slash(
				array(
					'ID'         => $attachment_id,
					'post_title' => $title,
				)
			)
		);
	} else {
		$filetype = wp_check_filetype( $target );
		$attachment_id = (int) wp_insert_attachment(
			array(
				'post_mime_type' => $filetype['type'] ?: 'image/webp',
				'post_title'     => $title,
				'post_content'   => '',
				'post_status'    => 'inherit',
			),
			$target
		);
	}

	update_post_meta( $attachment_id, '_wp_attached_file', $attached_file );

	if ( '' !== $alt ) {
		update_post_meta( $attachment_id, '_wp_attachment_image_alt', $alt );
	}

	$metadata = wp_generate_attachment_metadata( $attachment_id, $target );

	if ( ! is_wp_error( $metadata ) && ! empty( $metadata ) ) {
		wp_update_attachment_metadata( $attachment_id, $metadata );
	}

	return array(
		'id'  => $attachment_id,
		'url' => wp_get_attachment_url( $attachment_id ),
	);
}

function sitefix_el_id(): string {
	static $index = 0;
	$index++;

	return substr( md5( 'sitefix-elementor-fixed-' . $index ), 0, 7 );
}

function sitefix_el_widget( string $type, array $settings ): array {
	return array(
		'id'         => sitefix_el_id(),
		'elType'     => 'widget',
		'widgetType' => $type,
		'settings'   => $settings,
		'elements'   => array(),
	);
}

function sitefix_el_column( int $size, array $elements, array $settings = array() ): array {
	return array(
		'id'       => sitefix_el_id(),
		'elType'   => 'column',
		'settings' => array_merge(
			array(
				'_column_size' => $size,
			),
			$settings
		),
		'elements' => $elements,
		'isInner'  => false,
	);
}

function sitefix_el_section( array $columns, array $settings = array() ): array {
	return array(
		'id'       => sitefix_el_id(),
		'elType'   => 'section',
		'settings' => $settings,
		'elements' => $columns,
		'isInner'  => false,
	);
}

function sitefix_el_heading( string $title, string $size = 'h2', array $settings = array() ): array {
	return sitefix_el_widget(
		'heading',
		array_merge(
			array(
				'title'       => $title,
				'header_size' => $size,
			),
			$settings
		)
	);
}

function sitefix_el_text( string $html, array $settings = array() ): array {
	return sitefix_el_widget(
		'text-editor',
		array_merge(
			array(
				'editor' => $html,
			),
			$settings
		)
	);
}

function sitefix_el_html( string $html ): array {
	return sitefix_el_widget(
		'html',
		array(
			'html' => $html,
		)
	);
}

function sitefix_el_shortcode( string $shortcode ): array {
	return sitefix_el_widget(
		'shortcode',
		array(
			'shortcode' => $shortcode,
		)
	);
}

function sitefix_el_button( string $text, string $url ): array {
	return sitefix_el_widget(
		'button',
		array(
			'text' => $text,
			'size' => 'md',
			'link' => array(
				'url'         => $url,
				'is_external' => '',
				'nofollow'    => '',
			),
		)
	);
}

function sitefix_cards_html( array $cards ): string {
	$html = '<div class="nsd-card-grid">';

	foreach ( $cards as $card ) {
		$html .= '<article class="nsd-card">';
		$html .= '<h3>' . esc_html( $card[0] ) . '</h3>';
		$html .= '<p>' . esc_html( $card[1] ) . '</p>';
		$html .= '</article>';
	}

	$html .= '</div>';

	return $html;
}

function sitefix_seed_review_items(): array {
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
	);
}

function sitefix_review_preview_html(): string {
	$reviews = sitefix_seed_review_items();
	$html = '<div class="nsd-review-grid">';

	foreach ( $reviews as $review ) {
		$html .= '<article class="nsd-review">';
		$html .= '<strong>' . esc_html( $review['name'] ) . '</strong>';
		$html .= '<span>' . esc_html( $review['label'] ) . '</span>';
		$html .= '<p>' . esc_html( $review['text'] ) . '</p>';
		$html .= '</article>';
	}

	$html .= '</div>';

	return $html;
}

function sitefix_pricing_html(): string {
	return '<div class="nsd-price-table">'
		. '<article class="nsd-price"><h3>Starter demo</h3><strong>$0</strong><p>Dummy comparison row. No payment, cart, booking, or inquiry path.</p></article>'
		. '<article class="nsd-price"><h3>Family demo</h3><strong>$0</strong><p>Dummy comparison row for responsive pricing layout testing only.</p></article>'
		. '<article class="nsd-price"><h3>Cosmetic demo</h3><strong>$0</strong><p>Dummy comparison row. Static content, no checkout or payment flow.</p></article>'
		. '</div>';
}

function sitefix_elementor_home_data( array $assets ): array {
	$sections = array();

	$sections[] = sitefix_el_section(
		array(
			sitefix_el_column(
				55,
				array(
					sitefix_el_html( '<span class="nsd-kicker">Clean Elementor lab - dummy data only</span>' ),
					sitefix_el_heading(
						'Northstar Dental Studio Elementor page fixed without abandoning Elementor.',
						'h1',
						array( '_css_classes' => 'nsd-hero-title' )
					),
					sitefix_el_text(
						'<p class="nsd-hero-copy">This page keeps the same dummy dental content and Elementor-based layout, but removes the deliberate broken-state issues: stale generated CSS, oversized eager media, unstable mobile widths, global badge/widget bloat, and cache/style conflicts.</p>'
					),
					sitefix_el_widget(
						'icon-list',
						array(
							'icon_list' => array(
								array( '_id' => sitefix_el_id(), 'text' => 'Generated Elementor CSS stays healthy and current' ),
								array( '_id' => sitefix_el_id(), 'text' => 'Responsive hero media keeps dimensions, srcset, and sizes' ),
								array( '_id' => sitefix_el_id(), 'text' => 'Mobile containers wrap without horizontal overflow' ),
							),
						)
					),
					sitefix_el_button( 'View Evidence Checklist', '/evidence-checklist/' ),
				)
			),
			sitefix_el_column(
				45,
				array(
					sitefix_el_widget(
						'image',
						array(
							'image'        => $assets['hero'],
							'image_size'   => 'large',
							'align'        => 'center',
							'_css_classes' => 'nsd-hero-image',
						)
					),
				)
			),
		),
		array(
			'css_classes'      => 'nsd-section nsd-hero',
			'background_color' => '#eef4ff',
			'padding'          => array( 'unit' => 'px', 'top' => '76', 'right' => '20', 'bottom' => '64', 'left' => '20', 'isLinked' => false ),
		)
	);

	$sections[] = sitefix_el_section(
		array(
			sitefix_el_column(
				100,
				array(
					sitefix_el_heading( 'Services teaser', 'h2' ),
					sitefix_el_text(
						sitefix_cards_html(
							array(
								array( 'Cosmetic consultation', 'Dummy service card using clean Elementor spacing and stable widths.' ),
								array( 'Family cleaning', 'Compact card content for the same dental-site structure without widget bloat.' ),
								array( 'Emergency demo', 'Static service preview only. No appointment request route exists.' ),
							)
						)
					),
				)
			),
		),
		array(
			'css_classes' => 'nsd-section',
			'padding'     => array( 'unit' => 'px', 'top' => '56', 'right' => '20', 'bottom' => '40', 'left' => '20', 'isLinked' => false ),
		)
	);

	$sections[] = sitefix_el_section(
		array(
			sitefix_el_column(
				100,
				array(
					sitefix_el_heading( 'Pricing teaser', 'h2' ),
					sitefix_el_text( sitefix_pricing_html() ),
				)
			),
		),
		array(
			'css_classes'      => 'nsd-section',
			'background_color' => '#f8fafc',
			'padding'          => array( 'unit' => 'px', 'top' => '40', 'right' => '20', 'bottom' => '48', 'left' => '20', 'isLinked' => false ),
		)
	);

	$sections[] = sitefix_el_section(
		array(
			sitefix_el_column(
				100,
				array(
					sitefix_el_heading( 'Review preview', 'h2' ),
					sitefix_el_text( sitefix_review_preview_html() ),
					sitefix_el_button( 'Open Reviews Page', '/reviews/' ),
				)
			),
		),
		array(
			'css_classes' => 'nsd-section',
			'padding'     => array( 'unit' => 'px', 'top' => '48', 'right' => '20', 'bottom' => '40', 'left' => '20', 'isLinked' => false ),
		)
	);

	$sections[] = sitefix_el_section(
		array(
			sitefix_el_column(
				100,
				array(
					sitefix_el_heading( 'Small static badge row', 'h2' ),
					sitefix_el_text( '<p>Badge placeholders are local, tiny, and below the fold. The full grid is kept on the Reviews page instead of being loaded globally.</p>' ),
					sitefix_el_shortcode( '[sitefix_elementor_badge_row count="4"]' ),
				)
			),
		),
		array(
			'css_classes'      => 'nsd-section',
			'background_color' => '#e6f4f1',
			'padding'          => array( 'unit' => 'px', 'top' => '46', 'right' => '20', 'bottom' => '46', 'left' => '20', 'isLinked' => false ),
		)
	);

	$sections[] = sitefix_el_section(
		array(
			sitefix_el_column(
				55,
				array(
					sitefix_el_heading( 'FAQ', 'h2' ),
					sitefix_el_widget(
						'accordion',
						array(
							'tabs' => array(
								array( '_id' => sitefix_el_id(), 'tab_title' => 'Was Elementor removed?', 'tab_content' => 'No. The fixed lab keeps WordPress and Elementor active, then repairs generated CSS, assets, layout, and cache behavior.' ),
								array( '_id' => sitefix_el_id(), 'tab_title' => 'Is this a client case study?', 'tab_content' => 'No. It is controlled dummy content for a technical work-sample comparison.' ),
								array( '_id' => sitefix_el_id(), 'tab_title' => 'Does the form submit?', 'tab_content' => 'No. The demo form has local-only validation and no submission route.' ),
							),
						)
					),
				)
			),
			sitefix_el_column(
				45,
				array(
					sitefix_el_heading( 'Demo form block', 'h2' ),
					sitefix_el_text( '<p>The paired form page stays fake and local-only, so the lab demonstrates layout/form cleanup without creating a contact path.</p>' ),
					sitefix_el_button( 'Open Demo Form', '/demo-form/' ),
				)
			),
		),
		array(
			'css_classes' => 'nsd-section',
			'padding'     => array( 'unit' => 'px', 'top' => '54', 'right' => '20', 'bottom' => '70', 'left' => '20', 'isLinked' => false ),
		)
	);

	return $sections;
}

function sitefix_elementor_simple_data( string $heading, string $body, array $cards = array() ): array {
	$elements = array(
		sitefix_el_heading( $heading, 'h1' ),
		sitefix_el_text( $body ),
	);

	if ( ! empty( $cards ) ) {
		$elements[] = sitefix_el_text( sitefix_cards_html( $cards ) );
	}

	return array(
		sitefix_el_section(
			array(
				sitefix_el_column( 100, $elements ),
			),
			array(
				'css_classes'      => 'nsd-section',
				'padding'          => array( 'unit' => 'px', 'top' => '70', 'right' => '20', 'bottom' => '70', 'left' => '20', 'isLinked' => false ),
				'background_color' => '#ffffff',
			)
		),
	);
}

function sitefix_seed_elementor_page( string $title, string $slug, array $elementor_data, string $fallback_content ): int {
	$page_id = sitefix_seed_page( $title, $slug, $fallback_content );

	update_post_meta( $page_id, '_elementor_edit_mode', 'builder' );
	update_post_meta( $page_id, '_elementor_template_type', 'wp-page' );
	update_post_meta( $page_id, '_elementor_version', defined( 'ELEMENTOR_VERSION' ) ? ELEMENTOR_VERSION : '4.0.7' );
	update_post_meta( $page_id, '_elementor_data', wp_slash( wp_json_encode( $elementor_data ) ) );
	update_post_meta( $page_id, '_elementor_page_settings', array( 'hide_title' => 'yes' ) );
	update_post_meta( $page_id, '_wp_page_template', 'elementor_header_footer' );

	return $page_id;
}

if ( ! is_blog_installed() ) {
	$admin_user = getenv( 'WP_ADMIN_USER' ) ?: 'sitefix_admin';
	$admin_email = getenv( 'WP_ADMIN_EMAIL' ) ?: 'lab-admin@example.invalid';
	$admin_password = getenv( 'WP_ADMIN_PASSWORD' ) ?: 'sitefix-local-admin-password';

	$result = wp_install(
		'Northstar Dental Studio - Fixed Elementor Lab',
		$admin_user,
		$admin_email,
		false,
		'',
		$admin_password
	);

	if ( empty( $result['user_id'] ) ) {
		throw new RuntimeException( 'WordPress install did not create an admin user.' );
	}
}

wp_update_user(
	array(
		'ID'           => 1,
		'display_name' => 'Sitefix Lab Admin',
		'nickname'     => 'Sitefix Lab Admin',
	)
);

delete_option( 'fresh_site' );
wp_delete_post( 1, true );
wp_delete_post( 2, true );
wp_delete_comment( 1, true );

switch_theme( 'sitefix-elementor-fixed' );

$plugins = array(
	'elementor/elementor.php',
);

if ( defined( 'DB_ENGINE' ) && 'sqlite' === DB_ENGINE ) {
	array_unshift( $plugins, 'sqlite-database-integration/load.php' );
}

foreach ( $plugins as $plugin ) {
	sitefix_activate_plugin_or_fail( $plugin );
}

update_option( 'active_plugins', array_values( array_unique( $plugins ) ) );
update_option( 'blogname', 'Northstar Dental Studio - Fixed Elementor Lab' );
update_option( 'blogdescription', 'Clean Elementor lab - dummy data only' );
update_option( 'blog_public', '1' );
update_option( 'default_comment_status', 'closed' );
update_option( 'default_ping_status', 'closed' );
update_option( 'comments_notify', '0' );
update_option( 'moderation_notify', '0' );
update_option( 'permalink_structure', '/%postname%/' );
update_option( 'elementor_cpt_support', array( 'page', 'post' ) );
update_option( 'elementor_css_print_method', 'external' );
update_option( 'elementor_optimized_image_loading', '1' );
update_option( 'elementor_optimized_gutenberg_loading', '1' );
update_option( 'elementor_lazy_load_background_images', '1' );
update_option( 'elementor_load_fa4_shim', 'no' );
update_option( 'elementor_google_font', '0' );
update_option( 'elementor_local_google_fonts', '0' );
update_option( 'elementor_disable_color_schemes', 'yes' );
update_option( 'elementor_disable_typography_schemes', 'yes' );

$assets = array(
	'hero'    => sitefix_seed_attachment_from_theme_asset( 'northstar-hero-optimized.webp', 'Northstar optimized Elementor hero', 'Northstar Dental Studio dummy hero image' ),
	'gallery' => array(
		sitefix_seed_attachment_from_theme_asset( 'clinic-room-01.webp', 'Dummy clinic room 01', 'Dummy clinic room image' ),
		sitefix_seed_attachment_from_theme_asset( 'clinic-room-02.webp', 'Dummy clinic room 02', 'Dummy treatment room image' ),
		sitefix_seed_attachment_from_theme_asset( 'team-photo.webp', 'Dummy team photo', 'Dummy team image' ),
		sitefix_seed_attachment_from_theme_asset( 'aftercare-room.webp', 'Dummy aftercare room', 'Dummy aftercare room image' ),
	),
);

update_option( 'sitefix_nsd_hero_attachment_id', (int) $assets['hero']['id'] );

$home_id = sitefix_seed_elementor_page(
	'Northstar Dental Studio - Fixed Elementor Lab',
	'home',
	sitefix_elementor_home_data( $assets ),
	'<p>This fallback content is replaced by seeded Elementor data.</p>'
);

$services_id = sitefix_seed_elementor_page(
	'Services',
	'services',
	sitefix_elementor_simple_data(
		'Services page rebuilt with clean Elementor layout',
		'<p>Dummy dental-service content for the Elementor repair lab. The fixed page keeps the same content idea while using fewer widgets, stable containers, and normal generated CSS.</p>',
		array(
			array( 'Cleaning demo', 'Synthetic service card for responsive layout testing only.' ),
			array( 'Whitening demo', 'Dummy service card with no booking or contact route.' ),
			array( 'Emergency demo', 'Example service card with no monitored intake.' ),
			array( 'Implant planning', 'Placeholder service copy for card-grid parity.' ),
			array( 'Insurance intake', 'Dummy text for wrapping and spacing checks.' ),
			array( 'Aftercare notes', 'Static content block with stable dimensions.' ),
		)
	),
	'<p>Dummy services page.</p>'
);

$pricing_id = sitefix_seed_elementor_page(
	'Pricing',
	'pricing',
	sitefix_elementor_simple_data(
		'Pricing table with dummy values',
		'<p>Dummy pricing labels only. No payment, purchase, appointment, or inquiry route exists on this lab.</p>' . sitefix_pricing_html()
	),
	'<p>Dummy pricing page. No payments accepted.</p>'
);

$reviews_id = sitefix_seed_elementor_page(
	'Reviews',
	'reviews',
	sitefix_elementor_simple_data(
		'Review layout with synthetic testimonials',
		'<p class="nsd-review-page-note">These are generated review placeholders for layout testing only. They are not real reviews, and no third-party review widget or global badge-wall script is loaded.</p>[sitefix_elementor_reviews_grid]<h2>Static badge placeholders</h2>[sitefix_elementor_badge_row count="8"]'
	),
	'<p>[sitefix_elementor_reviews_grid]</p>'
);

$case_notes_html = '<h2>Fix map</h2>'
	. '<p>The fixed version clears stale Elementor files, regenerates current post CSS, removes the optimizer conflict, and then purges page/server/CDN cache in the correct order.</p>'
	. '<table><thead><tr><th>Broken Elementor issue</th><th>Fixed version</th></tr></thead><tbody>'
	. '<tr><td>Stale/missing generated Elementor CSS</td><td>Cleared and regenerated Elementor CSS/data</td></tr>'
	. '<tr><td>Cache conflict serving old styles</td><td>Purged WP/server/CDN cache after regeneration</td></tr>'
	. '<tr><td>Oversized eager hero image</td><td>Optimized responsive hero image with dimensions</td></tr>'
	. '<tr><td>Mobile overflow at narrow breakpoints</td><td>Rebuilt widths, wrapping, and mobile container rules</td></tr>'
	. '<tr><td>Heavy repeated widget/card layout</td><td>Reduced nesting and moved full grids to relevant pages</td></tr>'
	. '<tr><td>Badge/review wall loaded globally</td><td>Loaded only on the Reviews page or below fold</td></tr>'
	. '<tr><td>Add-on-like global bloat</td><td>Removed global widget stubs and conditionalized assets</td></tr>'
	. '<tr><td>Unstable layout/CLS</td><td>Reserved image/container dimensions</td></tr>'
	. '<tr><td>Weak visual hierarchy</td><td>Cleaned Elementor containers and spacing</td></tr>'
	. '<tr><td>Demo form could look like contact</td><td>Kept local-only dummy form with no submission route</td></tr>'
	. '</tbody></table>';

$case_id = sitefix_seed_elementor_page(
	'Case Notes',
	'case-notes',
	sitefix_elementor_simple_data(
		'Case Notes',
		'<p>Technical lab notes for the clean WordPress + Elementor side of the pair. Dummy data only. Not a client case study or result guarantee.</p>' . $case_notes_html
	),
	$case_notes_html
);

$evidence_html = '<h2>Elementor broken vs fixed comparison</h2>'
	. '<p>Controlled lab measurements. Dummy content only. Not a client result guarantee.</p>'
	. '<table><thead><tr><th>URL</th><th>Broken lab</th><th>Fixed lab</th></tr></thead><tbody>'
	. '<tr><td>Home</td><td>59/100</td><td>Target: 95-100</td></tr>'
	. '<tr><td>Services</td><td>TBD</td><td>Target: 95+</td></tr>'
	. '<tr><td>Pricing</td><td>TBD</td><td>Target: 95+</td></tr>'
	. '<tr><td>Reviews</td><td>TBD</td><td>Target: 90+</td></tr>'
	. '<tr><td>Case Notes</td><td>TBD</td><td>Target: 95+</td></tr>'
	. '<tr><td>Evidence Checklist</td><td>TBD</td><td>Target: 95+</td></tr>'
	. '<tr><td>Demo Form</td><td>TBD</td><td>Target: 95+</td></tr>'
	. '</tbody></table>'
	. '<h2>Home-page metric target</h2>'
	. '<table><thead><tr><th>Metric</th><th>Broken lab</th><th>Fixed target</th></tr></thead><tbody>'
	. '<tr><td>Performance</td><td>59/100</td><td>95-100</td></tr>'
	. '<tr><td>FCP</td><td>2.4s</td><td>&lt; 1.5s</td></tr>'
	. '<tr><td>LCP</td><td>48.3s</td><td>&lt; 2.5s</td></tr>'
	. '<tr><td>TBT</td><td>0ms</td><td>0-100ms</td></tr>'
	. '<tr><td>CLS</td><td>0.106</td><td>&lt; 0.05</td></tr>'
	. '<tr><td>Speed Index</td><td>27.6s</td><td>&lt; 3s</td></tr>'
	. '</tbody></table>';

$evidence_id = sitefix_seed_elementor_page(
	'Evidence Checklist',
	'evidence-checklist',
	sitefix_elementor_simple_data(
		'Evidence Checklist',
		$evidence_html
	),
	$evidence_html
);

$demo_form_id = sitefix_seed_elementor_page(
	'Demo Form',
	'demo-form',
	sitefix_elementor_simple_data(
		'Demo form only',
		'<p>This local-only form state exists so Elementor form-like layout can be compared safely. It has no submit route, stored submissions, notification email, CRM, webhook, appointment workflow, or contact CTA.</p>[sitefix_elementor_demo_form]'
	),
	'<p>[sitefix_elementor_demo_form]</p>'
);

update_option( 'show_on_front', 'page' );
update_option( 'page_on_front', $home_id );
update_option( 'page_for_posts', 0 );

$menu_name = 'Fixed Elementor Navigation';
$menu = wp_get_nav_menu_object( $menu_name );
$menu_id = $menu ? (int) $menu->term_id : (int) wp_create_nav_menu( $menu_name );

$existing_items = wp_get_nav_menu_items( $menu_id, array( 'post_status' => 'publish' ) );

foreach ( (array) $existing_items as $item ) {
	wp_delete_post( (int) $item->ID, true );
}

$menu_items = array(
	$home_id      => 'Home',
	$services_id  => 'Services',
	$pricing_id   => 'Pricing',
	$reviews_id   => 'Reviews',
	$case_id      => 'Case Notes',
	$evidence_id  => 'Evidence Checklist',
	$demo_form_id => 'Demo Form',
);

foreach ( $menu_items as $page_id => $label ) {
	wp_update_nav_menu_item(
		$menu_id,
		0,
		array(
			'menu-item-object-id' => $page_id,
			'menu-item-object'    => 'page',
			'menu-item-type'      => 'post_type',
			'menu-item-title'     => $label,
			'menu-item-status'    => 'publish',
		)
	);
}

set_theme_mod( 'nav_menu_locations', array( 'primary' => $menu_id ) );

if ( class_exists( '\Elementor\Plugin' ) && isset( \Elementor\Plugin::$instance->files_manager ) ) {
	\Elementor\Plugin::$instance->files_manager->clear_cache();
}

flush_rewrite_rules();
wp_cache_flush();

update_option( 'sitefix_lab_seed_version', '2026-05-06-wp-elementor-fixed' );

echo "Installed and seeded the fixed WordPress + Elementor lab.\n";
echo "URL: http://sitefix-lab-wp-elementor-fixed.test/\n";
echo "Admin user: " . ( getenv( 'WP_ADMIN_USER' ) ?: 'sitefix_admin' ) . "\n";
