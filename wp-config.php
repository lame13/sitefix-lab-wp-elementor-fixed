<?php
/**
 * WordPress config for Git/Forge deployment.
 *
 * This file intentionally contains no secrets. Commit it to the repository.
 * Put environment-specific values in an untracked .env file. For Forge
 * zero-downtime deployments, keep .env in the shared site directory or symlink
 * it into each release.
 */

function sitefix_lab_load_env_file( string $path ): void {
	if ( ! is_readable( $path ) ) {
		return;
	}

	$lines = file( $path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES );

	if ( false === $lines ) {
		return;
	}

	foreach ( $lines as $line ) {
		$line = trim( $line );

		if ( '' === $line || str_starts_with( $line, '#' ) || ! str_contains( $line, '=' ) ) {
			continue;
		}

		list( $key, $value ) = explode( '=', $line, 2 );
		$key = trim( $key );
		$value = trim( $value );
		$value = trim( $value, "\"'" );

		if ( '' !== $key && false === getenv( $key ) ) {
			putenv( $key . '=' . $value );
			$_ENV[ $key ] = $value;
			$_SERVER[ $key ] = $value;
		}
	}
}

function sitefix_lab_env( string $key, string $default = '' ): string {
	$value = getenv( $key );

	return false === $value ? $default : $value;
}

sitefix_lab_load_env_file( dirname( dirname( __DIR__ ) ) . '/.env' );
sitefix_lab_load_env_file( dirname( __DIR__ ) . '/.env' );
sitefix_lab_load_env_file( __DIR__ . '/.env' );

$site_url = sitefix_lab_env( 'WP_HOME', 'https://wp-elementor-fixed.sitefix-lab.work' );
$db_engine = sitefix_lab_env( 'DB_ENGINE', 'mysql' );
$site_scheme = parse_url( $site_url, PHP_URL_SCHEME );

if ( 'https' === $site_scheme ) {
	$_SERVER['HTTPS'] = 'on';
	$_SERVER['SERVER_PORT'] = '443';
}

if (
	isset( $_SERVER['HTTP_X_FORWARDED_PROTO'] )
	&& 'https' === strtolower( trim( explode( ',', $_SERVER['HTTP_X_FORWARDED_PROTO'] )[0] ) )
) {
	$_SERVER['HTTPS'] = 'on';
}

if (
	isset( $_SERVER['HTTP_X_FORWARDED_SSL'] )
	&& 'on' === strtolower( $_SERVER['HTTP_X_FORWARDED_SSL'] )
) {
	$_SERVER['HTTPS'] = 'on';
}

if (
	isset( $_SERVER['HTTP_X_URL_SCHEME'] )
	&& 'https' === strtolower( $_SERVER['HTTP_X_URL_SCHEME'] )
) {
	$_SERVER['HTTPS'] = 'on';
}

if (
	isset( $_SERVER['HTTP_FRONT_END_HTTPS'] )
	&& 'on' === strtolower( $_SERVER['HTTP_FRONT_END_HTTPS'] )
) {
	$_SERVER['HTTPS'] = 'on';
}

if (
	isset( $_SERVER['HTTP_CF_VISITOR'] )
	&& str_contains( $_SERVER['HTTP_CF_VISITOR'], '"scheme":"https"' )
) {
	$_SERVER['HTTPS'] = 'on';
}

if ( 'sqlite' === $db_engine ) {
	define( 'DB_ENGINE', 'sqlite' );
	define( 'DB_DIR', sitefix_lab_env( 'DB_DIR', __DIR__ . '/wp-content/database' ) );
	define( 'DB_FILE', sitefix_lab_env( 'DB_FILE', 'sitefix-elementor-fixed.sqlite' ) );
}

define( 'WP_HOME', $site_url );
define( 'WP_SITEURL', sitefix_lab_env( 'WP_SITEURL', $site_url ) );
define( 'FORCE_SSL_ADMIN', 'https' === $site_scheme );

define( 'DB_NAME', sitefix_lab_env( 'DB_NAME', 'sitefix_lab_wp_elementor_fixed' ) );
define( 'DB_USER', sitefix_lab_env( 'DB_USER', 'replace_me' ) );
define( 'DB_PASSWORD', sitefix_lab_env( 'DB_PASSWORD', 'replace_me' ) );
define( 'DB_HOST', sitefix_lab_env( 'DB_HOST', 'localhost' ) );
define( 'DB_CHARSET', 'utf8mb4' );
define( 'DB_COLLATE', '' );

define( 'AUTH_KEY', sitefix_lab_env( 'AUTH_KEY', 'replace-with-unique-phrase' ) );
define( 'SECURE_AUTH_KEY', sitefix_lab_env( 'SECURE_AUTH_KEY', 'replace-with-unique-phrase' ) );
define( 'LOGGED_IN_KEY', sitefix_lab_env( 'LOGGED_IN_KEY', 'replace-with-unique-phrase' ) );
define( 'NONCE_KEY', sitefix_lab_env( 'NONCE_KEY', 'replace-with-unique-phrase' ) );
define( 'AUTH_SALT', sitefix_lab_env( 'AUTH_SALT', 'replace-with-unique-phrase' ) );
define( 'SECURE_AUTH_SALT', sitefix_lab_env( 'SECURE_AUTH_SALT', 'replace-with-unique-phrase' ) );
define( 'LOGGED_IN_SALT', sitefix_lab_env( 'LOGGED_IN_SALT', 'replace-with-unique-phrase' ) );
define( 'NONCE_SALT', sitefix_lab_env( 'NONCE_SALT', 'replace-with-unique-phrase' ) );

$table_prefix = sitefix_lab_env( 'DB_TABLE_PREFIX', 'wp_' );

define( 'WP_ENVIRONMENT_TYPE', sitefix_lab_env( 'WP_ENVIRONMENT_TYPE', 'production' ) );
define( 'WP_DEBUG', 'true' === sitefix_lab_env( 'WP_DEBUG', 'false' ) );
define( 'WP_DEBUG_LOG', 'true' === sitefix_lab_env( 'WP_DEBUG_LOG', 'false' ) );
define( 'WP_DEBUG_DISPLAY', false );
define( 'DISALLOW_FILE_EDIT', true );
define( 'AUTOMATIC_UPDATER_DISABLED', true );
define( 'WP_AUTO_UPDATE_CORE', false );
define( 'FS_METHOD', 'direct' );

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

require_once ABSPATH . 'wp-settings.php';
