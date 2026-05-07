<?php
/**
 * Generate optimized local image assets for the clean Elementor lab.
 */

function sitefix_elementor_fixed_font(): ?string {
	$candidates = array(
		'/System/Library/Fonts/Supplemental/Arial Bold.ttf',
		'/System/Library/Fonts/Supplemental/Verdana Bold.ttf',
		'/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf',
		'/usr/share/fonts/truetype/liberation2/LiberationSans-Bold.ttf',
	);

	foreach ( $candidates as $candidate ) {
		if ( is_readable( $candidate ) ) {
			return $candidate;
		}
	}

	return null;
}

function sitefix_elementor_fixed_draw_text( GdImage $image, string $text, int $font_size, int $center_x, int $center_y, int $max_width, int $color, ?string $font ): void {
	if ( $font && function_exists( 'imagettfbbox' ) ) {
		while ( $font_size > 8 ) {
			$box = imagettfbbox( $font_size, 0, $font, $text );

			if ( false !== $box && ( $box[2] - $box[0] ) <= $max_width ) {
				$text_width = $box[2] - $box[0];
				$text_height = $box[1] - $box[7];
				$x = (int) round( $center_x - ( $text_width / 2 ) - $box[0] );
				$y = (int) round( $center_y + ( $text_height / 2 ) );
				imagettftext( $image, $font_size, 0, $x, $y, $color, $font, $text );
				return;
			}

			$font_size--;
		}
	}

	$font_id = 5;
	$text_width = imagefontwidth( $font_id ) * strlen( $text );
	$text_height = imagefontheight( $font_id );
	imagestring( $image, $font_id, (int) round( $center_x - ( $text_width / 2 ) ), (int) round( $center_y - ( $text_height / 2 ) ), $text, $color );
}

function sitefix_elementor_fixed_make_webp( string $path, int $width, int $height, array $colors, string $label ): void {
	$image = imagecreatetruecolor( $width, $height );

	for ( $y = 0; $y < $height; $y++ ) {
		$ratio = $y / max( 1, $height );
		$r = (int) round( $colors[0][0] + ( $colors[1][0] - $colors[0][0] ) * $ratio );
		$g = (int) round( $colors[0][1] + ( $colors[1][1] - $colors[0][1] ) * $ratio );
		$b = (int) round( $colors[0][2] + ( $colors[1][2] - $colors[0][2] ) * $ratio );
		$paint = imagecolorallocate( $image, $r, $g, $b );
		imageline( $image, 0, $y, $width, $y, $paint );
	}

	$paper = imagecolorallocate( $image, 255, 255, 255 );
	$ink = imagecolorallocatealpha( $image, 18, 26, 43, 34 );
	$line = imagecolorallocatealpha( $image, 255, 255, 255, 80 );
	$font = sitefix_elementor_fixed_font();

	for ( $i = 0; $i < 16; $i++ ) {
		$x = 70 + ( $i * 89 ) % max( 90, $width - 180 );
		$y = 58 + ( $i * 61 ) % max( 90, $height - 160 );
		imagefilledellipse( $image, $x, $y, 80 + ( $i % 4 ) * 22, 80 + ( $i % 3 ) * 18, $line );
	}

	imagefilledrectangle( $image, 70, $height - 230, min( $width - 70, 850 ), $height - 78, $ink );
	sitefix_elementor_fixed_draw_text( $image, $label, 34, min( $width - 250, 460 ), $height - 155, min( 600, $width - 160 ), $paper, $font );
	sitefix_elementor_fixed_draw_text( $image, 'Optimized dummy media for Elementor repair lab', 16, min( $width - 250, 460 ), $height - 112, min( 580, $width - 160 ), $paper, $font );

	if ( function_exists( 'imagewebp' ) ) {
		imagewebp( $image, $path, 76 );
	} else {
		imagejpeg( $image, preg_replace( '/\.webp$/', '.jpg', $path ), 78 );
	}

	imagedestroy( $image );
}

function sitefix_elementor_fixed_make_icon( string $path, int $size ): void {
	$image = imagecreatetruecolor( $size, $size );
	imagealphablending( $image, true );
	imagesavealpha( $image, true );

	$transparent = imagecolorallocatealpha( $image, 0, 0, 0, 127 );
	imagefilledrectangle( $image, 0, 0, $size, $size, $transparent );

	$ink = imagecolorallocate( $image, 23, 32, 51 );
	$teal = imagecolorallocate( $image, 15, 118, 110 );
	$paper = imagecolorallocate( $image, 255, 255, 255 );
	$line = imagecolorallocatealpha( $image, 255, 255, 255, 78 );
	$font = sitefix_elementor_fixed_font();

	imagefilledrectangle( $image, 0, 0, $size, $size, $ink );
	imagefilledrectangle( $image, 0, 0, $size, (int) round( $size * .22 ), $teal );
	imagerectangle( $image, 1, 1, $size - 2, $size - 2, $line );
	sitefix_elementor_fixed_draw_text( $image, 'EL', (int) round( $size * .34 ), (int) round( $size * .50 ), (int) round( $size * .55 ), (int) round( $size * .82 ), $paper, $font );

	imagepng( $image, $path, 9 );
	imagedestroy( $image );
}

function sitefix_elementor_fixed_make_badge( string $path, int $index ): void {
	$size = 64;
	$image = imagecreatetruecolor( $size, $size );
	imagealphablending( $image, true );
	imagesavealpha( $image, true );

	$palette = array(
		array( 15, 118, 110 ),
		array( 37, 99, 235 ),
		array( 159, 18, 57 ),
		array( 183, 121, 31 ),
		array( 23, 32, 51 ),
	);
	$base = $palette[ $index % count( $palette ) ];
	$bg = imagecolorallocate( $image, $base[0], $base[1], $base[2] );
	$paper = imagecolorallocate( $image, 255, 255, 255 );
	$line = imagecolorallocatealpha( $image, 255, 255, 255, 76 );
	$font = sitefix_elementor_fixed_font();

	imagefilledrectangle( $image, 0, 0, $size, $size, $bg );
	imagefilledellipse( $image, 49, 15, 19, 19, $line );
	imagerectangle( $image, 4, 4, $size - 5, $size - 5, $line );
	sitefix_elementor_fixed_draw_text( $image, 'D' . ( ( $index % 9 ) + 1 ), 16, 32, 37, 48, $paper, $font );

	imagepng( $image, $path, 9 );
	imagedestroy( $image );
}

function sitefix_elementor_fixed_generate_assets( string $theme_dir ): void {
	if ( ! extension_loaded( 'gd' ) ) {
		throw new RuntimeException( 'The GD extension is required to generate lab assets.' );
	}

	$dirs = array(
		$theme_dir . '/assets/images',
		$theme_dir . '/assets/icons',
		$theme_dir . '/assets/badges',
		$theme_dir . '/assets/css',
		$theme_dir . '/assets/js',
	);

	foreach ( $dirs as $dir ) {
		if ( ! is_dir( $dir ) ) {
			mkdir( $dir, 0775, true );
		}
	}

	sitefix_elementor_fixed_make_webp(
		$theme_dir . '/assets/images/northstar-hero-optimized.webp',
		1280,
		760,
		array( array( 15, 118, 110 ), array( 37, 99, 235 ) ),
		'Northstar Dental Studio'
	);

	$gallery = array(
		array( 'clinic-room-01.webp', array( array( 15, 118, 110 ), array( 183, 121, 31 ) ), 'Dummy clinic room' ),
		array( 'clinic-room-02.webp', array( array( 37, 99, 235 ), array( 23, 32, 51 ) ), 'Dummy treatment room' ),
		array( 'team-photo.webp', array( array( 159, 18, 57 ), array( 15, 118, 110 ) ), 'Dummy team photo' ),
		array( 'aftercare-room.webp', array( array( 23, 32, 51 ), array( 183, 121, 31 ) ), 'Dummy aftercare room' ),
	);

	foreach ( $gallery as $asset ) {
		sitefix_elementor_fixed_make_webp(
			$theme_dir . '/assets/images/' . $asset[0],
			900,
			620,
			$asset[1],
			$asset[2]
		);
	}

	sitefix_elementor_fixed_make_icon( $theme_dir . '/assets/icons/favicon-32x32.png', 32 );
	sitefix_elementor_fixed_make_icon( $theme_dir . '/assets/icons/favicon-192x192.png', 192 );
	sitefix_elementor_fixed_make_icon( $theme_dir . '/assets/icons/apple-touch-icon.png', 180 );

	for ( $i = 1; $i <= 8; $i++ ) {
		sitefix_elementor_fixed_make_badge( $theme_dir . '/assets/badges/badge-' . $i . '.png', $i );
	}
}
