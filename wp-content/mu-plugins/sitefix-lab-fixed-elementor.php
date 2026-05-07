<?php
/**
 * Plugin Name: Sitefix Lab - Fixed Elementor Marker
 * Description: Adds non-sabotage lab headers for the clean Elementor fixed version. Dummy data only.
 * Version: 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function sitefix_elementor_fixed_lab_is_front_request(): bool {
	if ( is_admin() ) {
		return false;
	}

	if ( function_exists( 'wp_doing_ajax' ) && wp_doing_ajax() ) {
		return false;
	}

	if ( function_exists( 'wp_doing_cron' ) && wp_doing_cron() ) {
		return false;
	}

	if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
		return false;
	}

	$uri = $_SERVER['REQUEST_URI'] ?? '';

	if (
		str_contains( $uri, 'wp-login.php' ) ||
		str_contains( $uri, '/wp-json/' ) ||
		str_contains( $uri, '/wp-admin/' )
	) {
		return false;
	}

	return true;
}

add_action(
	'send_headers',
	function(): void {
		if ( ! sitefix_elementor_fixed_lab_is_front_request() ) {
			return;
		}

		header( 'X-Sitefix-Lab: fixed-elementor' );
		header( 'X-Sitefix-Lab-State: clean-elementor-css-media-layout-cache' );
	},
	5
);

add_filter( 'pre_wp_mail', '__return_false' );
